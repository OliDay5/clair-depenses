<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$passed = 0;
$failed = 0;
$temporaryDirectories = [];

function test(string $name, callable $callback): void
{
    global $passed, $failed;

    try {
        $callback();
        $passed += 1;
        echo "✓ {$name}\n";
    } catch (Throwable $error) {
        $failed += 1;
        fwrite(STDERR, "✗ {$name}\n  {$error->getMessage()}\n");
    }
}

/** @param mixed $actual
 *  @param mixed $expected
 */
function assertSameValue($expected, $actual, string $message = ''): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            $message !== ''
                ? $message
                : 'Attendu ' . var_export($expected, true) .
                    ', reçu ' . var_export($actual, true) . '.'
        );
    }
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function temporaryDirectory(): string
{
    global $temporaryDirectories;
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'clair-test-' . bin2hex(random_bytes(6));
    if (!mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Impossible de créer le dossier temporaire.');
    }
    $temporaryDirectories[] = $path;
    return $path;
}

function removeDirectory(string $path): void
{
    if (!is_dir($path)) {
        return;
    }
    $items = scandir($path);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $target = $path . DIRECTORY_SEPARATOR . $item;
        is_dir($target) ? removeDirectory($target) : unlink($target);
    }
    rmdir($path);
}

/** @param string|false $previousValue */
function restoreEnvironment(string $name, $previousValue): void
{
    if ($previousValue === false) {
        putenv($name);
        return;
    }
    putenv($name . '=' . $previousValue);
}

/** @return array<string, mixed> */
function sampleExpense(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test local',
        'category' => 'Maison',
        'amountCents' => 1999,
        'frequencyCount' => 1,
        'frequencyUnit' => 'month',
        'nextDueDate' => '2026-01-31',
        'paymentDay' => 31,
        'endDate' => null,
        'active' => true,
        'notes' => '',
    ], $overrides);
}

test('Docker génère et protège le code de première installation', static function (): void {
    $directory = temporaryDirectory();
    $previousDataDirectory = getenv('DATA_DIR');
    $previousConfiguredToken = getenv('CLAIR_SETUP_TOKEN');

    try {
        putenv('DATA_DIR=' . $directory);
        putenv('CLAIR_SETUP_TOKEN');

        assertSameValue(null, clair_setup_token());
        $token = clair_ensure_setup_token();
        assertTrue(strlen($token) >= 24, 'Le code généré est trop court.');
        assertSameValue($token, clair_setup_token());

        $path = clair_generated_setup_token_path();
        assertTrue(is_file($path), 'Le code généré n’est pas conservé dans le volume.');
        clearstatcache(true, $path);
        assertSameValue(
            0600,
            ((int) fileperms($path)) & 0777,
            'Le fichier du code doit être limité à son propriétaire.'
        );
        assertTrue(
            clair_clear_generated_setup_token(),
            'Le code généré ne peut pas être supprimé après l’onboarding.'
        );
        assertSameValue(null, clair_setup_token());
    } finally {
        restoreEnvironment('DATA_DIR', $previousDataDirectory);
        restoreEnvironment('CLAIR_SETUP_TOKEN', $previousConfiguredToken);
    }
});

test('un code fourni par le NAS reste prioritaire', static function (): void {
    $directory = temporaryDirectory();
    $previousDataDirectory = getenv('DATA_DIR');
    $previousConfiguredToken = getenv('CLAIR_SETUP_TOKEN');
    $configuredToken = str_repeat('a', 32);

    try {
        putenv('DATA_DIR=' . $directory);
        putenv('CLAIR_SETUP_TOKEN=' . $configuredToken);
        assertSameValue($configuredToken, clair_ensure_setup_token());
        assertTrue(
            !file_exists(clair_generated_setup_token_path()),
            'Un code ne doit pas être généré quand le NAS en fournit déjà un.'
        );
    } finally {
        restoreEnvironment('DATA_DIR', $previousDataDirectory);
        restoreEnvironment('CLAIR_SETUP_TOKEN', $previousConfiguredToken);
    }
});

test('le code généré peut être réécrit dans le journal à la demande', static function (): void {
    $directory = temporaryDirectory();
    $previousDataDirectory = getenv('DATA_DIR');
    $previousConfiguredToken = getenv('CLAIR_SETUP_TOKEN');
    $log = '';

    try {
        putenv('DATA_DIR=' . $directory);
        putenv('CLAIR_SETUP_TOKEN');
        $token = clair_ensure_setup_token();

        assertSameValue(
            'generated',
            clair_log_setup_token_for_operator(
                static function (string $message) use (&$log): void {
                    $log .= $message;
                }
            )
        );
        assertTrue(
            strpos($log, $token) !== false &&
            strpos($log, 'PREMIÈRE INSTALLATION') !== false,
            'Le journal doit contenir le code généré et son contexte.'
        );
    } finally {
        restoreEnvironment('DATA_DIR', $previousDataDirectory);
        restoreEnvironment('CLAIR_SETUP_TOKEN', $previousConfiguredToken);
    }
});

test('un code configuré reste absent du journal', static function (): void {
    $directory = temporaryDirectory();
    $previousDataDirectory = getenv('DATA_DIR');
    $previousConfiguredToken = getenv('CLAIR_SETUP_TOKEN');
    $configuredToken = str_repeat('z', 32);
    $log = '';

    try {
        putenv('DATA_DIR=' . $directory);
        putenv('CLAIR_SETUP_TOKEN=' . $configuredToken);

        assertSameValue(
            'configured',
            clair_log_setup_token_for_operator(
                static function (string $message) use (&$log): void {
                    $log .= $message;
                }
            )
        );
        assertTrue(
            strpos($log, $configuredToken) === false &&
            strpos($log, 'CLAIR_SETUP_TOKEN') !== false,
            'La valeur configurée ne doit jamais être recopiée dans le journal.'
        );
    } finally {
        restoreEnvironment('DATA_DIR', $previousDataDirectory);
        restoreEnvironment('CLAIR_SETUP_TOKEN', $previousConfiguredToken);
    }
});

test('les montants restent calculés en centimes entiers', static function (): void {
    $expense = sampleExpense([
        'amountCents' => 1200,
        'frequencyCount' => 3,
    ]);
    assertSameValue(400, clair_monthly_average_cents($expense));
    assertSameValue(4800, clair_annual_average_cents($expense));
});

test('la réserve mensuelle couvre les échéances espacées', static function (): void {
    $expenses = [
        sampleExpense([
            'name' => 'Assurance annuelle',
            'amountCents' => 120000,
            'frequencyCount' => 1,
            'frequencyUnit' => 'year',
            'nextDueDate' => '2026-12-01',
        ]),
        sampleExpense([
            'name' => 'Cotisation trimestrielle',
            'amountCents' => 30000,
            'frequencyCount' => 3,
            'frequencyUnit' => 'month',
            'nextDueDate' => '2026-09-01',
        ]),
        sampleExpense([
            'name' => 'Loyer mensuel',
            'amountCents' => 80000,
        ]),
        sampleExpense([
            'name' => 'Annuel inactif',
            'amountCents' => 240000,
            'frequencyUnit' => 'year',
            'active' => false,
        ]),
    ];

    $items = clair_monthly_reserve_items($expenses);
    assertSameValue(
        ['Cotisation trimestrielle', 'Assurance annuelle'],
        array_column($items, 'name')
    );
    assertSameValue([10000, 10000], array_column($items, 'monthlyReserveCents'));
    assertSameValue(20000, clair_monthly_reserve_cents($expenses));
});

test('les catégories demandées sont disponibles sans doublon', static function (): void {
    $categories = clair_categories();
    foreach ([
        'Appartement',
        'Mutuelle',
        'Enfants',
        'Sport',
        'Loisirs',
        'Indépendant complémentaire',
    ] as $category) {
        assertTrue(
            in_array($category, $categories, true),
            "La catégorie {$category} manque."
        );
    }
    assertSameValue(1, count(array_keys($categories, 'Loisirs', true)));
});

test('la répartition mensuelle regroupe les dépenses par catégorie', static function (): void {
    $breakdown = clair_monthly_breakdown_by_category(
        [
            sampleExpense(['category' => 'Maison', 'amountCents' => 1200]),
            sampleExpense(['category' => 'Sport', 'amountCents' => 600]),
            sampleExpense(['category' => 'Retirée', 'amountCents' => 300]),
            sampleExpense([
                'category' => 'Maison',
                'amountCents' => 900,
                'active' => false,
            ]),
        ],
        [
            ['name' => 'Maison', 'color' => '#54A66D'],
            ['name' => 'Sport', 'color' => '#4C8FDE'],
        ]
    );

    assertSameValue(
        ['Maison', 'Sport', null],
        array_column($breakdown, 'category')
    );
    assertSameValue([1200, 600, 300], array_column($breakdown, 'totalCents'));
    assertSameValue(true, $breakdown[2]['missing']);
});

test('la prévision respecte les fins de mois', static function (): void {
    $forecast = clair_build_forecast(
        [sampleExpense(['amountCents' => 100])],
        3,
        new DateTimeImmutable('2026-01-01 12:00:00', new DateTimeZone('UTC'))
    );
    assertSameValue([100, 100, 100], array_column($forecast, 'totalCents'));
});

test('la prévision ventile chaque mois par catégorie', static function (): void {
    $forecast = clair_build_forecast(
        [
            sampleExpense([
                'name' => 'Loyer',
                'category' => 'Maison',
                'amountCents' => 80000,
            ]),
            sampleExpense([
                'name' => 'Compte',
                'category' => 'Banque',
                'amountCents' => 500,
            ]),
        ],
        1,
        new DateTimeImmutable('2026-01-01 12:00:00', new DateTimeZone('UTC'))
    );

    assertSameValue(80500, $forecast[0]['totalCents']);
    assertSameValue(
        ['Maison' => 80000, 'Banque' => 500],
        $forecast[0]['categoryTotals']
    );
});

test('le jour habituel reste ancré après un mois court', static function (): void {
    $items = clair_due_within_days(
        [sampleExpense()],
        10,
        new DateTimeImmutable('2026-03-25 12:00:00', new DateTimeZone('UTC'))
    );
    assertSameValue(1, count($items));
    assertSameValue('2026-03-31', $items[0]['due']->format('Y-m-d'));
});

test('la date de février est ajustée sans perdre le jour demandé', static function (): void {
    $expense = clair_validate_expense(sampleExpense([
        'nextDueDate' => '2026-02-20',
        'paymentDay' => 31,
    ]));
    assertSameValue(31, $expense['paymentDay']);
    assertSameValue('2026-02-28', $expense['nextDueDate']);
});

test('la chronologie mensuelle ne montre que les paiements de chaque mois', static function (): void {
    $timeline = clair_monthly_timeline([
        sampleExpense(['name' => 'Fin de mois', 'paymentDay' => 30]),
        sampleExpense(['name' => 'Début de mois', 'paymentDay' => 2]),
        sampleExpense([
            'name' => 'Trimestriel',
            'frequencyCount' => 3,
            'paymentDay' => 15,
        ]),
        sampleExpense(['name' => 'Inactif', 'active' => false]),
    ]);
    assertSameValue(['Début de mois', 'Fin de mois'], array_column($timeline, 'name'));
});

test('les dépenses inactives ou terminées ne gonflent pas les prévisions', static function (): void {
    $forecast = clair_build_forecast(
        [
            sampleExpense(['active' => false]),
            sampleExpense(['endDate' => '2026-01-31']),
        ],
        3,
        new DateTimeImmutable('2026-01-01 12:00:00', new DateTimeZone('UTC'))
    );
    assertSameValue([1999, 0, 0], array_column($forecast, 'totalCents'));
});

test('les prochaines échéances sont recalées et triées', static function (): void {
    $items = clair_due_within_days(
        [
            sampleExpense([
                'name' => 'Mensuel',
                'nextDueDate' => '2025-11-15',
                'paymentDay' => 15,
            ]),
            sampleExpense([
                'name' => 'Terminé',
                'nextDueDate' => '2025-11-10',
                'paymentDay' => 10,
                'endDate' => '2025-12-10',
            ]),
        ],
        30,
        new DateTimeImmutable('2026-01-01 12:00:00', new DateTimeZone('UTC'))
    );
    assertSameValue(1, count($items));
    assertSameValue('Mensuel', $items[0]['expense']['name']);
    assertSameValue('2026-01-15', $items[0]['due']->format('Y-m-d'));
});

test('la validation serveur refuse les données financières ambiguës', static function (): void {
    $valid = clair_validate_expense(sampleExpense());
    assertSameValue(1999, $valid['amountCents']);

    try {
        clair_validate_expense(sampleExpense(['amountCents' => '1999']));
    } catch (InvalidArgumentException $error) {
        try {
            clair_validate_expense(sampleExpense(['paymentDay' => 32]));
        } catch (InvalidArgumentException $paymentDayError) {
            return;
        }
        throw new RuntimeException('Un jour de prélèvement invalide a été accepté.');
    }
    throw new RuntimeException('Un montant transmis sous forme de texte a été accepté.');
});

test('la validation accepte uniquement les catégories administrées', static function (): void {
    $category = clair_validate_category([
        'name' => 'Personnel',
        'color' => '#123ABC',
    ]);
    assertSameValue('Personnel', $category['name']);
    assertSameValue(
        'Personnel',
        clair_validate_expense(
            sampleExpense(['category' => 'Personnel']),
            ['Personnel']
        )['category']
    );

    try {
        clair_validate_expense(
            sampleExpense(['category' => 'Supprimée']),
            ['Personnel']
        );
    } catch (InvalidArgumentException $error) {
        return;
    }
    throw new RuntimeException('Une catégorie supprimée a encore été acceptée.');
});

test('les comptes et rôles sont validés côté serveur', static function (): void {
    $account = clair_validate_user_account([
        'username' => 'Olivier.Test',
        'displayName' => 'Olivier',
        'password' => 'un-mot-de-passe-solide',
        'passwordConfirmation' => 'un-mot-de-passe-solide',
        'role' => 'member',
        'active' => true,
    ], true);
    assertSameValue('olivier.test', $account['username']);
    assertSameValue('member', $account['role']);

    try {
        clair_validate_user_account([
            'username' => 'membre',
            'displayName' => 'Membre',
            'password' => 'trop-court',
            'passwordConfirmation' => 'trop-court',
            'role' => 'proprietaire',
            'active' => true,
        ], true);
    } catch (InvalidArgumentException $error) {
        return;
    }
    throw new RuntimeException('Un rôle ou un mot de passe invalide a été accepté.');
});

test('SQLite permet le cycle créer, modifier et supprimer', static function (): void {
    $database = new Database(temporaryDirectory());
    $created = $database->createExpense(clair_validate_expense(sampleExpense()));
    assertTrue(
        preg_match('/^[0-9a-f-]{36}$/', $created['id']) === 1,
        'L’identifiant créé est invalide.'
    );

    $updated = $database->updateExpense(
        $created['id'],
        clair_validate_expense(sampleExpense(['name' => 'Test modifié', 'active' => false]))
    );
    assertSameValue('Test modifié', $updated['name']);
    assertSameValue(31, $updated['paymentDay']);
    assertSameValue(false, $updated['active']);
    assertSameValue(1, count($database->listExpenses()));
    assertSameValue(true, $database->deleteExpense($created['id']));
    assertSameValue([], $database->listExpenses());
});

test('SQLite permet d’administrer les catégories sans perdre les dépenses', static function (): void {
    $database = new Database(temporaryDirectory());
    $createdCategory = $database->createCategory(
        clair_validate_category([
            'name' => 'Personnel',
            'color' => '#123ABC',
        ])
    );
    $expense = $database->createExpense(
        clair_validate_expense(
            sampleExpense(['category' => 'Personnel']),
            $database->categoryNames()
        )
    );
    assertSameValue(1, $database->findCategoryById(
        $createdCategory['id']
    )['usageCount']);

    $updatedCategory = $database->updateCategory(
        $createdCategory['id'],
        clair_validate_category([
            'name' => 'Vie personnelle',
            'color' => '#ABC123',
        ])
    );
    assertSameValue('Vie personnelle', $updatedCategory['name']);
    assertSameValue(
        'Vie personnelle',
        $database->listExpenses()[0]['category']
    );

    $deletedCategory = $database->deleteCategory($createdCategory['id']);
    assertSameValue('Vie personnelle', $deletedCategory['name']);
    assertSameValue(
        'Vie personnelle',
        $database->listExpenses()[0]['category'],
        'La suppression d’une catégorie ne doit pas supprimer sa dépense.'
    );
    $breakdown = clair_monthly_breakdown_by_category(
        $database->listExpenses(),
        $database->listCategories()
    );
    assertSameValue(true, $breakdown[0]['missing']);
    assertSameValue($expense['amountCents'], $breakdown[0]['totalCents']);
});

test('SQLite gère des comptes individuels et des sessions révocables', static function (): void {
    $database = new Database(temporaryDirectory());
    $admin = $database->createInitialAdmin(
        'admin',
        'Administrateur',
        clair_hash_password('mot-de-passe-administrateur')
    );
    assertSameValue('admin', $admin['role']);
    assertSameValue(true, $database->hasUsers());

    $member = $database->createUser([
        'username' => 'marie',
        'displayName' => 'Marie',
        'passwordHash' => clair_hash_password('mot-de-passe-de-marie'),
        'role' => 'member',
        'active' => true,
    ]);
    assertSameValue(2, count($database->listUsers()));
    assertTrue(
        !array_key_exists('passwordHash', $database->listUsers()[0]),
        'Le hash du mot de passe ne doit jamais être listé.'
    );

    $updated = $database->updateUser($member['id'], [
        'username' => 'marie',
        'displayName' => 'Marie Dupont',
        'role' => 'viewer',
        'active' => true,
    ]);
    assertSameValue('viewer', $updated['role']);
    assertSameValue(2, $updated['sessionVersion']);

    $revoked = $database->revokeUserSessions($member['id']);
    assertSameValue(3, $revoked['sessionVersion']);
    assertSameValue(true, $database->deleteUser($member['id']));
    assertSameValue(1, count($database->listUsers()));
});

test('le dernier administrateur actif reste protégé', static function (): void {
    $database = new Database(temporaryDirectory());
    $admin = $database->createInitialAdmin(
        'admin',
        'Administrateur',
        clair_hash_password('mot-de-passe-administrateur')
    );

    try {
        $database->updateUser($admin['id'], [
            'username' => 'admin',
            'displayName' => 'Administrateur',
            'role' => 'viewer',
            'active' => true,
        ]);
    } catch (DomainException $error) {
        try {
            $database->deleteUser($admin['id']);
        } catch (DomainException $deleteError) {
            assertSameValue(1, $database->activeAdminCount());
            return;
        }
        throw new RuntimeException('Le dernier administrateur a pu être supprimé.');
    }
    throw new RuntimeException('Le dernier administrateur a pu perdre son rôle.');
});

test('une ancienne base reste lisible et reçoit la migration additive', static function (): void {
    $directory = temporaryDirectory();
    $pdo = new PDO('sqlite:' . $directory . DIRECTORY_SEPARATOR . 'depenses.sqlite');
    $pdo->exec(
        "CREATE TABLE expenses (
          id TEXT PRIMARY KEY,
          name TEXT NOT NULL,
          category TEXT NOT NULL,
          amount_cents INTEGER NOT NULL,
          frequency_count INTEGER NOT NULL,
          frequency_unit TEXT NOT NULL,
          next_due_date TEXT NOT NULL,
          end_date TEXT,
          active INTEGER NOT NULL DEFAULT 1,
          notes TEXT NOT NULL DEFAULT '',
          created_at TEXT NOT NULL,
          updated_at TEXT NOT NULL
        )"
    );
    $pdo->exec(
        "INSERT INTO expenses VALUES (
          'ancienne-id', 'Ancienne dépense', 'Maison', 2500, 1, 'month',
          '2026-08-01', NULL, 1, '', '2026-01-01T00:00:00Z', '2026-01-01T00:00:00Z'
        )"
    );
    unset($pdo);

    $database = new Database($directory);
    assertSameValue('Ancienne dépense', $database->listExpenses()[0]['name']);
    assertSameValue(1, $database->listExpenses()[0]['paymentDay']);
    $check = new PDO('sqlite:' . $directory . DIRECTORY_SEPARATOR . 'depenses.sqlite');
    $tables = $check
        ->query("SELECT name FROM sqlite_master WHERE type = 'table'")
        ->fetchAll(PDO::FETCH_COLUMN);
    assertTrue(in_array('login_attempts', $tables, true), 'La migration additive manque.');
    assertTrue(in_array('users', $tables, true), 'La table des comptes manque.');
    assertTrue(in_array('categories', $tables, true), 'La table des catégories manque.');
    assertTrue(
        in_array('Appartement', $database->categoryNames(), true) &&
        in_array('Indépendant complémentaire', $database->categoryNames(), true),
        'Les catégories initiales n’ont pas été ajoutées.'
    );
    $columns = $check
        ->query('PRAGMA table_info(expenses)')
        ->fetchAll(PDO::FETCH_ASSOC);
    assertTrue(
        in_array('payment_day', array_column($columns, 'name'), true),
        'La colonne du jour de prélèvement manque.'
    );
});

test('la limitation des connexions est persistée dans SQLite', static function (): void {
    $database = new Database(temporaryDirectory());
    for ($index = 0; $index < 5; $index += 1) {
        $database->registerFailedLogin('client-test', 1000);
    }
    assertSameValue(false, $database->canAttemptLogin('client-test', 1001));
    assertSameValue(true, $database->canAttemptLogin('client-test', 1600));
});

test('les ressources de l’interface sont entièrement locales', static function (): void {
    $root = dirname(__DIR__);
    $files = [
        $root . '/templates/setup.php',
        $root . '/templates/login.php',
        $root . '/templates/dashboard.php',
        $root . '/public/assets/app.js',
        $root . '/public/assets/app.css',
    ];
    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);
        assertTrue(
            preg_match("~(?:src|href)=[\"']https?://~i", $contents) !== 1,
            basename($file) . ' charge une ressource distante.'
        );
    }
});

test('le formulaire de dépense reste ouvert lors d’un clic sur l’arrière-plan', static function (): void {
    $script = (string) file_get_contents(
        dirname(__DIR__) . '/public/assets/app.js'
    );

    assertTrue(
        strpos($script, 'event.target === elements.modal') === false,
        'Un clic sur l’arrière-plan ferme encore le formulaire de dépense.'
    );
    assertTrue(
        strpos($script, 'action === "close-modal"') !== false &&
        strpos($script, 'event.key === "Escape"') !== false,
        'Les fermetures explicites du formulaire doivent rester disponibles.'
    );
});

test('les confirmations disparaissent automatiquement', static function (): void {
    $script = (string) file_get_contents(
        dirname(__DIR__) . '/public/assets/app.js'
    );

    assertTrue(
        strpos($script, 'window.setTimeout') !== false &&
        strpos($script, '}, 5000);') !== false &&
        strpos($script, 'elements.notice.hidden = true;') !== false,
        'Les confirmations doivent disparaître automatiquement après cinq secondes.'
    );
});

test('les montants de la chronologie restent au-dessus de leur point', static function (): void {
    $stylesheet = (string) file_get_contents(
        dirname(__DIR__) . '/public/assets/app.css'
    );

    assertTrue(
        preg_match(
            '/\.timeline-bubble\s*\{[^}]*top:\s*-10px;[^}]*' .
            'transform:\s*translateY\(-100%\);/s',
            $stylesheet
        ) === 1,
        'La bulle standard n’est pas ancrée au-dessus de son point.'
    );
    assertTrue(
        preg_match(
            '/\.timeline-marker:nth-child\(even\) \.timeline-bubble\s*' .
            '\{[^}]*top:\s*-34px;/s',
            $stylesheet
        ) === 1,
        'La bulle alternée n’est pas décalée vers le haut.'
    );
});

test('les six langues possèdent exactement le même catalogue', static function (): void {
    $catalog = clair_language_catalog();
    assertSameValue(['fr', 'uk', 'es', 'pt', 'it', 'nl'], array_keys($catalog));

    $frenchKeys = array_keys($catalog['fr']);
    sort($frenchKeys);
    foreach ($catalog as $code => $translations) {
        $keys = array_keys($translations);
        sort($keys);
        assertSameValue(
            $frenchKeys,
            $keys,
            "Le catalogue {$code} ne contient pas les mêmes clés que le français."
        );
    }
});

test('la langue choisie traduit aussi les calculs et validations serveur', static function (): void {
    $_COOKIE[CLAIR_LANGUAGE_COOKIE] = 'uk';
    assertSameValue('English (UK)', clair_supported_languages()['uk']['name']);
    assertSameValue('🇬🇧', clair_supported_languages()['uk']['flag']);
    assertSameValue('Language', clair_t('language_selector_label'));
    assertSameValue('€1,234.56', clair_format_money(123456));
    assertSameValue('Every 3 months', clair_frequency_label(3, 'month'));
    assertSameValue(
        'Home',
        clair_category_label('Maison')
    );
    $_COOKIE[CLAIR_LANGUAGE_COOKIE] = 'nl';
    assertSameValue('€ 1.234,56', clair_format_money(123456));
    $_COOKIE[CLAIR_LANGUAGE_COOKIE] = 'uk';

    try {
        clair_validate_expense(sampleExpense(['amountCents' => 0]));
    } catch (InvalidArgumentException $error) {
        assertSameValue('The amount must be greater than zero.', $error->getMessage());
        unset($_COOKIE[CLAIR_LANGUAGE_COOKIE]);
        return;
    }

    unset($_COOKIE[CLAIR_LANGUAGE_COOKIE]);
    throw new RuntimeException('La validation traduite n’a pas été déclenchée.');
});

test('une langue inconnue revient au français', static function (): void {
    $_COOKIE[CLAIR_LANGUAGE_COOKIE] = 'xx';
    assertSameValue('fr', clair_language_code());
    assertSameValue('Langue', clair_t('language_selector_label'));
    assertSameValue('clé_absente', clair_t('clé_absente'));
    unset($_COOKIE[CLAIR_LANGUAGE_COOKIE]);
});

test('le conteneur de production ne contient plus Node', static function (): void {
    $root = dirname(__DIR__);
    $dockerfile = strtolower((string) file_get_contents($root . '/Dockerfile'));
    $compose = strtolower((string) file_get_contents($root . '/compose.yaml'));
    $publisher = strtolower(
        (string) file_get_contents($root . '/scripts/publish-dockerhub.sh')
    );
    $generator = strtolower(
        (string) file_get_contents($root . '/scripts/generate-config.php')
    );

    assertTrue(strpos($dockerfile, 'from php:') !== false, 'L’image PHP manque.');
    assertTrue(
        strpos($dockerfile, 'lang.ini /var/www/html/lang.ini') !== false,
        'Le catalogue des langues manque dans l’image.'
    );
    assertTrue(strpos($dockerfile, 'node') === false, 'Node est encore dans l’image.');
    assertTrue(
        strpos($dockerfile, 'org.opencontainers.image.title') !== false,
        'Les métadonnées OCI de l’image manquent.'
    );
    assertTrue(strpos($dockerfile, 'user clair') !== false, 'Le conteneur ne descend pas ses privilèges.');
    assertTrue(
        strpos($dockerfile, 'container-entrypoint.sh') !== false &&
        strpos($dockerfile, 'entrypoint ["/opt/clair/container-entrypoint.sh"]') !== false,
        'Le premier démarrage automatique manque dans l’image.'
    );
    assertTrue(strpos($compose, 'read_only: true') !== false, 'Le système de fichiers doit rester en lecture seule.');
    assertTrue(strpos($compose, 'mem_limit: 192m') !== false, 'La limite mémoire légère manque.');
    assertTrue(
        strpos($compose, 'clair_setup_token') !== false,
        'Le code de première installation n’est pas transmis au conteneur.'
    );
    assertTrue(
        strpos($compose, '${clair_image:-clair-depenses:0.6.0}') !== false,
        'Le nom d’image Docker doit être configurable.'
    );
    assertTrue(
        strpos($generator, 'clair_image=') !== false,
        'Le générateur .env doit inclure le nom de l’image.'
    );
    assertTrue(
        strpos($publisher, '--platform linux/amd64,linux/arm64') !== false &&
        strpos($publisher, '--push') !== false,
        'Le script Docker Hub doit publier explicitement amd64 et arm64.'
    );
    assertTrue(
        strpos($publisher, 'password') === false &&
        strpos($publisher, 'token') === false,
        'Le script Docker Hub ne doit manipuler aucun secret.'
    );
});

test('aucune arborescence de l’ancienne application Node ne subsiste', static function (): void {
    $root = dirname(__DIR__);
    $obsoletePaths = [
        '.next',
        'app',
        'build',
        'components',
        'db',
        'drizzle',
        'examples',
        'lib',
        'worker',
    ];

    foreach ($obsoletePaths as $path) {
        assertTrue(
            !file_exists($root . DIRECTORY_SEPARATOR . $path),
            "Le chemin obsolète {$path} doit être supprimé."
        );
    }
});

foreach ($temporaryDirectories as $temporaryDirectory) {
    removeDirectory($temporaryDirectory);
}

echo "\n{$passed} test(s) réussi(s), {$failed} échec(s).\n";
exit($failed === 0 ? 0 : 1);
