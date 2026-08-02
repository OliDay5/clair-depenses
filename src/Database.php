<?php

declare(strict_types=1);

final class Database
{
    /** @var PDO */
    private $pdo;

    public function __construct(?string $dataDirectory = null)
    {
        $directory = $dataDirectory ?? clair_data_directory();
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Le dossier de données ne peut pas être créé.');
        }

        @chmod($directory, 0700);
        $this->pdo = new PDO('sqlite:' . $directory . DIRECTORY_SEPARATOR . 'depenses.sqlite');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->initializeSchema();
    }

    private function initializeSchema(): void
    {
        $this->pdo->exec(
            <<<'SQL'
CREATE TABLE IF NOT EXISTS expenses (
  id TEXT PRIMARY KEY,
  name TEXT NOT NULL CHECK(length(name) BETWEEN 1 AND 120),
  category TEXT NOT NULL CHECK(length(category) BETWEEN 1 AND 80),
  amount_cents INTEGER NOT NULL CHECK(amount_cents > 0),
  frequency_count INTEGER NOT NULL CHECK(frequency_count BETWEEN 1 AND 365),
  frequency_unit TEXT NOT NULL CHECK(frequency_unit IN ('day', 'week', 'month', 'year')),
  next_due_date TEXT NOT NULL,
  payment_day INTEGER CHECK(payment_day BETWEEN 1 AND 31),
  end_date TEXT,
  active INTEGER NOT NULL DEFAULT 1 CHECK(active IN (0, 1)),
  notes TEXT NOT NULL DEFAULT '' CHECK(length(notes) <= 1000),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
)
SQL
        );
        $this->ensurePaymentDayColumn();
        $this->pdo->exec(
            'CREATE INDEX IF NOT EXISTS expenses_due_date_idx
             ON expenses(active, next_due_date)'
        );
        $this->ensureCategoriesTable();
        $this->pdo->exec(
            <<<'SQL'
CREATE TABLE IF NOT EXISTS login_attempts (
  client_key TEXT PRIMARY KEY,
  attempt_count INTEGER NOT NULL,
  reset_at INTEGER NOT NULL
)
SQL
        );
        $this->pdo->exec(
            <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
  id TEXT PRIMARY KEY,
  username TEXT COLLATE NOCASE NOT NULL UNIQUE
    CHECK(length(username) BETWEEN 3 AND 40),
  display_name TEXT NOT NULL CHECK(length(display_name) BETWEEN 1 AND 80),
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL CHECK(role IN ('admin', 'member', 'viewer')),
  active INTEGER NOT NULL DEFAULT 1 CHECK(active IN (0, 1)),
  session_version INTEGER NOT NULL DEFAULT 1 CHECK(session_version >= 1),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
)
SQL
        );
        $this->pdo->exec(
            'CREATE INDEX IF NOT EXISTS users_role_active_idx
             ON users(role, active)'
        );
    }

    private function ensurePaymentDayColumn(): void
    {
        if ($this->hasPaymentDayColumn()) {
            return;
        }

        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            if (!$this->hasPaymentDayColumn()) {
                $this->pdo->exec(
                    'ALTER TABLE expenses
                     ADD COLUMN payment_day INTEGER
                     CHECK(payment_day BETWEEN 1 AND 31)'
                );
            }

            $this->pdo->exec(
                "UPDATE expenses
                 SET payment_day = CAST(substr(next_due_date, 9, 2) AS INTEGER)
                 WHERE payment_day IS NULL
                   AND frequency_unit IN ('month', 'year')
                   AND CAST(substr(next_due_date, 9, 2) AS INTEGER)
                       BETWEEN 1 AND 31"
            );
            $this->pdo->exec('COMMIT');
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    private function hasPaymentDayColumn(): bool
    {
        $columns = $this->pdo->query('PRAGMA table_info(expenses)')->fetchAll();
        foreach ($columns as $column) {
            if (($column['name'] ?? null) === 'payment_day') {
                return true;
            }
        }
        return false;
    }

    private function ensureCategoriesTable(): void
    {
        if ($this->hasTable('categories')) {
            return;
        }

        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            if (!$this->hasTable('categories')) {
                $this->pdo->exec(
                    <<<'SQL'
CREATE TABLE categories (
  id TEXT PRIMARY KEY,
  name TEXT COLLATE NOCASE NOT NULL UNIQUE
    CHECK(length(name) BETWEEN 1 AND 80),
  color TEXT NOT NULL
    CHECK(length(color) = 7 AND substr(color, 1, 1) = '#'),
  position INTEGER NOT NULL CHECK(position >= 1),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
)
SQL
                );
                $statement = $this->pdo->prepare(
                    'INSERT INTO categories (
                       id, name, color, position, created_at, updated_at
                     ) VALUES (
                       :id, :name, :color, :position, :created_at, :updated_at
                     )'
                );
                $now = $this->nowIso();
                foreach (
                    clair_default_category_definitions()
                    as $index => $category
                ) {
                    $statement->execute([
                        'id' => self::uuidV4(),
                        'name' => $category['name'],
                        'color' => $category['color'],
                        'position' => $index + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
            $this->pdo->exec('COMMIT');
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    private function hasTable(string $name): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1
             FROM sqlite_master
             WHERE type = 'table' AND name = :name"
        );
        $statement->execute(['name' => $name]);
        return $statement->fetchColumn() !== false;
    }

    /** @return array<int, array<string, mixed>> */
    public function listExpenses(): array
    {
        $rows = $this->pdo
            ->query(
                'SELECT * FROM expenses
                 ORDER BY active DESC, next_due_date ASC, name COLLATE NOCASE ASC'
            )
            ->fetchAll();

        return array_map([$this, 'mapExpense'], $rows);
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>
     */
    public function createExpense(array $input): array
    {
        $now = $this->nowIso();
        $expense = $input;
        $expense['id'] = self::uuidV4();
        $expense['createdAt'] = $now;
        $expense['updatedAt'] = $now;

        $statement = $this->pdo->prepare(
            'INSERT INTO expenses (
               id, name, category, amount_cents, frequency_count, frequency_unit,
               next_due_date, payment_day, end_date, active, notes, created_at,
               updated_at
             ) VALUES (
               :id, :name, :category, :amount_cents, :frequency_count,
               :frequency_unit, :next_due_date, :payment_day, :end_date,
               :active, :notes, :created_at, :updated_at
             )'
        );
        $statement->execute($this->databaseParams($expense));

        return $expense;
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>|null
     */
    public function updateExpense(string $id, array $input): ?array
    {
        $updatedAt = $this->nowIso();
        $params = $this->databaseParams(array_merge($input, [
            'id' => $id,
            'createdAt' => $updatedAt,
            'updatedAt' => $updatedAt,
        ]));
        unset($params['created_at']);

        $statement = $this->pdo->prepare(
            'UPDATE expenses SET
               name = :name,
               category = :category,
               amount_cents = :amount_cents,
               frequency_count = :frequency_count,
               frequency_unit = :frequency_unit,
               next_due_date = :next_due_date,
               payment_day = :payment_day,
               end_date = :end_date,
               active = :active,
               notes = :notes,
               updated_at = :updated_at
             WHERE id = :id'
        );
        $statement->execute($params);
        if ($statement->rowCount() === 0) {
            return null;
        }

        $row = $this->pdo
            ->prepare('SELECT * FROM expenses WHERE id = :id');
        $row->execute(['id' => $id]);
        $expense = $row->fetch();

        return $expense ? $this->mapExpense($expense) : null;
    }

    public function deleteExpense(string $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM expenses WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function listCategories(): array
    {
        $rows = $this->pdo
            ->query(
                'SELECT c.*,
                        (
                          SELECT COUNT(*)
                          FROM expenses e
                          WHERE e.category = c.name
                        ) AS usage_count
                 FROM categories c
                 ORDER BY c.position ASC, c.name COLLATE NOCASE ASC'
            )
            ->fetchAll();

        return array_map([$this, 'mapCategory'], $rows);
    }

    /** @return array<int, string> */
    public function categoryNames(): array
    {
        return array_column($this->listCategories(), 'name');
    }

    /** @return array<string, mixed>|null */
    public function findCategoryById(string $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.*,
                    (
                      SELECT COUNT(*)
                      FROM expenses e
                      WHERE e.category = c.name
                    ) AS usage_count
             FROM categories c
             WHERE c.id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ? $this->mapCategory($row) : null;
    }

    /** @param array{name: string, color: string} $input
     *  @return array<string, mixed>
     */
    public function createCategory(array $input): array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $count = (int) $this->pdo
                ->query('SELECT COUNT(*) FROM categories')
                ->fetchColumn();
            if ($count >= 100) {
                throw new DomainException(clair_t('error_category_limit'));
            }

            $id = self::uuidV4();
            $now = $this->nowIso();
            $position = (int) $this->pdo
                ->query('SELECT COALESCE(MAX(position), 0) + 1 FROM categories')
                ->fetchColumn();
            $statement = $this->pdo->prepare(
                'INSERT INTO categories (
                   id, name, color, position, created_at, updated_at
                 ) VALUES (
                   :id, :name, :color, :position, :created_at, :updated_at
                 )'
            );
            $statement->execute([
                'id' => $id,
                'name' => $input['name'],
                'color' => $input['color'],
                'position' => $position,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $category = $this->findCategoryById($id);
            $this->pdo->exec('COMMIT');

            if ($category === null) {
                throw new RuntimeException(clair_t('error_category_not_found'));
            }
            return $category;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->exec('ROLLBACK');
            }
            throw $error;
        }
    }

    /** @param array{name: string, color: string} $input
     *  @return array<string, mixed>|null
     */
    public function updateCategory(string $id, array $input): ?array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $existing = $this->findCategoryById($id);
            if ($existing === null) {
                $this->pdo->exec('COMMIT');
                return null;
            }

            $statement = $this->pdo->prepare(
                'UPDATE categories SET
                   name = :name,
                   color = :color,
                   updated_at = :updated_at
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $id,
                'name' => $input['name'],
                'color' => $input['color'],
                'updated_at' => $this->nowIso(),
            ]);
            if ((string) $existing['name'] !== $input['name']) {
                $expenses = $this->pdo->prepare(
                    'UPDATE expenses
                     SET category = :new_name, updated_at = :updated_at
                     WHERE category = :old_name'
                );
                $expenses->execute([
                    'new_name' => $input['name'],
                    'old_name' => (string) $existing['name'],
                    'updated_at' => $this->nowIso(),
                ]);
            }

            $category = $this->findCategoryById($id);
            $this->pdo->exec('COMMIT');
            return $category;
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    /** @return array<string, mixed>|null */
    public function deleteCategory(string $id): ?array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $existing = $this->findCategoryById($id);
            if ($existing === null) {
                $this->pdo->exec('COMMIT');
                return null;
            }
            $count = (int) $this->pdo
                ->query('SELECT COUNT(*) FROM categories')
                ->fetchColumn();
            if ($count <= 1) {
                throw new DomainException(clair_t('error_last_category'));
            }

            $statement = $this->pdo->prepare(
                'DELETE FROM categories WHERE id = :id'
            );
            $statement->execute(['id' => $id]);
            $this->pdo->exec('COMMIT');
            return $existing;
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    public function healthCheck(): bool
    {
        return (int) $this->pdo->query('SELECT 1')->fetchColumn() === 1;
    }

    public function hasUsers(): bool
    {
        return (int) $this->pdo
            ->query('SELECT COUNT(*) FROM users')
            ->fetchColumn() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function listUsers(): array
    {
        $rows = $this->pdo
            ->query(
                'SELECT id, username, display_name, role, active,
                        session_version, created_at, updated_at
                 FROM users
                 ORDER BY
                   CASE role
                     WHEN \'admin\' THEN 1
                     WHEN \'member\' THEN 2
                     ELSE 3
                   END,
                   display_name COLLATE NOCASE ASC'
            )
            ->fetchAll();

        return array_map([$this, 'mapPublicUser'], $rows);
    }

    /** @return array<string, mixed>|null */
    public function findUserById(string $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ? $this->mapPrivateUser($row) : null;
    }

    /** @return array<string, mixed>|null */
    public function findUserByUsername(string $username): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM users WHERE username = :username COLLATE NOCASE'
        );
        $statement->execute(['username' => $username]);
        $row = $statement->fetch();

        return $row ? $this->mapPrivateUser($row) : null;
    }

    /** @return array<string, mixed> */
    public function createInitialAdmin(
        string $username,
        string $displayName,
        string $passwordHash
    ): array {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            if (
                (int) $this->pdo
                    ->query('SELECT COUNT(*) FROM users')
                    ->fetchColumn() > 0
            ) {
                throw new RuntimeException(
                    clair_t('error_setup_exists')
                );
            }

            $user = $this->insertUser([
                'username' => $username,
                'displayName' => $displayName,
                'passwordHash' => $passwordHash,
                'role' => 'admin',
                'active' => true,
            ]);
            $this->pdo->exec('COMMIT');
            return $user;
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>
     */
    public function createUser(array $input): array
    {
        return $this->insertUser($input);
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>|null
     */
    public function updateUser(string $id, array $input): ?array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $existing = $this->findUserById($id);
            if ($existing === null) {
                $this->pdo->exec('COMMIT');
                return null;
            }

            $wasActiveAdmin =
                (string) $existing['role'] === 'admin' &&
                (bool) $existing['active'];
            $willBeActiveAdmin =
                (string) $input['role'] === 'admin' &&
                (bool) $input['active'];
            if (
                $wasActiveAdmin &&
                !$willBeActiveAdmin &&
                $this->activeAdminCount() <= 1
            ) {
                throw new DomainException(
                    clair_t('error_last_admin')
                );
            }

            $passwordHash = $input['passwordHash'] ?? null;
            $mustRevoke =
                (string) $existing['role'] !== (string) $input['role'] ||
                (bool) $existing['active'] !== (bool) $input['active'] ||
                is_string($passwordHash);
            $statement = $this->pdo->prepare(
                'UPDATE users SET
                   username = :username,
                   display_name = :display_name,
                   password_hash = :password_hash,
                   role = :role,
                   active = :active,
                   session_version = session_version + :session_increment,
                   updated_at = :updated_at
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $id,
                'username' => (string) $input['username'],
                'display_name' => (string) $input['displayName'],
                'password_hash' => is_string($passwordHash)
                    ? $passwordHash
                    : (string) $existing['passwordHash'],
                'role' => (string) $input['role'],
                'active' => $input['active'] ? 1 : 0,
                'session_increment' => $mustRevoke ? 1 : 0,
                'updated_at' => $this->nowIso(),
            ]);
            $user = $this->publicUser($this->findUserById($id));
            $this->pdo->exec('COMMIT');
            return $user;
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    /** @return array<string, mixed>|null */
    public function replaceUserPassword(string $id, string $passwordHash): ?array
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET
               password_hash = :password_hash,
               session_version = session_version + 1,
               updated_at = :updated_at
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'password_hash' => $passwordHash,
            'updated_at' => $this->nowIso(),
        ]);

        return $statement->rowCount() > 0 ? $this->findUserById($id) : null;
    }

    /** @return array<string, mixed>|null */
    public function revokeUserSessions(string $id): ?array
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET
               session_version = session_version + 1,
               updated_at = :updated_at
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'updated_at' => $this->nowIso(),
        ]);

        return $statement->rowCount() > 0
            ? $this->publicUser($this->findUserById($id))
            : null;
    }

    public function deleteUser(string $id): bool
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $existing = $this->findUserById($id);
            if ($existing === null) {
                $this->pdo->exec('COMMIT');
                return false;
            }
            if (
                (string) $existing['role'] === 'admin' &&
                (bool) $existing['active'] &&
                $this->activeAdminCount() <= 1
            ) {
                throw new DomainException(
                    clair_t('error_last_admin')
                );
            }

            $statement = $this->pdo->prepare(
                'DELETE FROM users WHERE id = :id'
            );
            $statement->execute(['id' => $id]);
            $deleted = $statement->rowCount() > 0;
            $this->pdo->exec('COMMIT');
            return $deleted;
        } catch (Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        }
    }

    public function activeAdminCount(): int
    {
        return (int) $this->pdo
            ->query(
                "SELECT COUNT(*) FROM users
                 WHERE role = 'admin' AND active = 1"
            )
            ->fetchColumn();
    }

    public function canAttemptLogin(string $clientKey, int $now): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT attempt_count, reset_at
             FROM login_attempts
             WHERE client_key = :client_key'
        );
        $statement->execute(['client_key' => $clientKey]);
        $attempt = $statement->fetch();

        if (!$attempt) {
            return true;
        }
        if ((int) $attempt['reset_at'] <= $now) {
            $this->clearLoginAttempts($clientKey);
            return true;
        }

        return (int) $attempt['attempt_count'] < 5;
    }

    public function registerFailedLogin(string $clientKey, int $now): void
    {
        $statement = $this->pdo->prepare(
            <<<'SQL'
INSERT INTO login_attempts (client_key, attempt_count, reset_at)
VALUES (:client_key, 1, :reset_at)
ON CONFLICT(client_key) DO UPDATE SET
  attempt_count = CASE
    WHEN login_attempts.reset_at <= :now THEN 1
    ELSE login_attempts.attempt_count + 1
  END,
  reset_at = CASE
    WHEN login_attempts.reset_at <= :now THEN :reset_at
    ELSE login_attempts.reset_at
  END
SQL
        );
        $statement->execute([
            'client_key' => $clientKey,
            'now' => $now,
            'reset_at' => $now + 600,
        ]);
    }

    public function clearLoginAttempts(string $clientKey): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM login_attempts WHERE client_key = :client_key'
        );
        $statement->execute(['client_key' => $clientKey]);
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>
     */
    private function insertUser(array $input): array
    {
        $now = $this->nowIso();
        $id = self::uuidV4();
        $statement = $this->pdo->prepare(
            'INSERT INTO users (
               id, username, display_name, password_hash, role, active,
               session_version, created_at, updated_at
             ) VALUES (
               :id, :username, :display_name, :password_hash, :role, :active,
               1, :created_at, :updated_at
             )'
        );
        $statement->execute([
            'id' => $id,
            'username' => (string) $input['username'],
            'display_name' => (string) $input['displayName'],
            'password_hash' => (string) $input['passwordHash'],
            'role' => (string) $input['role'],
            'active' => $input['active'] ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'id' => $id,
            'username' => (string) $input['username'],
            'displayName' => (string) $input['displayName'],
            'role' => (string) $input['role'],
            'active' => (bool) $input['active'],
            'sessionVersion' => 1,
            'createdAt' => $now,
            'updatedAt' => $now,
        ];
    }

    /** @param array<string, mixed>|null $user
     *  @return array<string, mixed>|null
     */
    public function publicUser(?array $user): ?array
    {
        if ($user === null) {
            return null;
        }
        unset($user['passwordHash']);
        return $user;
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function mapPublicUser(array $row): array
    {
        return [
            'id' => (string) $row['id'],
            'username' => (string) $row['username'],
            'displayName' => (string) $row['display_name'],
            'role' => (string) $row['role'],
            'active' => (bool) $row['active'],
            'sessionVersion' => (int) $row['session_version'],
            'createdAt' => (string) $row['created_at'],
            'updatedAt' => (string) $row['updated_at'],
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function mapPrivateUser(array $row): array
    {
        return array_merge($this->mapPublicUser($row), [
            'passwordHash' => (string) $row['password_hash'],
        ]);
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function mapCategory(array $row): array
    {
        return [
            'id' => (string) $row['id'],
            'name' => (string) $row['name'],
            'color' => (string) $row['color'],
            'position' => (int) $row['position'],
            'usageCount' => (int) ($row['usage_count'] ?? 0),
            'createdAt' => (string) $row['created_at'],
            'updatedAt' => (string) $row['updated_at'],
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function mapExpense(array $row): array
    {
        return [
            'id' => (string) $row['id'],
            'name' => (string) $row['name'],
            'category' => (string) $row['category'],
            'amountCents' => (int) $row['amount_cents'],
            'frequencyCount' => (int) $row['frequency_count'],
            'frequencyUnit' => (string) $row['frequency_unit'],
            'nextDueDate' => (string) $row['next_due_date'],
            'paymentDay' => $row['payment_day'] === null
                ? null
                : (int) $row['payment_day'],
            'endDate' => $row['end_date'] === null ? null : (string) $row['end_date'],
            'active' => (bool) $row['active'],
            'notes' => (string) $row['notes'],
            'createdAt' => (string) $row['created_at'],
            'updatedAt' => (string) $row['updated_at'],
        ];
    }

    /** @param array<string, mixed> $expense
     *  @return array<string, mixed>
     */
    private function databaseParams(array $expense): array
    {
        return [
            'id' => (string) $expense['id'],
            'name' => (string) $expense['name'],
            'category' => (string) $expense['category'],
            'amount_cents' => (int) $expense['amountCents'],
            'frequency_count' => (int) $expense['frequencyCount'],
            'frequency_unit' => (string) $expense['frequencyUnit'],
            'next_due_date' => (string) $expense['nextDueDate'],
            'payment_day' => $expense['paymentDay'],
            'end_date' => $expense['endDate'],
            'active' => $expense['active'] ? 1 : 0,
            'notes' => (string) $expense['notes'],
            'created_at' => (string) $expense['createdAt'],
            'updated_at' => (string) $expense['updatedAt'],
        ];
    }

    private function nowIso(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->format('Y-m-d\TH:i:s.v\Z');
    }

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8) . '-' .
            substr($hex, 8, 4) . '-' .
            substr($hex, 12, 4) . '-' .
            substr($hex, 16, 4) . '-' .
            substr($hex, 20);
    }
}
