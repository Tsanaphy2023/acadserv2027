<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;

final class AuthController
{
    public static function pinLogin(): never
    {
        $in = Response::jsonInput();
        $identifier = trim((string) ($in['identifier'] ?? $in['username'] ?? $in['phone'] ?? ''));
        $pin = trim((string) ($in['pin'] ?? ''));

        if ($identifier === '' || !preg_match('/^\d{6}$/', $pin)) {
            Response::error('กรุณากรอกชื่อผู้ใช้/เบอร์โทร และรหัส PIN 6 หลักให้ถูกต้อง', 422);
        }

        Auth::checkPinRateLimit($identifier);

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, username, full_name, role, phone, pin_hash, community_id, enterprise_id, is_enterprise_member FROM as27_users WHERE (username = :id1 OR phone = :id2) AND is_active = 1 AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([':id1' => $identifier, ':id2' => $identifier]);
        $user = $stmt->fetch();

        if (!$user || empty($user['pin_hash']) || !password_verify($pin, (string) $user['pin_hash'])) {
            Auth::recordPinFailure($identifier);
            Response::error('ชื่อผู้ใช้/เบอร์โทร หรือรหัส PIN 6 หลักไม่ถูกต้อง', 401);
        }

        Auth::clearPinFailures($identifier);

        $upd = $pdo->prepare('UPDATE as27_users SET last_login_at = :now WHERE id = :id');
        $upd->execute([':now' => Database::now(), ':id' => (int) $user['id']]);

        $token = Auth::issueToken($user);
        Auth::auditLog((int) $user['id'], 'pin_login', 'as27_users', (string) $user['id']);

        unset($user['pin_hash']);
        Response::ok([
            'token' => $token,
            'user' => [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
                'phone' => $user['phone'],
                'community_id' => $user['community_id'] !== null ? (int) $user['community_id'] : null,
                'enterprise_id' => $user['enterprise_id'] !== null ? (int) $user['enterprise_id'] : null,
                'is_enterprise_member' => (int) $user['is_enterprise_member'],
            ],
        ]);
    }

    public static function me(): never
    {
        $user = Auth::requireAuth();
        Response::ok(['user' => $user]);
    }
}
