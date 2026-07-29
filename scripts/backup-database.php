<?php

declare(strict_types=1);

if ($argc !== 3) {
    fwrite(STDERR, "Usage : php backup-database.php SOURCE DESTINATION\n");
    exit(1);
}

$sourcePath = $argv[1];
$destinationPath = $argv[2];
$destinationDirectory = dirname($destinationPath);
if (
    !is_dir($destinationDirectory) &&
    !mkdir($destinationDirectory, 0700, true) &&
    !is_dir($destinationDirectory)
) {
    fwrite(STDERR, "Le dossier de destination ne peut pas être créé.\n");
    exit(1);
}
if (!is_file($sourcePath) || file_exists($destinationPath)) {
    fwrite(STDERR, "La source est absente ou la destination existe déjà.\n");
    exit(1);
}

$database = new PDO('sqlite:' . $sourcePath);
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA busy_timeout = 5000');
$database->exec('VACUUM INTO ' . $database->quote($destinationPath));

$backup = new PDO('sqlite:' . $destinationPath);
$integrity = $backup->query('PRAGMA integrity_check')->fetchColumn();
if ($integrity !== 'ok') {
    fwrite(STDERR, "La sauvegarde SQLite n’est pas intègre.\n");
    exit(1);
}

echo $destinationPath . PHP_EOL;
