<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $root = dirname(__DIR__, 2);
        $envFile = $root . '/.env';
        $env = [];

        if (is_file($envFile) && is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $trimmed, 2);
                $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
            }
        }

        $local = [];
        $localFile = __DIR__ . '/Config.local.php';
        if (is_file($localFile) && is_readable($localFile)) {
            $loaded = require $localFile;
            if (is_array($loaded)) {
                $local = $loaded;
            }
        }

        $get = static function (array $envKeys, string $localKey, string $default = '') use ($env, $local): string {
            if (isset($local[$localKey]) && $local[$localKey] !== '') {
                return (string) $local[$localKey];
            }
            foreach ($envKeys as $key) {
                $v = getenv($key);
                if ($v !== false && $v !== '') {
                    return (string) $v;
                }
                if (isset($env[$key]) && $env[$key] !== '') {
                    return (string) $env[$key];
                }
            }
            return $default;
        };

        $appEnv = strtolower($get(['ACADS_ENV', 'APP_ENV'], 'env', 'development'));

        self::$cache = [
            'root_dir' => $root,
            'env' => $appEnv,
            'db_driver' => $get(['ACADS_DB_DRIVER', 'DB_DRIVER'], 'db_driver', 'auto'),
            'db_host' => $get(['ACADS_DB_HOST', 'DB_HOST'], 'db_host', '127.0.0.1'),
            'db_port' => $get(['ACADS_DB_PORT', 'DB_PORT'], 'db_port', '3306'),
            'db_name' => $get(['ACADS_DB_NAME', 'DB_NAME'], 'db_name', 'acadserv2027'),
            'db_user' => $get(['ACADS_DB_USER', 'DB_USER'], 'db_user', 'root'),
            'db_pass' => $get(['ACADS_DB_PASS', 'DB_PASS'], 'db_pass', ''),
            'sqlite_path' => $get(['ACADS_SQLITE_PATH', 'SQLITE_PATH'], 'sqlite_path', $root . '/storage/acadserv2027.sqlite'),
            'app_secret' => $get(['ACADS_APP_SECRET', 'APP_SECRET'], 'app_secret', 'acadserv2027-dev-only-secret-change-in-production'),
            'allowed_origin' => $get(['ACADS_ALLOWED_ORIGIN', 'ALLOWED_ORIGIN'], 'allowed_origin', ''),
            'python_bin' => $get(['ACADS_PYTHON_BIN', 'PYTHON_BIN'], 'python_bin', 'python3'),
            'leqs_json_path' => $get(['ACADS_LEQS_JSON_PATH', 'LEQS_JSON_PATH'], 'leqs_json_path', '/Applications/XAMPP/xamppfiles/htdocs/LOQs-xAI2027/data/team_profiles.json'),
            'timezone' => $get(['ACADS_TZ', 'APP_TZ'], 'timezone', 'Asia/Bangkok'),
        ];

        date_default_timezone_set(self::$cache['timezone']);

        if ($appEnv === 'production') {
            @ini_set('display_errors', '0');
            @ini_set('display_startup_errors', '0');
            @ini_set('log_errors', '1');
            @ini_set('error_log', $root . '/storage/php_errors.log');
        }

        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function isProduction(): bool
    {
        return self::get('env', 'development') === 'production';
    }
}
