<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $instance = null;

    /**
     * DB_DRIVER=mysql (production, hébergement mutualisé) ou sqlite
     * (développement local / tests, sans serveur à installer).
     */
    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $driver = $_ENV['DB_DRIVER'] ?? 'mysql';

            try {
                self::$instance = $driver === 'sqlite'
                    ? self::connectSqlite()
                    : self::connectMysql();
            } catch (PDOException $e) {
                // Ne jamais exposer les identifiants de connexion dans le message d'erreur.
                throw new PDOException('Impossible de se connecter à la base de données.', (int) $e->getCode());
            }
        }

        return self::$instance;
    }

    private static function connectMysql(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $name = $_ENV['DB_DATABASE'] ?? '';
        $user = $_ENV['DB_USERNAME'] ?? '';
        $pass = $_ENV['DB_PASSWORD'] ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        return new PDO($dsn, $user, $pass, self::options());
    }

    private static function connectSqlite(): PDO
    {
        $configured = $_ENV['DB_SQLITE_PATH'] ?? 'database/database.sqlite';
        // Chemin relatif toujours résolu depuis la racine du projet, quel que soit le
        // répertoire courant d'où le script est lancé (CLI vs serveur web).
        $path = str_starts_with($configured, '/') ? $configured : dirname(__DIR__) . '/' . $configured;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, self::options());
        $pdo->exec('PRAGMA foreign_keys = ON;');

        return $pdo;
    }

    private static function options(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
    }
}
