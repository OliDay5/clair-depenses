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

    $configuredToken = clair_env('CLAIR_SETUP_TOKEN');
    $setupToken = clair_ensure_setup_token();
    if ($configuredToken !== null) {
        fwrite(
            STDERR,
            "Clair : le code d’installation fourni dans CLAIR_SETUP_TOKEN est actif.\n"
        );
        exit(0);
    }

    fwrite(
        STDERR,
        "\n============================================================\n" .
        "CLAIR — PREMIÈRE INSTALLATION\n" .
        "Code d’installation : {$setupToken}\n" .
        "Copiez ce code dans la page d’accueil de Clair.\n" .
        "Il devient inutilisable après la création du premier compte.\n" .
        "============================================================\n\n"
    );
} catch (Throwable $error) {
    fwrite(
        STDERR,
        'Clair : préparation du premier démarrage impossible : ' .
        $error->getMessage() . "\n"
    );
    exit(1);
}
