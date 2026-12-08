<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;
use PDO;

final class PublicController
{
    public static function overview(): never
    {
        $pdo = Database::pdo();

        // 1. Project settings
        $settingsRows = $pdo->query('SELECT setting_key, setting_group, value_text, description_th FROM as27_project_settings ORDER BY id ASC')->fetchAll();
        $settingsMap = [];
        $kpis = [];
        foreach ($settingsRows as $r) {
            $settingsMap[$r['setting_key']] = $r['value_text'];
            if ($r['setting_group'] === 'kpi_targets') {
                $kpis[$r['setting_key']] = is_numeric($r['value_text']) ? (float) $r['value_text'] : $r['value_text'];
            }
        }

        // 2. Dynamic Budget Summary (from live active rows in budget_tracking)
        $budgetRows = $pdo->query('SELECT activity_no, quarter, planned_amount, disbursed_amount FROM as27_budget_tracking WHERE is_active = 1 AND deleted_at IS NULL')->fetchAll();
        $totalBudget = 0.0;
        $totalDisbursed = 0.0;
        $quarters = ['Q1' => 0.0, 'Q2' => 0.0, 'Q3' => 0.0, 'Q4' => 0.0];
        $byActivity = [];
        foreach ($budgetRows as $b) {
            $planned = (float) $b['planned_amount'];
            $disb = (float) $b['disbursed_amount'];
            $totalBudget += $planned;
            $totalDisbursed += $disb;
            $q = (string) $b['quarter'];
            if (isset($quarters[$q])) {
                $quarters[$q] += $planned;
            }
            $act = 'ACT' . (int) $b['activity_no'];
            $byActivity[$act] = ($byActivity[$act] ?? 0.0) + $planned;
        }
        ksort($byActivity);

        // 3. Active communities, target groups, announcements, activities
        $communities = $pdo->query('SELECT id, code, name_th, moo, subdistrict, district, province, mou_partner_name, target_farmers, center_lat, center_lng FROM as27_communities WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id ASC')->fetchAll();
        $targetGroups = $pdo->query('SELECT id, group_code, name_th, group_type, community_id, enterprise_id, course_code, target_count, dedup_parent_group_id FROM as27_target_groups WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id ASC')->fetchAll();
        $announcements = $pdo->query("SELECT id, slug, activity_id, title_th, summary_th, body_html, category, cover_image_path, qr_share_token, published_at, is_pinned FROM as27_pr_announcements WHERE is_active = 1 AND deleted_at IS NULL AND publish_status = 'published' ORDER BY is_pinned DESC, published_at DESC, id DESC")->fetchAll();
        $activities = $pdo->query("SELECT a.id, a.activity_code, a.activity_no, a.title_th, a.description_th, a.community_id, a.start_datetime, a.end_datetime, a.venue, a.capacity, a.waitlist_enabled, a.status,
            (SELECT COUNT(*) FROM as27_activity_registrations r WHERE r.activity_id = a.id AND r.is_active = 1 AND r.deleted_at IS NULL AND r.status IN ('approved','pending')) AS registered_count
            FROM as27_activities a WHERE a.is_active = 1 AND a.deleted_at IS NULL AND a.is_public = 1 ORDER BY a.start_datetime ASC, a.id ASC")->fetchAll();

        Response::ok([
            'project_settings' => $settingsMap,
            'kpis' => $kpis,
            'budget_summary' => [
                'total' => round($totalBudget, 2),
                'disbursed' => round($totalDisbursed, 2),
                'quarters' => $quarters,
                'by_activity' => $byActivity,
            ],
            'communities' => $communities,
            'target_groups' => $targetGroups,
            'announcements' => $announcements,
            'activities' => $activities,
        ]);
    }

    public static function team(): never
    {
        $pdo = Database::pdo();
        $rows = $pdo->query('SELECT id, slug, user_id, name_th, name_en, project_role, leqs_sphere, department, faculty, accent_color, photo_path, bio, research_areas_json, display_order FROM as27_team_profiles WHERE is_active = 1 AND deleted_at IS NULL ORDER BY display_order ASC, id ASC')->fetchAll();

        foreach ($rows as &$row) {
            $decoded = json_decode((string) ($row['research_areas_json'] ?? '[]'), true);
            $row['research_areas'] = is_array($decoded) ? $decoded : [];
        }
        unset($row);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function register(): never
    {
        $in = Response::jsonInput();
        $activityId = (int) ($in['activity_id'] ?? 0);
        $fullName = trim((string) ($in['full_name'] ?? $in['applicant_name'] ?? ''));
        $phone = preg_replace('/[^0-9]/', '', (string) ($in['phone'] ?? '')) ?? '';
        $communityId = isset($in['community_id']) && $in['community_id'] !== '' ? (int) $in['community_id'] : null;
        $targetGroupId = isset($in['target_group_id']) && $in['target_group_id'] !== '' ? (int) $in['target_group_id'] : null;
        $isEnterprise = !empty($in['is_enterprise_member']) ? 1 : 0;
        $notes = trim((string) ($in['notes'] ?? ''));

        if ($activityId <= 0 || $fullName === '' || strlen($phone) < 9) {
            Response::error('กรุณากรอกกิจกรรม ชื่อ-สกุล และเบอร์โทรศัพท์ให้ครบถ้วน', 422);
        }

        $pdo = Database::pdo();
        $actStmt = $pdo->prepare('SELECT id, title_th, capacity, waitlist_enabled FROM as27_activities WHERE id = :id AND is_active = 1 AND deleted_at IS NULL');
        $actStmt->execute([':id' => $activityId]);
        $activity = $actStmt->fetch();
        if (!$activity) {
            Response::error('ไม่พบกิจกรรมที่ต้องการสมัคร', 404);
        }

        $dedupKey = $phone;
        $dedupWarning = null;

        // Check duplicate in same activity
        $dupStmt = $pdo->prepare('SELECT id, status, qr_ticket_token FROM as27_activity_registrations WHERE activity_id = :aid AND dedup_key = :dk AND is_active = 1 AND deleted_at IS NULL');
        $dupStmt->execute([':aid' => $activityId, ':dk' => $dedupKey]);
        $existing = $dupStmt->fetch();
        if ($existing) {
            Response::ok([
                'registration_id' => (int) $existing['id'],
                'status' => $existing['status'],
                'qr_ticket_token' => $existing['qr_ticket_token'],
                'dedup_warning' => 'เบอร์โทรศัพท์นี้ได้ลงทะเบียนในกิจกรรมนี้แล้ว ระบบแสดง QR e-Ticket เดิมเพื่อป้องกันการนับซ้ำ',
            ]);
        }

        // Check cross-group enterprise deduplication warning
        if ($isEnterprise === 1) {
            $dedupWarning = 'บันทึกสิทธิ์สมาชิกกลุ่มวิสาหกิจชุมชนฯ โดยระบบผูกสิทธิ์ตัดซ้ำอัตโนมัติในยอดเกษตรกรเป้าหมาย 60 ราย';
        }

        // Check capacity vs waitlist
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM as27_activity_registrations WHERE activity_id = :aid AND is_active = 1 AND deleted_at IS NULL AND status IN ('approved','pending')");
        $cntStmt->execute([':aid' => $activityId]);
        $currentCount = (int) $cntStmt->fetchColumn();
        $status = ($currentCount >= (int) $activity['capacity']) ? 'waitlisted' : 'approved';

        $qrToken = bin2hex(random_bytes(16));
        $ins = $pdo->prepare('INSERT INTO as27_activity_registrations (activity_id, applicant_name, phone, community_id, target_group_id, is_enterprise_member, dedup_key, status, qr_ticket_token, notes, pdpa_consent_accepted, created_at) VALUES (:aid, :name, :phone, :cid, :tgid, :ent, :dk, :st, :qr, :notes, 1, :now)');
        $ins->execute([
            ':aid' => $activityId,
            ':name' => $fullName,
            ':phone' => $phone,
            ':cid' => $communityId,
            ':tgid' => $targetGroupId,
            ':ent' => $isEnterprise,
            ':dk' => $dedupKey,
            ':st' => $status,
            ':qr' => $qrToken,
            ':notes' => $notes,
            ':now' => Database::now(),
        ]);

        Response::ok([
            'registration_id' => (int) $pdo->lastInsertId(),
            'status' => $status,
            'qr_ticket_token' => $qrToken,
            'dedup_warning' => $dedupWarning,
        ], [], 201);
    }
}
