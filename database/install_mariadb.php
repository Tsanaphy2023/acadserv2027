<?php
declare(strict_types=1);

/**
 * CLI-Only Safe Idempotent MariaDB/MySQL Bootstrapper for AcadServ2027
 * Usage: php database/install_mariadb.php
 * Safe for shared MariaDB databases (uses CREATE TABLE IF NOT EXISTS & INSERT IGNORE INTO — NEVER drops tables).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden: CLI execution only.\n";
    exit(1);
}

require_once dirname(__DIR__) . '/app/Core/Config.php';

use App\Core\Config;

$host = (string) Config::get('db_host', '127.0.0.1');
$port = (string) Config::get('db_port', '3306');
$name = (string) Config::get('db_name', 'acadserv2027');
$user = (string) Config::get('db_user', 'root');
$pass = (string) Config::get('db_pass', '');

echo "[AcadServ2027] Connecting to MariaDB/MySQL {$user}@{$host}:{$port}/{$name}...\n";

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, "[ERROR] Connection failed: " . $e->getMessage() . "\n");
    exit(1);
}

foreach (['schema_mysql.sql', 'seed_mysql.sql'] as $file) {
    $path = __DIR__ . '/' . $file;
    if (!is_file($path)) {
        fwrite(STDERR, "[ERROR] Missing SQL file: {$path}\n");
        exit(1);
    }
    $sql = (string) file_get_contents($path);
    if (preg_match('/\bDROP\s+(TABLE|DATABASE)\b/i', $sql)) {
        fwrite(STDERR, "[ABORT] Destructive DROP statement detected in {$file}!\n");
        exit(1);
    }
    echo "[AcadServ2027] Applying {$file} (idempotent)...\n";
    $pdo->exec($sql);
}

$budget = (float) $pdo->query('SELECT COALESCE(SUM(planned_amount), 0) FROM as27_budget_tracking WHERE is_active = 1 AND deleted_at IS NULL')->fetchColumn();
$team = (int) $pdo->query('SELECT COUNT(*) FROM as27_team_profiles WHERE is_active = 1 AND deleted_at IS NULL')->fetchColumn();
echo "[OK] MariaDB bootstrap complete! Active Budget = " . number_format($budget, 2) . " THB | LEQs Team = {$team} members.\n";
