<?php

/**
 * Applique le schéma sur la base configurée (DB_DRIVER=mysql|sqlite dans .env).
 * - mysql  : utilisé en production (hébergement mutualisé).
 * - sqlite : utilisé en local pour les tests, sans serveur DB à installer.
 *
 * Usage : php database/migrate.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use Dotenv\Dotenv;

$basePath = dirname(__DIR__);
Dotenv::createImmutable($basePath)->safeLoad();

$driver = $_ENV['DB_DRIVER'] ?? 'mysql';
$schemaFile = $driver === 'sqlite' ? __DIR__ . '/schema.sqlite.sql' : __DIR__ . '/schema.sql';

if (!is_file($schemaFile)) {
    fwrite(STDERR, "Fichier de schéma introuvable : {$schemaFile}\n");
    exit(1);
}

$db = Database::connection();
$sql = file_get_contents($schemaFile);

// Découpage naïf sur ";" en fin de ligne : suffisant, le schéma ne contient
// aucun point-virgule à l'intérieur d'une chaîne ou d'un corps de trigger multi-instructions.
$statements = array_filter(array_map('trim', explode(";\n", $sql)));

foreach ($statements as $statement) {
    if ($statement === '') {
        continue;
    }
    $db->exec($statement);
}

echo "Schéma appliqué avec succès (driver: {$driver}).\n";
