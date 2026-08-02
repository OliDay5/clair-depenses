<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

clair_security_headers();

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    $database = new Database();
} catch (Throwable $error) {
    error_log('Initialisation de Clair impossible : ' . $error->getMessage());
    if ($path === '/api/health' || strpos($path, '/api/') === 0) {
        clair_json_response(['status' => 'error'], 503);
    }
    http_response_code(503);
    echo '<!doctype html><html lang="' . clair_h(clair_html_language()) .
        '"><meta charset="utf-8"><title>Clair</title><body><h1>' .
        clair_h(clair_t('error_unavailable')) . '</h1></body></html>';
    exit;
}

if ($path === '/api/health' && $method === 'GET') {
    clair_json_response(['status' => $database->healthCheck() ? 'ok' : 'error']);
}

try {
    if (!$database->hasUsers()) {
        $legacyHash = clair_legacy_password_hash();
        if ($legacyHash !== null) {
            $database->createInitialAdmin(
                'admin',
                clair_t('role_admin'),
                $legacyHash
            );
        }
    }
} catch (Throwable $error) {
    error_log('Migration du compte historique impossible : ' . $error->getMessage());
    if (strpos($path, '/api/') === 0) {
        clair_json_response(
            ['error' => clair_t('error_security_config')],
            503
        );
    }
    http_response_code(503);
    echo '<!doctype html><html lang="' . clair_h(clair_html_language()) .
        '"><meta charset="utf-8"><title>Clair</title><body><h1>' .
        clair_h(clair_t('error_security_invalid')) . '</h1><p>' .
        clair_h(clair_t('error_check_env')) . '</p></body></html>';
    exit;
}

if ($path === '/api/setup/log-code' && $method === 'POST') {
    clair_require_same_origin();
    clair_require_csrf();
    if ($database->hasUsers()) {
        clair_json_response(
            ['error' => clair_t('error_setup_exists')],
            409
        );
    }

    try {
        $mode = clair_log_setup_token_for_operator();
        if ($mode === 'missing') {
            clair_json_response(
                ['error' => clair_t('error_setup_config')],
                503
            );
        }
        clair_json_response(['ok' => true, 'mode' => $mode]);
    } catch (RuntimeException $error) {
        error_log(
            'Réaffichage du code d’installation impossible : ' .
            $error->getMessage()
        );
        clair_json_response(
            ['error' => clair_t('error_setup_config')],
            503
        );
    }
}

if ($path === '/api/setup' && $method === 'POST') {
    clair_require_same_origin();
    if ($database->hasUsers()) {
        clair_json_response(
            ['error' => clair_t('error_setup_exists')],
            409
        );
    }

    try {
        $body = clair_request_json();
        $setupToken = is_array($body) && is_string($body['setupToken'] ?? null)
            ? $body['setupToken']
            : '';
        $clientKey = clair_client_key('premier-demarrage');
        $now = time();
        if (!$database->canAttemptLogin($clientKey, $now)) {
            clair_json_response(
                ['error' => clair_t('error_too_many_attempts')],
                429
            );
        }
        if (!clair_verify_setup_token($setupToken)) {
            $database->registerFailedLogin($clientKey, $now);
            clair_json_response(
                ['error' => clair_t('error_setup_token')],
                401
            );
        }

        $input = clair_validate_initial_admin($body);
        $user = $database->createInitialAdmin(
            $input['username'],
            $input['displayName'],
            clair_hash_password($input['password'])
        );
        if (!clair_clear_generated_setup_token()) {
            error_log(
                'Le code généré de première installation n’a pas pu être supprimé.'
            );
        }
        $database->clearLoginAttempts($clientKey);
        clair_open_session($user);
        clair_json_response([
            'ok' => true,
            'user' => $user,
            'csrfToken' => clair_csrf_token(),
        ], 201);
    } catch (InvalidArgumentException $error) {
        clair_json_response(['error' => $error->getMessage()], 400);
    } catch (RuntimeException $error) {
        error_log('Premier démarrage impossible : ' . $error->getMessage());
        clair_json_response(
            ['error' => clair_t('error_setup_config')],
            503
        );
    }
}

if ($path === '/api/auth/login' && $method === 'POST') {
    clair_require_same_origin();
    if (!$database->hasUsers()) {
        clair_json_response(
            ['error' => clair_t('error_setup_first')],
            409
        );
    }

    try {
        $body = clair_request_json();
    } catch (InvalidArgumentException $error) {
        clair_json_response(['error' => $error->getMessage()], 400);
    }

    $username = is_array($body) && is_string($body['username'] ?? null)
        ? strtolower(trim(substr($body['username'], 0, 100)))
        : '';
    $password = is_array($body) && is_string($body['password'] ?? null)
        ? $body['password']
        : '';
    $clientKey = clair_client_key($username);
    $networkKey = clair_client_key();
    $now = time();
    if (
        !$database->canAttemptLogin($clientKey, $now) ||
        !$database->canAttemptLogin($networkKey, $now)
    ) {
        clair_json_response(
            ['error' => clair_t('error_too_many_attempts')],
            429
        );
    }

    $user = $username !== ''
        ? $database->findUserByUsername($username)
        : null;
    $hash = $user !== null
        ? (string) $user['passwordHash']
        : clair_hash_password('identifiants-invalides-' . bin2hex(random_bytes(8)));
    if (
        $password === '' ||
        !password_verify($password, $hash) ||
        $user === null ||
        empty($user['active'])
    ) {
        $database->registerFailedLogin($clientKey, $now);
        if (!hash_equals($clientKey, $networkKey)) {
            $database->registerFailedLogin($networkKey, $now);
        }
        clair_json_response(['error' => clair_t('error_credentials')], 401);
    }

    if (clair_password_needs_rehash((string) $user['passwordHash'])) {
        $rehash = $database->replaceUserPassword(
            (string) $user['id'],
            clair_hash_password($password)
        );
        if ($rehash !== null) {
            $user = $rehash;
        }
    }
    $database->clearLoginAttempts($clientKey);
    if (!hash_equals($clientKey, $networkKey)) {
        $database->clearLoginAttempts($networkKey);
    }
    clair_open_session($user);
    clair_json_response([
        'ok' => true,
        'user' => $database->publicUser($user),
        'csrfToken' => clair_csrf_token(),
    ]);
}

if ($path === '/api/auth/me' && $method === 'GET') {
    $user = clair_require_authentication($database);
    clair_json_response(['user' => $user, 'csrfToken' => clair_csrf_token()]);
}

if ($path === '/api/auth/logout' && $method === 'POST') {
    clair_require_same_origin();
    clair_require_authentication($database);
    clair_require_csrf();
    clair_close_session();
    clair_json_response(['ok' => true]);
}

if ($path === '/api/users' && $method === 'GET') {
    clair_require_roles($database, ['admin']);
    clair_json_response(['users' => $database->listUsers()]);
}

if ($path === '/api/users' && $method === 'POST') {
    clair_require_same_origin();
    clair_require_roles($database, ['admin']);
    clair_require_csrf();
    try {
        $input = clair_validate_user_account(clair_request_json(), true);
        $input['passwordHash'] = clair_hash_password((string) $input['password']);
        unset($input['password']);
        clair_json_response(
            ['user' => $database->createUser($input)],
            201
        );
    } catch (InvalidArgumentException $error) {
        clair_json_response(['error' => $error->getMessage()], 400);
    } catch (PDOException $error) {
        if (strpos($error->getMessage(), 'users.username') !== false) {
            clair_json_response(
                ['error' => clair_t('error_username_used')],
                409
            );
        }
        throw $error;
    }
}

if (preg_match('#^/api/users/([0-9a-f-]{36})(/revoke)?$#i', $path, $matches) === 1) {
    clair_require_same_origin();
    $currentUser = clair_require_roles($database, ['admin']);
    clair_require_csrf();
    $id = strtolower($matches[1]);
    $action = $matches[2] ?? '';

    if ($action === '/revoke' && $method === 'POST') {
        if ($id === (string) $currentUser['id']) {
            clair_json_response(
                ['error' => clair_t('error_self_revoke')],
                400
            );
        }
        $user = $database->revokeUserSessions($id);
        if ($user === null) {
            clair_json_response(['error' => clair_t('error_account_not_found')], 404);
        }
        clair_json_response(['user' => $user]);
    }

    if ($action === '' && $method === 'PUT') {
        try {
            $input = clair_validate_user_account(clair_request_json(), false);
            if (
                $id === (string) $currentUser['id'] &&
                (!$input['active'] || $input['role'] !== 'admin')
            ) {
                clair_json_response(
                    ['error' => clair_t('error_self_admin')],
                    400
                );
            }
            if (is_string($input['password'])) {
                $input['passwordHash'] = clair_hash_password($input['password']);
            }
            unset($input['password']);
            $user = $database->updateUser($id, $input);
            if ($user === null) {
                clair_json_response(['error' => clair_t('error_account_not_found')], 404);
            }
            if ($id === (string) $currentUser['id']) {
                $privateUser = $database->findUserById($id);
                if ($privateUser !== null) {
                    clair_open_session($privateUser);
                }
            }
            clair_json_response([
                'user' => $user,
                'csrfToken' => clair_csrf_token(),
            ]);
        } catch (InvalidArgumentException | DomainException $error) {
            clair_json_response(['error' => $error->getMessage()], 400);
        } catch (PDOException $error) {
            if (strpos($error->getMessage(), 'users.username') !== false) {
                clair_json_response(
                    ['error' => clair_t('error_username_used')],
                    409
                );
            }
            throw $error;
        }
    }

    if ($action === '' && $method === 'DELETE') {
        if ($id === (string) $currentUser['id']) {
            clair_json_response(
                ['error' => clair_t('error_self_delete')],
                400
            );
        }
        try {
            if (!$database->deleteUser($id)) {
                clair_json_response(['error' => clair_t('error_account_not_found')], 404);
            }
            clair_json_response(['ok' => true]);
        } catch (DomainException $error) {
            clair_json_response(['error' => $error->getMessage()], 400);
        }
    }
}

if ($path === '/api/categories' && $method === 'GET') {
    clair_require_authentication($database);
    clair_json_response(['categories' => $database->listCategories()]);
}

if ($path === '/api/categories' && $method === 'POST') {
    clair_require_same_origin();
    clair_require_roles($database, ['admin']);
    clair_require_csrf();
    try {
        $input = clair_validate_category(clair_request_json());
        clair_json_response(
            ['category' => $database->createCategory($input)],
            201
        );
    } catch (InvalidArgumentException | DomainException $error) {
        clair_json_response(['error' => $error->getMessage()], 400);
    } catch (PDOException $error) {
        if (strpos($error->getMessage(), 'categories.name') !== false) {
            clair_json_response(
                ['error' => clair_t('error_category_used')],
                409
            );
        }
        throw $error;
    }
}

if (preg_match('#^/api/categories/([0-9a-f-]{36})$#i', $path, $matches) === 1) {
    clair_require_same_origin();
    clair_require_roles($database, ['admin']);
    clair_require_csrf();
    $id = strtolower($matches[1]);

    if ($method === 'PUT') {
        try {
            $existing = $database->findCategoryById($id);
            if ($existing === null) {
                clair_json_response(
                    ['error' => clair_t('error_category_not_found')],
                    404
                );
            }
            $input = clair_validate_category(clair_request_json());
            $category = $database->updateCategory($id, $input);
            if ($category === null) {
                clair_json_response(
                    ['error' => clair_t('error_category_not_found')],
                    404
                );
            }
            clair_json_response([
                'category' => $category,
                'previousName' => (string) $existing['name'],
            ]);
        } catch (InvalidArgumentException $error) {
            clair_json_response(['error' => $error->getMessage()], 400);
        } catch (PDOException $error) {
            if (strpos($error->getMessage(), 'categories.name') !== false) {
                clair_json_response(
                    ['error' => clair_t('error_category_used')],
                    409
                );
            }
            throw $error;
        }
    }

    if ($method === 'DELETE') {
        try {
            $category = $database->deleteCategory($id);
            if ($category === null) {
                clair_json_response(
                    ['error' => clair_t('error_category_not_found')],
                    404
                );
            }
            clair_json_response(['category' => $category]);
        } catch (DomainException $error) {
            clair_json_response(['error' => $error->getMessage()], 400);
        }
    }
}

if ($path === '/api/export' && $method === 'GET') {
    clair_require_authentication($database);
    $date = gmdate('Y-m-d');
    header('Content-Disposition: attachment; filename="clair-export-' . $date . '.json"');
    clair_json_response([
        'format' => 'clair-export',
        'version' => 2,
        'exportedAt' => gmdate('Y-m-d\TH:i:s\Z'),
        'categories' => $database->listCategories(),
        'expenses' => $database->listExpenses(),
    ]);
}

if ($path === '/api/expenses' && $method === 'GET') {
    clair_require_authentication($database);
    clair_json_response(['expenses' => $database->listExpenses()]);
}

if ($path === '/api/expenses' && $method === 'POST') {
    clair_require_same_origin();
    clair_require_roles($database, ['admin', 'member']);
    clair_require_csrf();
    try {
        $input = clair_validate_expense(
            clair_request_json(),
            $database->categoryNames()
        );
        clair_json_response(
            ['expense' => $database->createExpense($input)],
            201
        );
    } catch (InvalidArgumentException $error) {
        clair_json_response(['error' => $error->getMessage()], 400);
    }
}

if (preg_match('#^/api/expenses/([0-9a-f-]{36})$#i', $path, $matches) === 1) {
    clair_require_same_origin();
    clair_require_roles($database, ['admin', 'member']);
    clair_require_csrf();
    $id = strtolower($matches[1]);

    if ($method === 'PUT') {
        try {
            $input = clair_validate_expense(
                clair_request_json(),
                $database->categoryNames()
            );
            $expense = $database->updateExpense($id, $input);
            if ($expense === null) {
                clair_json_response(['error' => clair_t('error_expense_not_found')], 404);
            }
            clair_json_response(['expense' => $expense]);
        } catch (InvalidArgumentException $error) {
            clair_json_response(['error' => $error->getMessage()], 400);
        }
    }

    if ($method === 'DELETE') {
        if (!$database->deleteExpense($id)) {
            clair_json_response(['error' => clair_t('error_expense_not_found')], 404);
        }
        clair_json_response(['ok' => true]);
    }
}

if ($path === '/' && $method === 'GET') {
    clair_start_session();
    if (!$database->hasUsers() && !clair_is_development()) {
        try {
            $setupAvailable = clair_setup_token() !== null;
        } catch (RuntimeException $error) {
            $setupAvailable = false;
        }
        if ($setupAvailable) {
            try {
                clair_log_setup_token_for_operator();
            } catch (RuntimeException $error) {
                error_log(
                    'Le code d’installation existe mais ne peut pas être ' .
                    'réécrit dans le journal : ' . $error->getMessage()
                );
            }
        }
        $csrfToken = clair_csrf_token();
        require dirname(__DIR__) . '/templates/setup.php';
        exit;
    }

    $currentUser = clair_current_user($database);
    if ($currentUser === null) {
        require dirname(__DIR__) . '/templates/login.php';
        exit;
    }

    $expenses = $database->listExpenses();
    $categories = $database->listCategories();
    $activeExpenses = array_values(array_filter(
        $expenses,
        static function (array $expense): bool {
            return !empty($expense['active']);
        }
    ));
    $monthlyAverage = array_reduce(
        $activeExpenses,
        static function (int $sum, array $expense): int {
            return $sum + clair_monthly_average_cents($expense);
        },
        0
    );
    $annualAverage = array_reduce(
        $activeExpenses,
        static function (int $sum, array $expense): int {
            return $sum + clair_annual_average_cents($expense);
        },
        0
    );
    $monthlyReserveItems = clair_monthly_reserve_items($expenses);
    $monthlyReserve = clair_monthly_reserve_cents($expenses);
    $regularMonthly = max(0, $monthlyAverage - $monthlyReserve);
    $horizon = 12;
    $forecast = clair_build_forecast($expenses, $horizon);
    $horizonTotal = clair_horizon_total_cents($expenses, $horizon);
    $nextDue = clair_due_within_days($expenses, 30);
    $monthlyTimeline = clair_monthly_timeline($expenses);
    $categoryBreakdown = clair_monthly_breakdown_by_category(
        $expenses,
        $categories
    );
    $csrfToken = clair_csrf_token();
    $canEditExpenses = in_array(
        (string) $currentUser['role'],
        ['admin', 'member'],
        true
    );
    $canManageUsers =
        (string) $currentUser['role'] === 'admin' &&
        $database->hasUsers();
    $canManageCategories = (string) $currentUser['role'] === 'admin';
    require dirname(__DIR__) . '/templates/dashboard.php';
    exit;
}

if (strpos($path, '/api/') === 0) {
    clair_json_response(['error' => clair_t('error_route')], 404);
}

http_response_code(404);
echo '<!doctype html><html lang="' . clair_h(clair_html_language()) .
    '"><meta charset="utf-8"><title>' .
    clair_h(clair_t('error_page_not_found')) . '</title><body><h1>' .
    clair_h(clair_t('error_page_not_found')) . '</h1><p><a href="/">' .
    clair_h(clair_t('back_to_clair')) . '</a></p></body></html>';
