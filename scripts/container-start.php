<?php

declare(strict_types=1);

require_once '/var/www/html/src/bootstrap.php';

try {
    $database = new Database();
    if ($database->hasUsers()) {
        if (!clair_clear_generated_setup_token()) {
            fwrite(
                STDERR,
                "Clair : l’ancien code d’installation n’a pas pu être supprimé.\n"
            );
        }
        exit(0);
    }

    clair_ensure_setup_token();
    try {
        clair_log_setup_token_for_operator();
    } catch (Throwable $error) {
        fwrite(
            STDERR,
            'Clair : le code existe dans /app/data/.clair-setup-token, ' .
            "mais le journal ne peut pas l’afficher.\n"
        );
    }
} catch (Throwable $error) {
    fwrite(
        STDERR,
        'Clair : préparation du premier démarrage impossible : ' .
        $error->getMessage() . "\n"
    );
    exit(1);
}
