<?php

declare(strict_types=1);

const CLAIR_SESSION_DURATION = 1209600;
const CLAIR_GENERATED_SETUP_TOKEN_FILE = '.clair-setup-token';

function clair_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $directory = clair_data_directory() . DIRECTORY_SEPARATOR . 'sessions';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Le dossier de sessions ne peut pas être créé.');
    }
    @chmod($directory, 0700);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) CLAIR_SESSION_DURATION);
    session_save_path($directory);
    session_name('clair_session');
    session_set_cookie_params([
        'lifetime' => CLAIR_SESSION_DURATION,
        'path' => '/',
        'secure' => clair_secure_cookie(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function clair_csrf_token(): string
{
    clair_start_session();
    return (string) $_SESSION['csrf_token'];
}

function clair_require_csrf(): void
{
    clair_start_session();
    $received = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string) ($_SESSION['csrf_token'] ?? '');
    if ($received === '' || $expected === '' || !hash_equals($expected, $received)) {
        clair_json_response(['error' => clair_t('error_csrf')], 403);
    }
}

/** @return array<string, mixed> */
function clair_development_user(): array
{
    return [
        'id' => '00000000-0000-4000-8000-000000000000',
        'username' => 'developpement',
        'displayName' => clair_t('development_mode'),
        'role' => 'admin',
        'active' => true,
        'sessionVersion' => 1,
        'createdAt' => '',
        'updatedAt' => '',
    ];
}

/** @return array<string, mixed>|null */
function clair_current_user(Database $database): ?array
{
    if (clair_is_development()) {
        return clair_development_user();
    }

    clair_start_session();
    $expiresAt = (int) ($_SESSION['expires_at'] ?? 0);
    $userId = (string) ($_SESSION['user_id'] ?? '');
    $sessionVersion = (int) ($_SESSION['session_version'] ?? 0);
    if ($expiresAt <= time() || $userId === '' || $sessionVersion < 1) {
        return null;
    }

    $user = $database->findUserById($userId);
    if (
        $user === null ||
        empty($user['active']) ||
        (int) $user['sessionVersion'] !== $sessionVersion
    ) {
        clair_close_session();
        return null;
    }

    return $database->publicUser($user);
}

function clair_is_authenticated(Database $database): bool
{
    return clair_current_user($database) !== null;
}

/** @return array<string, mixed> */
function clair_require_authentication(Database $database): array
{
    $user = clair_current_user($database);
    if ($user === null) {
        clair_json_response(['error' => clair_t('error_unauthorized')], 401);
    }
    return $user;
}

/** @param array<int, string> $roles
 *  @return array<string, mixed>
 */
function clair_require_roles(Database $database, array $roles): array
{
    $user = clair_require_authentication($database);
    if (!in_array((string) $user['role'], $roles, true)) {
        clair_json_response(
            ['error' => clair_t('error_forbidden')],
            403
        );
    }
    return $user;
}

function clair_client_key(?string $username = null): string
{
    $address = (string) ($_SERVER['REMOTE_ADDR'] ?? 'local-client');
    $identity = strtolower(trim((string) $username));
    return hash('sha256', $address . '|' . $identity);
}

function clair_hash_password(string $password): string
{
    $algorithm = defined('PASSWORD_ARGON2ID')
        ? PASSWORD_ARGON2ID
        : PASSWORD_DEFAULT;
    $hash = password_hash($password, $algorithm);
    if (!is_string($hash)) {
        throw new RuntimeException('Le mot de passe ne peut pas être protégé.');
    }
    return $hash;
}

function clair_password_needs_rehash(string $hash): bool
{
    $algorithm = defined('PASSWORD_ARGON2ID')
        ? PASSWORD_ARGON2ID
        : PASSWORD_DEFAULT;
    return password_needs_rehash($hash, $algorithm);
}

function clair_legacy_password_hash(): ?string
{
    $encoded = clair_env('APP_PASSWORD_HASH_B64');
    if ($encoded === null) {
        return null;
    }
    $hash = base64_decode($encoded, true);
    $information = is_string($hash) ? password_get_info($hash) : [];
    if (
        !is_string($hash) ||
        ($information['algoName'] ?? 'unknown') === 'unknown'
    ) {
        throw new RuntimeException('Le hash du mot de passe historique est invalide.');
    }
    return $hash;
}

function clair_validate_setup_token_value(string $token): string
{
    if (strlen($token) < 24) {
        throw new RuntimeException(
            'CLAIR_SETUP_TOKEN doit contenir au moins 24 caractères.'
        );
    }
    return $token;
}

function clair_generated_setup_token_path(): string
{
    return clair_data_directory() . DIRECTORY_SEPARATOR .
        CLAIR_GENERATED_SETUP_TOKEN_FILE;
}

function clair_setup_token(): ?string
{
    $configured = clair_env('CLAIR_SETUP_TOKEN');
    if ($configured !== null) {
        return clair_validate_setup_token_value($configured);
    }

    $path = clair_generated_setup_token_path();
    if (!is_file($path)) {
        return null;
    }

    $stored = file_get_contents($path);
    if (!is_string($stored)) {
        throw new RuntimeException(
            'Le code de première installation ne peut pas être lu.'
        );
    }

    @chmod($path, 0600);
    return clair_validate_setup_token_value(trim($stored));
}

function clair_ensure_setup_token(): string
{
    $existing = clair_setup_token();
    if ($existing !== null) {
        return $existing;
    }

    $directory = clair_data_directory();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException(
            'Le dossier du code de première installation ne peut pas être créé.'
        );
    }
    @chmod($directory, 0700);

    $token = rtrim(
        strtr(base64_encode(random_bytes(32)), '+/', '-_'),
        '='
    );
    $path = clair_generated_setup_token_path();
    $temporaryPath = $path . '.tmp-' . bin2hex(random_bytes(6));

    try {
        if (file_put_contents($temporaryPath, $token . "\n", LOCK_EX) === false) {
            throw new RuntimeException(
                'Le code de première installation ne peut pas être enregistré.'
            );
        }
        @chmod($temporaryPath, 0600);
        if (!rename($temporaryPath, $path)) {
            throw new RuntimeException(
                'Le code de première installation ne peut pas être activé.'
            );
        }
        @chmod($path, 0600);
    } catch (Throwable $error) {
        @unlink($temporaryPath);
        throw $error;
    }

    return $token;
}

function clair_clear_generated_setup_token(): bool
{
    $path = clair_generated_setup_token_path();
    return !is_file($path) || @unlink($path);
}

/**
 * Réécrit le code généré dans les journaux accessibles à l’administrateur
 * Docker, sans jamais le transmettre au navigateur.
 *
 * @param callable(string): void|null $writer
 * @return string generated, configured ou missing
 */
function clair_log_setup_token_for_operator(?callable $writer = null): string
{
    $writer = $writer ?? 'clair_write_operator_log';

    if (clair_env('CLAIR_SETUP_TOKEN') !== null) {
        $writer(
            "Clair : utilisez la valeur CLAIR_SETUP_TOKEN configurée dans Docker.\n"
        );
        return 'configured';
    }

    $token = clair_setup_token();
    if ($token === null) {
        return 'missing';
    }

    $writer(
        "\n============================================================\n" .
        "CLAIR — PREMIÈRE INSTALLATION\n" .
        "Code d’installation : {$token}\n" .
        "Copiez ce code dans la page d’accueil de Clair.\n" .
        "Il devient inutilisable après la création du premier compte.\n" .
        "============================================================\n\n"
    );
    return 'generated';
}

function clair_write_operator_log(string $message): void
{
    $stream = @fopen('php://stderr', 'wb');
    if (!is_resource($stream)) {
        throw new RuntimeException(
            'Le journal du conteneur ne peut pas être ouvert.'
        );
    }

    try {
        $written = fwrite($stream, $message);
        if ($written === false || $written !== strlen($message)) {
            throw new RuntimeException(
                'Le code de première installation ne peut pas être écrit dans le journal.'
            );
        }
    } finally {
        fclose($stream);
    }
}

function clair_verify_setup_token(string $received): bool
{
    $expected = clair_setup_token();
    return $expected !== null &&
        $received !== '' &&
        hash_equals($expected, $received);
}

/** @param array<string, mixed> $user */
function clair_open_session(array $user): void
{
    clair_start_session();
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (string) $user['id'],
        'session_version' => (int) $user['sessionVersion'],
        'expires_at' => time() + CLAIR_SESSION_DURATION,
        'csrf_token' => bin2hex(random_bytes(32)),
    ];
}

function clair_close_session(): void
{
    clair_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => clair_secure_cookie(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
    session_destroy();
}
