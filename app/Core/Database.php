<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $mode = (string) Config::get('db_driver', 'auto');

        if ($mode === 'mysql' || $mode === 'auto') {
            try {
                $host = (string) Config::get('db_host', '127.0.0.1');
                $port = (string) Config::get('db_port', '3306');
                $name = (string) Config::get('db_name', 'acadserv2027');
                $user = (string) Config::get('db_user', 'root');
                $pass = (string) Config::get('db_pass', '');

                $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
                $pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 2,
                ]);
                if (!self::tableExistsMysql($pdo, 'as27_budget_tracking')) {
                    self::bootstrapMysql($pdo);
                }
                self::$pdo = $pdo;
                self::$driver = 'mysql';
                return self::$pdo;
            } catch (PDOException $e) {
                if ($mode === 'mysql') {
                    throw $e;
                }
                // Automatic fallback to SQLite3 when MariaDB/MySQL is stopped locally
            }
        }

        $sqlitePath = (string) Config::get('sqlite_path');
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $needsBootstrap = !is_file($sqlitePath) || filesize($sqlitePath) === 0;

        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');

        if ($needsBootstrap || !self::tableExistsSqlite($pdo, 'as27_budget_tracking')) {
            self::bootstrapSqlite($pdo);
        }

        self::$pdo = $pdo;
        self::$driver = 'sqlite';
        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$pdo === null) {
            self::pdo();
        }
        return self::$driver;
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    private static function tableExistsMysql(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t');
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function bootstrapMysql(PDO $pdo): void
    {
        $root = (string) Config::get('root_dir');
        foreach (['schema_mysql.sql', 'seed_mysql.sql'] as $file) {
            $path = $root . '/database/' . $file;
            if (!is_file($path)) {
                continue;
            }
            $sql = (string) file_get_contents($path);
            if ($sql === '' || preg_match('/\bDROP\s+(TABLE|DATABASE)\b/i', $sql)) {
                continue;
            }
            foreach (self::splitSqlStatements($sql) as $statement) {
                $pdo->exec($statement);
            }
        }
    }

    /**
     * Safely splits a SQL dump into individual statements, respecting single-quoted strings and -- comments.
     */
    private static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buf = '';
        $inString = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            // Skip -- line comments when outside string literals
            if (!$inString && $ch === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($ch === "'") {
                // Handle backslash escape (\') or doubled single quote ('')
                if ($inString && $next === "'") {
                    $buf .= "''";
                    $i++;
                    continue;
                }
                $escaped = ($i > 0 && $sql[$i - 1] === '\\');
                if (!$escaped) {
                    $inString = !$inString;
                }
            }

            if (!$inString && $ch === ';') {
                $trimmed = trim($buf);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        $trimmed = trim($buf);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }
        return $statements;
    }

    private static function tableExistsSqlite(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name = :t");
        $stmt->execute([':t' => $table]);
        return (bool) $stmt->fetchColumn();
    }

    private static function bootstrapSqlite(PDO $pdo): void
    {
        $root = (string) Config::get('root_dir');
        $schemaSql = file_get_contents($root . '/database/schema_sqlite.sql');
        $seedSql = file_get_contents($root . '/database/seed_sqlite.sql');

        if ($schemaSql !== false) {
            $pdo->exec($schemaSql);
        }
        if ($seedSql !== false) {
            $pdo->exec($seedSql);
        }
    }
}
