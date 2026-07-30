<?php

declare(strict_types=1);

$image = trim((string) ($argv[1] ?? 'clair-depenses:0.6.0'));
if (
    $image === '' ||
    strlen($image) > 255 ||
    preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._\/-]*(?::[a-zA-Z0-9][a-zA-Z0-9._-]*)?$/', $image) !== 1
) {
    fwrite(STDERR, "Le nom de l’image Docker est invalide.\n");
    exit(1);
}

$token = rtrim(
    strtr(base64_encode(random_bytes(32)), '+/', '-_'),
    '='
);

echo "# Configuration locale de Clair — ne pas ajouter ce fichier à Git\n";
echo 'CLAIR_IMAGE=' . $image . "\n";
echo 'CLAIR_SETUP_TOKEN=' . $token . "\n";
echo "# Anciennes installations seulement : laisser vide après migration.\n";
echo "APP_PASSWORD_HASH_B64=\n";
echo "APP_SECURE_COOKIE=false\n";
echo "APP_TRUST_PROXY=false\n";
echo "APP_PORT=3410\n";
echo "TZ=Europe/Brussels\n";
