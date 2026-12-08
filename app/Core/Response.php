<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function sendCorsHeaders(): void
    {
        $isProd = Config::isProduction();
        $allowed = trim((string) Config::get('allowed_origin', ''));
        $reqOrigin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));

        if ($isProd) {
            if ($allowed !== '' && $reqOrigin !== '' && strcasecmp($reqOrigin, $allowed) === 0) {
                header('Access-Control-Allow-Origin: ' . $allowed);
                header('Vary: Origin');
            }
        } else {
            header('Access-Control-Allow-Origin: ' . ($allowed !== '' ? $allowed : '*'));
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token, X-Idempotency-Key');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    public static function ok(mixed $data, array $meta = [], int $status = 200): never
    {
        self::sendCorsHeaders();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        $meta['server_time'] = date('c');
        if (!Config::isProduction()) {
            $meta['db_driver'] = Database::driver();
        }
        echo json_encode([
            'ok' => true,
            'data' => $data,
            'meta' => $meta,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function error(string $message, int $status = 400, array $details = [], array $extraHeaders = []): never
    {
        self::sendCorsHeaders();
        foreach ($extraHeaders as $h) {
            header($h);
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $payload = [
            'ok' => false,
            'error' => $message,
        ];
        if ($details !== []) {
            $payload['details'] = $details;
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function csv(string $filename, array $headers, array $rows): never
    {
        self::sendCorsHeaders();
        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Thai Excel compatibility
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }
        exit;
    }

    public static function jsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST ?: [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $_POST ?: [];
        }
        return $decoded;
    }
}
