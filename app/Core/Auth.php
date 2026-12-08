<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    public static function issueToken(array $user): string
    {
        $header = self::b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::b64url(json_encode([
            'sub' => (int) $user['id'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'iat' => time(),
            'exp' => time() + (86400 * 7),
        ]));
        $secret = (string) Config::get('app_secret');
        $sig = self::b64url(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));
        $token = "{$header}.{$payload}.{$sig}";

        // Record session hash
        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare('INSERT INTO as27_user_sessions (user_id, token_hash, device_info, ip_address, expires_at) VALUES (:uid, :th, :dev, :ip, :exp)');
            $stmt->execute([
                ':uid' => (int) $user['id'],
                ':th' => hash('sha256', $token),
                ':dev' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 250),
                ':ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
                ':exp' => date('Y-m-d H:i:s', time() + (86400 * 7)),
            ]);
        } catch (\Throwable) {
            // Stateless token remains valid even if session table write is skipped
        }

        return $token;
    }

    public static function currentUser(): ?array
    {
        $token = self::extractToken();
        if ($token === null) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $sig] = $parts;
        $secret = (string) Config::get('app_secret');
        $expected = self::b64url(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $claims = json_decode(self::b64urlDecode($payload), true);
        if (!is_array($claims) || empty($claims['sub']) || (int) ($claims['exp'] ?? 0) < time()) {
            return null;
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, username, full_name, role, phone, community_id, enterprise_id, is_enterprise_member, student_id, student_major FROM as27_users WHERE id = :id AND is_active = 1 AND deleted_at IS NULL');
        $stmt->execute([':id' => (int) $claims['sub']]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function requireAuth(): array
    {
        $user = self::currentUser();
        if ($user === null) {
            Response::error('กรุณาเข้าสู่ระบบก่อนใช้งาน (Unauthorized)', 401);
        }
        return $user;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireAuth();
        if (!in_array($user['role'], $roles, true)) {
            Response::error('สิทธิ์การใช้งานไม่เพียงพอสำหรับส่วนนี้ (Forbidden)', 403);
        }
        return $user;
    }

    public static function auditLog(?int $actorId, string $action, string $table, ?string $targetId = null, array $meta = []): void
    {
        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare('INSERT INTO as27_audit_logs (actor_id, action, target_table, target_id, ip_address, meta_json) VALUES (:actor, :act, :tbl, :tid, :ip, :meta)');
            $stmt->execute([
                ':actor' => $actorId,
                ':act' => $action,
                ':tbl' => $table,
                ':tid' => $targetId,
                ':ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
                ':meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (\Throwable) {
            // Do not break main request on audit write error
        }
    }

    /**
     * File-backed PIN Brute-Force Rate Limiting: max 5 failed attempts per IP+identifier within 15 minutes (900s).
     */
    public static function checkPinRateLimit(string $identifier): void
    {
        $windowSec = 900;
        $maxAttempts = 5;
        $file = self::rateLimitFile($identifier);
        $attempts = self::readRateLimitAttempts($file, $windowSec);
        if (count($attempts) >= $maxAttempts) {
            $oldest = (int) min($attempts);
            $retryAfter = max(1, ($oldest + $windowSec) - time());
            Response::error(
                "ใส่รหัส PIN ผิดเกิน {$maxAttempts} ครั้ง กรุณารออีก " . (int) ceil($retryAfter / 60) . ' นาทีแล้วลองใหม่',
                429,
                ['retry_after_seconds' => $retryAfter],
                ['Retry-After: ' . $retryAfter]
            );
        }
    }

    public static function recordPinFailure(string $identifier): void
    {
        $windowSec = 900;
        $file = self::rateLimitFile($identifier);
        $attempts = self::readRateLimitAttempts($file, $windowSec);
        $attempts[] = time();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, json_encode($attempts), LOCK_EX);
    }

    public static function clearPinFailures(string $identifier): void
    {
        $file = self::rateLimitFile($identifier);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function rateLimitFile(string $identifier): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $key = hash('sha256', $ip . '|' . strtolower(trim($identifier)));
        return (string) Config::get('root_dir') . '/storage/rate_limits/pin_' . $key . '.json';
    }

    private static function readRateLimitAttempts(string $file, int $windowSec): array
    {
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        $arr = is_string($raw) ? json_decode($raw, true) : [];
        if (!is_array($arr)) {
            return [];
        }
        $cutoff = time() - $windowSec;
        return array_values(array_filter($arr, static fn ($ts): bool => is_int($ts) && $ts >= $cutoff));
    }

    private static function extractToken(): ?string
    {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (is_string($auth) && preg_match('/Bearer\s+(\S+)/i', $auth, $m)) {
            return $m[1];
        }
        if (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) {
            return trim((string) $_SERVER['HTTP_X_AUTH_TOKEN']);
        }
        if (!empty($_GET['token'])) {
            return trim((string) $_GET['token']);
        }
        return null;
    }

    private static function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64urlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
