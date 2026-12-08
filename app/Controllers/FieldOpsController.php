<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;

final class FieldOpsController
{
    public static function listEvents(): never
    {
        $pdo = Database::pdo();
        $rows = $pdo->query("SELECT e.*, c.name_th AS community_name, a.title_th AS activity_title,
            (SELECT COUNT(*) FROM as27_field_checkins fc WHERE fc.field_event_id = e.id) AS checkin_count
            FROM as27_field_events e
            LEFT JOIN as27_communities c ON e.community_id = c.id
            LEFT JOIN as27_activities a ON e.activity_id = a.id
            WHERE e.is_active = 1 AND e.deleted_at IS NULL
            ORDER BY e.event_date DESC, e.id DESC")->fetchAll();

        foreach ($rows as &$r) {
            $r['title'] = $r['title_th'];
            $r['location_name'] = $r['venue'];
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createEvent(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'social_engineer']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $title = trim((string) ($in['title'] ?? $in['title_th'] ?? ''));
        $communityId = (int) ($in['community_id'] ?? $actor['community_id'] ?? 1);
        $eventDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['event_date'] ?? ''))
            ? (string) $in['event_date']
            : date('Y-m-d');

        if ($title === '') {
            Response::error('กรุณาระบุชื่อกิจกรรมลงพื้นที่', 422);
        }

        $qrToken = bin2hex(random_bytes(16));
        $ins = $pdo->prepare('INSERT INTO as27_field_events (activity_id, community_id, title_th, event_date, venue, gps_lat, gps_lng, qr_checkin_token, lead_user_id, status) VALUES (:aid, :cid, :title, :dt, :venue, :lat, :lng, :qr, :lead, :st)');
        $ins->execute([
            ':aid' => !empty($in['activity_id']) ? (int) $in['activity_id'] : null,
            ':cid' => $communityId,
            ':title' => $title,
            ':dt' => $eventDate,
            ':venue' => trim((string) ($in['location_name'] ?? $in['venue'] ?? '')),
            ':lat' => isset($in['gps_lat']) && $in['gps_lat'] !== '' ? (float) $in['gps_lat'] : null,
            ':lng' => isset($in['gps_lng']) && $in['gps_lng'] !== '' ? (float) $in['gps_lng'] : null,
            ':qr' => $qrToken,
            ':lead' => (int) $actor['id'],
            ':st' => 'ongoing',
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog((int) $actor['id'], 'create', 'as27_field_events', (string) $newId);
        $row = $pdo->query("SELECT * FROM as27_field_events WHERE id = {$newId}")->fetch();
        $row['title'] = $row['title_th'];
        $row['location_name'] = $row['venue'];
        Response::ok($row, [], 201);
    }

    public static function listCheckins(): never
    {
        $pdo = Database::pdo();
        $eventId = isset($_GET['event_id']) && $_GET['event_id'] !== '' ? (int) $_GET['event_id'] : 0;

        $sql = "SELECT fc.*, e.title_th AS event_title,
            COALESCE(r.applicant_name, u.full_name, 'ผู้เข้าร่วมภาคสนาม') AS full_name,
            COALESCE(r.phone, u.phone, '') AS phone,
            r.qr_ticket_token
            FROM as27_field_checkins fc
            LEFT JOIN as27_field_events e ON fc.field_event_id = e.id
            LEFT JOIN as27_activity_registrations r ON fc.registration_id = r.id
            LEFT JOIN as27_users u ON fc.user_id = u.id";
        if ($eventId > 0) {
            $stmt = $pdo->prepare($sql . ' WHERE fc.field_event_id = :eid ORDER BY fc.checked_in_at DESC, fc.id DESC');
            $stmt->execute([':eid' => $eventId]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = $pdo->query($sql . ' ORDER BY fc.checked_in_at DESC, fc.id DESC LIMIT 200')->fetchAll();
        }

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createCheckin(): never
    {
        $actor = Auth::currentUser();
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $eventId = (int) ($in['field_event_id'] ?? $in['event_id'] ?? 0);
        if ($eventId <= 0) {
            Response::error('กรุณาระบุ field_event_id ที่ต้องการเช็คอิน', 422);
        }

        $clientUuid = trim((string) ($in['client_uuid'] ?? ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? '')));
        if ($clientUuid !== '') {
            $dup = $pdo->prepare('SELECT * FROM as27_field_checkins WHERE client_uuid = :cu LIMIT 1');
            $dup->execute([':cu' => $clientUuid]);
            $existing = $dup->fetch();
            if ($existing) {
                Response::ok($existing, ['idempotent_replay' => true, 'duplicate' => true]);
            }
        }

        $qrToken = trim((string) ($in['qr_ticket_token'] ?? ''));
        $fullName = trim((string) ($in['full_name'] ?? ''));
        $phone = preg_replace('/[^0-9]/', '', (string) ($in['phone'] ?? '')) ?? '';

        $registrationId = null;
        $userId = null;

        if ($qrToken !== '') {
            $rStmt = $pdo->prepare('SELECT id, user_id, applicant_name, phone FROM as27_activity_registrations WHERE qr_ticket_token = :qr AND is_active = 1 AND deleted_at IS NULL LIMIT 1');
            $rStmt->execute([':qr' => $qrToken]);
            $reg = $rStmt->fetch();
            if (!$reg) {
                Response::error('ไม่พบ QR e-Ticket นี้ในระบบลงทะเบียน', 404);
            }
            $registrationId = (int) $reg['id'];
            $userId = $reg['user_id'] !== null ? (int) $reg['user_id'] : null;
            $fullName = (string) $reg['applicant_name'];
            $phone = (string) $reg['phone'];

            // Prevent duplicate check-in for same event + registration
            $dupReg = $pdo->prepare('SELECT * FROM as27_field_checkins WHERE field_event_id = :eid AND registration_id = :rid LIMIT 1');
            $dupReg->execute([':eid' => $eventId, ':rid' => $registrationId]);
            $existingReg = $dupReg->fetch();
            if ($existingReg) {
                $existingReg['full_name'] = $fullName;
                $existingReg['phone'] = $phone;
                $existingReg['qr_ticket_token'] = $qrToken;
                Response::ok($existingReg, ['duplicate' => true, 'message' => 'ผู้เข้าร่วมท่านนี้เช็คอินในกิจกรรมนี้แล้ว']);
            }
        } elseif ($fullName !== '') {
            // Manual check-in: resolve or create lightweight farmer record
            if ($phone !== '') {
                $uStmt = $pdo->prepare('SELECT id FROM as27_users WHERE phone = :ph LIMIT 1');
                $uStmt->execute([':ph' => $phone]);
                $userId = (int) ($uStmt->fetchColumn() ?: 0);
            }
            if (!$userId) {
                $uname = 'chk_' . substr(bin2hex(random_bytes(4)), 0, 8);
                $insU = $pdo->prepare("INSERT INTO as27_users (username, full_name, role, phone, pdpa_consent_accepted) VALUES (:un, :fn, 'farmer', :ph, 1)");
                $insU->execute([':un' => $uname, ':fn' => $fullName, ':ph' => $phone !== '' ? $phone : null]);
                $userId = (int) $pdo->lastInsertId();
            }
        } else {
            Response::error('กรุณาระบุ qr_ticket_token หรือ ชื่อ-สกุลผู้เข้าร่วม', 422);
        }

        $rawMethod = strtolower(trim((string) ($in['checkin_method'] ?? ($qrToken !== '' ? 'qr' : 'manual'))));
        $method = match ($rawMethod) {
            'qr', 'qr_scan' => 'qr_scan',
            'gps', 'gps_self' => 'gps_self',
            default => 'staff_manual',
        };

        $now = Database::now();
        $ins = $pdo->prepare('INSERT INTO as27_field_checkins (field_event_id, user_id, registration_id, checkin_method, gps_lat, gps_lng, checked_in_by, checked_in_at, client_uuid) VALUES (:eid, :uid, :rid, :m, :lat, :lng, :cby, :cat, :cu)');
        $ins->execute([
            ':eid' => $eventId,
            ':uid' => $userId,
            ':rid' => $registrationId,
            ':m' => $method,
            ':lat' => isset($in['gps_lat']) && $in['gps_lat'] !== '' ? (float) $in['gps_lat'] : null,
            ':lng' => isset($in['gps_lng']) && $in['gps_lng'] !== '' ? (float) $in['gps_lng'] : null,
            ':cby' => $actor ? (int) $actor['id'] : null,
            ':cat' => $now,
            ':cu' => $clientUuid !== '' ? $clientUuid : null,
        ]);
        $newId = (int) $pdo->lastInsertId();

        if ($registrationId !== null) {
            $updR = $pdo->prepare('UPDATE as27_activity_registrations SET checked_in_at = :now WHERE id = :id');
            $updR->execute([':now' => $now, ':id' => $registrationId]);
        }

        Auth::auditLog($actor ? (int) $actor['id'] : null, 'checkin', 'as27_field_checkins', (string) $newId, ['event_id' => $eventId]);
        $row = $pdo->query("SELECT * FROM as27_field_checkins WHERE id = {$newId}")->fetch();
        $row['full_name'] = $fullName;
        $row['phone'] = $phone;
        $row['qr_ticket_token'] = $qrToken !== '' ? $qrToken : null;
        Response::ok($row, [], 201);
    }

    public static function listFormTemplates(): never
    {
        $pdo = Database::pdo();
        $rows = $pdo->query("SELECT t.*,
            (SELECT COUNT(*) FROM as27_dynamic_form_submissions s WHERE s.template_id = t.id) AS submission_count
            FROM as27_dynamic_form_templates t
            WHERE t.is_active = 1 AND t.deleted_at IS NULL
            ORDER BY t.id DESC")->fetchAll();

        foreach ($rows as &$r) {
            $decoded = json_decode((string) ($r['schema_json'] ?? '[]'), true);
            $r['title'] = $r['title_th'];
            $r['form_type'] = $r['module_type'];
            $r['is_published'] = 1;
            if (is_array($decoded) && isset($decoded['fields']) && is_array($decoded['fields'])) {
                $r['description'] = (string) ($decoded['description'] ?? '');
                $r['fields'] = $decoded['fields'];
                $r['schema'] = $decoded['fields'];
            } else {
                $r['description'] = '';
                $r['fields'] = is_array($decoded) ? $decoded : [];
                $r['schema'] = $r['fields'];
            }
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createFormTemplate(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'social_engineer']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $title = trim((string) ($in['title'] ?? $in['title_th'] ?? ''));
        $rawSchema = $in['schema_json'] ?? $in['fields'] ?? [];
        if (is_string($rawSchema)) {
            $rawSchema = json_decode($rawSchema, true) ?: [];
        }
        if ($title === '' || !is_array($rawSchema) || count($rawSchema) === 0) {
            Response::error('กรุณาระบุชื่อแบบฟอร์มและเพิ่มคำถามอย่างน้อย 1 ข้อ', 422);
        }

        $formType = trim((string) ($in['form_type'] ?? $in['module_type'] ?? 'custom'));
        $allowedTypes = ['soil_leaf', 'rcbd', 'social_engineer', 'pre_post', 'gvh', 'fertilizer_log', 'custom'];
        if (!in_array($formType, $allowedTypes, true)) {
            $formType = 'custom';
        }

        $formCode = 'FRM-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $storedPayload = [
            'description' => trim((string) ($in['description'] ?? '')),
            'community_id' => !empty($in['community_id']) ? (int) $in['community_id'] : null,
            'is_published' => array_key_exists('is_published', $in) ? (bool) $in['is_published'] : true,
            'fields' => $rawSchema,
        ];

        $ins = $pdo->prepare('INSERT INTO as27_dynamic_form_templates (form_code, title_th, module_type, schema_json, version, is_active, created_by) VALUES (:fc, :title, :mt, :sj, 1, 1, :cb)');
        $ins->execute([
            ':fc' => $formCode,
            ':title' => $title,
            ':mt' => $formType,
            ':sj' => json_encode($storedPayload, JSON_UNESCAPED_UNICODE),
            ':cb' => (int) $actor['id'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog((int) $actor['id'], 'create', 'as27_dynamic_form_templates', (string) $newId);
        $row = $pdo->query("SELECT * FROM as27_dynamic_form_templates WHERE id = {$newId}")->fetch();
        $row['title'] = $row['title_th'];
        $row['fields'] = $rawSchema;
        $row['description'] = $storedPayload['description'];
        Response::ok($row, [], 201);
    }

    public static function deleteFormTemplate(int $id): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'social_engineer']);
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('UPDATE as27_dynamic_form_templates SET is_active = 0, deleted_at = :now WHERE id = :id');
        $stmt->execute([':now' => Database::now(), ':id' => $id]);
        Auth::auditLog((int) $actor['id'], 'soft_delete', 'as27_dynamic_form_templates', (string) $id);
        Response::ok(['deleted_id' => $id, 'soft_deleted' => true]);
    }

    public static function listFormSubmissions(): never
    {
        $pdo = Database::pdo();
        $templateId = isset($_GET['template_id']) && $_GET['template_id'] !== '' ? (int) $_GET['template_id'] : 0;

        $sql = "SELECT s.*, t.title_th AS template_title, c.name_th AS community_name, u.full_name AS submitter_name
            FROM as27_dynamic_form_submissions s
            LEFT JOIN as27_dynamic_form_templates t ON s.template_id = t.id
            LEFT JOIN as27_communities c ON s.community_id = c.id
            LEFT JOIN as27_users u ON s.submitted_by = u.id";
        if ($templateId > 0) {
            $stmt = $pdo->prepare($sql . ' WHERE s.template_id = :tid ORDER BY s.submitted_at DESC, s.id DESC');
            $stmt->execute([':tid' => $templateId]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = $pdo->query($sql . ' ORDER BY s.submitted_at DESC, s.id DESC LIMIT 200')->fetchAll();
        }

        foreach ($rows as &$r) {
            $payload = json_decode((string) ($r['payload_json'] ?? '{}'), true) ?: [];
            $r['respondent_name'] = (string) ($payload['respondent_name'] ?? $r['submitter_name'] ?? '');
            $r['answers'] = $payload['answers'] ?? $payload;
            $r['photo_paths'] = json_decode((string) ($r['photo_paths_json'] ?? '[]'), true) ?: [];
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createFormSubmission(): never
    {
        $actor = Auth::currentUser();
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $templateId = (int) ($in['template_id'] ?? 0);
        if ($templateId <= 0) {
            Response::error('กรุณาระบุ template_id ของแบบฟอร์ม', 422);
        }

        $clientUuid = trim((string) ($in['client_uuid'] ?? ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? '')));
        if ($clientUuid !== '') {
            $dup = $pdo->prepare('SELECT * FROM as27_dynamic_form_submissions WHERE client_uuid = :cu LIMIT 1');
            $dup->execute([':cu' => $clientUuid]);
            $existing = $dup->fetch();
            if ($existing) {
                Response::ok($existing, ['idempotent_replay' => true]);
            }
        }

        $answers = $in['answers_json'] ?? $in['answers'] ?? [];
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?: [];
        }
        $respondentName = trim((string) ($in['respondent_name'] ?? ($actor['full_name'] ?? 'ผู้ตอบแบบสอบถามภาคสนาม')));

        $photoPaths = [];
        $rawPhoto = $in['photo_base64'] ?? null;
        if (!empty($rawPhoto) && is_string($rawPhoto)) {
            $saved = self::saveBase64Image($rawPhoto, 'forms');
            if ($saved !== null) {
                $photoPaths[] = $saved;
            }
        }

        $submittedBy = $actor ? (int) $actor['id'] : 8; // fallback to demo farmer01 if public submission
        $payload = [
            'respondent_name' => $respondentName,
            'answers' => $answers,
        ];

        $ins = $pdo->prepare('INSERT INTO as27_dynamic_form_submissions (template_id, field_event_id, community_id, submitted_by, payload_json, gps_lat, gps_lng, photo_paths_json, client_uuid, submitted_at) VALUES (:tid, :feid, :cid, :sb, :pj, :lat, :lng, :pp, :cu, :sat)');
        $ins->execute([
            ':tid' => $templateId,
            ':feid' => !empty($in['field_event_id']) ? (int) $in['field_event_id'] : null,
            ':cid' => !empty($in['community_id']) ? (int) $in['community_id'] : 1,
            ':sb' => $submittedBy,
            ':pj' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ':lat' => isset($in['gps_lat']) && $in['gps_lat'] !== '' ? (float) $in['gps_lat'] : null,
            ':lng' => isset($in['gps_lng']) && $in['gps_lng'] !== '' ? (float) $in['gps_lng'] : null,
            ':pp' => json_encode($photoPaths, JSON_UNESCAPED_UNICODE),
            ':cu' => $clientUuid !== '' ? $clientUuid : null,
            ':sat' => Database::now(),
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog($actor ? (int) $actor['id'] : null, 'submit_form', 'as27_dynamic_form_submissions', (string) $newId, ['template_id' => $templateId]);
        $row = $pdo->query("SELECT * FROM as27_dynamic_form_submissions WHERE id = {$newId}")->fetch();
        $row['respondent_name'] = $respondentName;
        $row['answers'] = $answers;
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
