<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;

final class FieldController
{
    public static function listFertilizerLogs(): never
    {
        $user = Auth::requireAuth();
        $pdo = Database::pdo();

        if (in_array($user['role'], ['pi_admin', 'researcher', 'executive_mou'], true)) {
            $rows = $pdo->query('SELECT fl.*, p.plot_code, p.plot_name, u.full_name AS farmer_name FROM as27_fertilizer_logs fl LEFT JOIN as27_durian_plots p ON fl.plot_id = p.id LEFT JOIN as27_users u ON fl.recorded_by = u.id ORDER BY fl.action_date DESC, fl.id DESC LIMIT 100')->fetchAll();
        } else {
            $stmt = $pdo->prepare('SELECT fl.*, p.plot_code, p.plot_name FROM as27_fertilizer_logs fl LEFT JOIN as27_durian_plots p ON fl.plot_id = p.id WHERE fl.recorded_by = :uid OR p.farmer_id = :fid ORDER BY fl.action_date DESC, fl.id DESC LIMIT 100');
            $stmt->execute([':uid' => (int) $user['id'], ':fid' => (int) $user['id']]);
            $rows = $stmt->fetchAll();
        }

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createFertilizerLog(): never
    {
        $user = Auth::requireAuth();
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $clientUuid = trim((string) ($in['client_uuid'] ?? ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? '')));
        if ($clientUuid !== '') {
            $dup = $pdo->prepare('SELECT * FROM as27_fertilizer_logs WHERE client_uuid = :cu LIMIT 1');
            $dup->execute([':cu' => $clientUuid]);
            $existing = $dup->fetch();
            if ($existing) {
                Response::ok($existing, ['idempotent_replay' => true]);
            }
        }

        $plotId = (int) ($in['plot_id'] ?? 0);
        if ($plotId <= 0) {
            $pStmt = $pdo->prepare('SELECT id FROM as27_durian_plots WHERE farmer_id = :fid AND is_active = 1 LIMIT 1');
            $pStmt->execute([':fid' => (int) $user['id']]);
            $plotId = (int) ($pStmt->fetchColumn() ?: 0);

            if ($plotId <= 0) {
                $pAny = $pdo->query('SELECT id FROM as27_durian_plots WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
                $plotId = (int) ($pAny ?: 0);
            }
        }
        if ($plotId <= 0) {
            Response::error('ไม่พบข้อมูลแปลงทุเรียนสำหรับบันทึกการใช้ปุ๋ย', 422);
        }

        $fertName = trim((string) ($in['fertilizer_name'] ?? $in['formula_name'] ?? ''));
        $qty = (float) ($in['quantity_kg_or_l'] ?? $in['quantity_kg'] ?? $in['quantity'] ?? 0);
        if ($fertName === '' || $qty <= 0) {
            Response::error('กรุณาระบุชื่อปุ๋ยและปริมาณให้ถูกต้อง', 422);
        }

        $photoPath = null;
        $rawPhoto = $in['receipt_photo_base64'] ?? $in['receipt_image_base64'] ?? null;
        if (!empty($rawPhoto) && is_string($rawPhoto)) {
            $photoPath = self::saveBase64Image($rawPhoto, 'receipts');
        } elseif (!empty($in['receipt_photo_path'])) {
            $photoPath = trim((string) $in['receipt_photo_path']);
        }

        $logType = in_array(($in['log_type'] ?? 'purchase'), ['purchase', 'application'], true) ? (string) $in['log_type'] : 'purchase';
        $rawDate = (string) ($in['action_date'] ?? $in['log_date'] ?? '');
        $actionDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : date('Y-m-d');
        $isBio = (!empty($in['is_biofertilizer']) || (($in['fertilizer_type'] ?? '') === 'bio')) ? 1 : 0;

        $ins = $pdo->prepare('INSERT INTO as27_fertilizer_logs (plot_id, recommendation_id, log_type, action_date, fertilizer_name, is_biofertilizer, quantity_kg_or_l, n_element_kg, total_cost_thb, receipt_photo_path, recorded_by, client_uuid) VALUES (:pid, :rid, :lt, :ad, :fn, :bio, :qty, :nkg, :cost, :photo, :uid, :cu)');
        $ins->execute([
            ':pid' => $plotId,
            ':rid' => !empty($in['recommendation_id']) ? (int) $in['recommendation_id'] : null,
            ':lt' => $logType,
            ':ad' => $actionDate,
            ':fn' => $fertName,
            ':bio' => $isBio,
            ':qty' => $qty,
            ':nkg' => isset($in['n_element_kg']) && $in['n_element_kg'] !== '' ? (float) $in['n_element_kg'] : null,
            ':cost' => (float) ($in['total_cost_thb'] ?? $in['cost_thb'] ?? 0),
            ':photo' => $photoPath,
            ':uid' => (int) $user['id'],
            ':cu' => $clientUuid !== '' ? $clientUuid : null,
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog((int) $user['id'], 'create', 'as27_fertilizer_logs', (string) $newId);
        $row = $pdo->query("SELECT * FROM as27_fertilizer_logs WHERE id = {$newId}")->fetch();
        Response::ok($row, [], 201);
    }

    public static function listSocialEngineerRecords(): never
    {
        $user = Auth::requireAuth();
        $pdo = Database::pdo();

        $sql = 'SELECT se.*, u.full_name AS student_name, c.name_th AS community_name FROM as27_social_engineer_records se LEFT JOIN as27_users u ON se.student_id = u.id LEFT JOIN as27_communities c ON se.community_id = c.id ORDER BY se.created_at DESC, se.id DESC LIMIT 100';
        $rows = $pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['payload'] = json_decode((string) ($r['payload_json'] ?? '{}'), true) ?: [];
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createSocialEngineerRecord(): never
    {
        $user = Auth::requireRole(['pi_admin', 'researcher', 'social_engineer']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $clientUuid = trim((string) ($in['client_uuid'] ?? ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? '')));
        if ($clientUuid !== '') {
            $dup = $pdo->prepare('SELECT * FROM as27_social_engineer_records WHERE client_uuid = :cu LIMIT 1');
            $dup->execute([':cu' => $clientUuid]);
            $existing = $dup->fetch();
            if ($existing) {
                Response::ok($existing, ['idempotent_replay' => true]);
            }
        }

        $toolType = trim((string) ($in['tool_type'] ?? 'fa_prathan'));
        $allowedTools = ['fa_prathan', 'nalika_chiwit', 'timeline_phattana', 'phaenthi_khon', 'life_clock', 'timeline', 'actor_map'];
        if (!in_array($toolType, $allowedTools, true)) {
            Response::error('ชนิดเครื่องมือวิศวกรสังคมไม่ถูกต้อง', 422);
        }

        $courseCode = trim((string) ($in['course_code'] ?? '4103701'));
        if (!in_array($courseCode, ['4103701', '4104601', '4014973'], true)) {
            Response::error('รหัสรายวิชาบูรณาการต้องเป็น 4103701, 4104601 หรือ 4014973', 422);
        }

        $title = trim((string) ($in['title'] ?? ''));
        $communityId = (int) ($in['community_id'] ?? $user['community_id'] ?? 1);
        if ($title === '') {
            Response::error('กรุณาระบุหัวข้อบันทึกเครื่องมือวิศวกรสังคม', 422);
        }

        $payloadObj = $in['payload'] ?? $in['payload_json'] ?? ['notes' => (string) ($in['notes'] ?? $in['summary'] ?? '')];
        $payloadJson = is_string($payloadObj) ? $payloadObj : json_encode($payloadObj, JSON_UNESCAPED_UNICODE);

        $photoPaths = [];
        if (!empty($in['photo_base64']) && is_string($in['photo_base64'])) {
            $saved = self::saveBase64Image($in['photo_base64'], 'se_media');
            if ($saved !== null) {
                $photoPaths[] = $saved;
            }
        }

        $ins = $pdo->prepare('INSERT INTO as27_social_engineer_records (student_id, community_id, course_code, tool_type, title, payload_json, gps_lat, gps_lng, photo_paths_json, client_uuid) VALUES (:sid, :cid, :cc, :tt, :title, :pj, :lat, :lng, :pp, :cu)');
        $ins->execute([
            ':sid' => (int) $user['id'],
            ':cid' => $communityId,
            ':cc' => $courseCode,
            ':tt' => $toolType,
            ':title' => $title,
            ':pj' => $payloadJson,
            ':lat' => isset($in['gps_lat']) && $in['gps_lat'] !== '' ? (float) $in['gps_lat'] : null,
            ':lng' => isset($in['gps_lng']) && $in['gps_lng'] !== '' ? (float) $in['gps_lng'] : null,
            ':pp' => json_encode($photoPaths, JSON_UNESCAPED_UNICODE),
            ':cu' => $clientUuid !== '' ? $clientUuid : null,
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog((int) $user['id'], 'create', 'as27_social_engineer_records', (string) $newId);
        $row = $pdo->query("SELECT * FROM as27_social_engineer_records WHERE id = {$newId}")->fetch();
        Response::ok($row, [], 201);
    }

    private static function saveBase64Image(string $dataUri, string $subDir): ?string
    {
        if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/i', $dataUri, $m)) {
            return null;
        }
        $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $raw = base64_decode($m[2], true);
        if ($raw === false || strlen($raw) > 512 * 1024) {
            return null;
        }

        $root = (string) Config::get('root_dir');
        $dir = $root . '/storage/uploads/' . $subDir;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        file_put_contents($dir . '/' . $filename, $raw);
        return 'storage/uploads/' . $subDir . '/' . $filename;
    }
}
