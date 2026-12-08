<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;
use PDO;

final class AdminCmsController
{
    private const RESOURCE_MAP = [
        'settings' => [
            'table' => 'as27_project_settings',
            'soft_delete' => false,
            'fields' => ['setting_key', 'setting_group', 'value_text', 'value_json', 'description_th'],
            'order' => 'id ASC',
        ],
        'communities' => [
            'table' => 'as27_communities',
            'soft_delete' => true,
            'fields' => ['code', 'name_th', 'moo', 'subdistrict', 'district', 'province', 'mou_partner_name', 'mou_signed_date', 'target_farmers', 'center_lat', 'center_lng', 'is_active'],
            'order' => 'id ASC',
        ],
        'target-groups' => [
            'table' => 'as27_target_groups',
            'soft_delete' => true,
            'fields' => ['group_code', 'name_th', 'group_type', 'community_id', 'enterprise_id', 'course_code', 'target_count', 'dedup_parent_group_id', 'is_active'],
            'order' => 'id ASC',
        ],
        'team' => [
            'table' => 'as27_team_profiles',
            'soft_delete' => true,
            'fields' => ['slug', 'user_id', 'name_th', 'name_en', 'project_role', 'leqs_sphere', 'department', 'faculty', 'accent_color', 'photo_path', 'bio', 'research_areas_json', 'display_order', 'is_active'],
            'order' => 'display_order ASC, id ASC',
        ],
        'activities' => [
            'table' => 'as27_activities',
            'soft_delete' => true,
            'fields' => ['activity_code', 'activity_no', 'title_th', 'description_th', 'community_id', 'start_datetime', 'end_datetime', 'venue', 'capacity', 'waitlist_enabled', 'qr_checkin_token', 'is_public', 'status', 'is_active'],
            'order' => 'start_datetime ASC, id ASC',
        ],
        'announcements' => [
            'table' => 'as27_pr_announcements',
            'soft_delete' => true,
            'fields' => ['slug', 'activity_id', 'title_th', 'summary_th', 'body_html', 'category', 'cover_image_path', 'qr_share_token', 'publish_status', 'published_at', 'is_pinned', 'is_active'],
            'order' => 'is_pinned DESC, id DESC',
        ],
        'budget' => [
            'table' => 'as27_budget_tracking',
            'soft_delete' => true,
            'fields' => ['line_code', 'activity_no', 'quarter', 'item_name', 'unit_qty', 'unit_price', 'unit_label', 'planned_amount', 'disbursed_amount', 'disburse_date', 'voucher_ref', 'status', 'is_active'],
            'order' => 'activity_no ASC, quarter ASC, id ASC',
        ],
        'registrations' => [
            'table' => 'as27_activity_registrations',
            'soft_delete' => true,
            'fields' => ['activity_id', 'user_id', 'applicant_name', 'phone', 'community_id', 'target_group_id', 'is_enterprise_member', 'status', 'notes', 'checked_in_at', 'is_active'],
            'order' => 'id DESC',
        ],
        'users' => [
            'table' => 'as27_users',
            'soft_delete' => true,
            'fields' => ['username', 'full_name', 'role', 'phone', 'email', 'community_id', 'enterprise_id', 'target_group_id', 'is_enterprise_member', 'student_id', 'student_major', 'is_active'],
            'order' => 'id ASC',
        ],
    ];

    public static function handle(string $resource, string $method, ?string $id = null): never
    {
        if (!isset(self::RESOURCE_MAP[$resource])) {
            Response::error("ไม่พบทรัพยากร Admin CMS: {$resource}", 404);
        }

        $cfg = self::RESOURCE_MAP[$resource];
        $table = $cfg['table'];
        $pdo = Database::pdo();

        // RBAC: reads allowed for pi_admin/researcher/executive_mou; writes require pi_admin (or researcher for announcements/registrations)
        if ($method === 'GET') {
            Auth::requireRole(['pi_admin', 'researcher', 'executive_mou']);
            $where = $cfg['soft_delete'] && empty($_GET['include_deleted']) ? 'WHERE is_active = 1 AND deleted_at IS NULL' : '';
            $cols = $resource === 'users'
                ? 'id, username, full_name, role, phone, email, community_id, enterprise_id, target_group_id, is_enterprise_member, student_id, student_major, is_active, last_login_at, created_at'
                : '*';
            $rows = $pdo->query("SELECT {$cols} FROM {$table} {$where} ORDER BY {$cfg['order']}")->fetchAll();
            Response::ok($rows, ['count' => count($rows), 'resource' => $resource]);
        }

        $writeRoles = in_array($resource, ['announcements', 'registrations'], true) ? ['pi_admin', 'researcher'] : ['pi_admin'];
        $actor = Auth::requireRole($writeRoles);

        if ($method === 'POST') {
            $in = Response::jsonInput();
            $data = self::filterFields($in, $cfg['fields']);

            // Resource-specific defaults & password/PIN hashing
            if ($resource === 'activities' && empty($data['qr_checkin_token'])) {
                $data['qr_checkin_token'] = bin2hex(random_bytes(16));
            }
            if ($resource === 'announcements' && empty($data['qr_share_token'])) {
                $data['qr_share_token'] = bin2hex(random_bytes(16));
            }
            if ($resource === 'announcements' && empty($data['published_at'])) {
                $data['published_at'] = Database::now();
            }
            if ($resource === 'budget' && !isset($data['planned_amount']) && isset($data['unit_qty'], $data['unit_price'])) {
                $data['planned_amount'] = (float) $data['unit_qty'] * (float) $data['unit_price'];
            }
            if ($resource === 'users' && !empty($in['pin'])) {
                $data['pin_hash'] = password_hash((string) $in['pin'], PASSWORD_BCRYPT);
            }
            if ($resource === 'team' && isset($in['research_areas']) && is_array($in['research_areas'])) {
                $data['research_areas_json'] = json_encode($in['research_areas'], JSON_UNESCAPED_UNICODE);
            }

            if ($data === []) {
                Response::error('ไม่พบข้อมูลที่ถูกต้องสำหรับบันทึก', 422);
            }

            $cols = array_keys($data);
            $placeholders = array_map(static fn (string $c): string => ':' . $c, $cols);
            $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', $cols), implode(', ', $placeholders));
            $stmt = $pdo->prepare($sql);
            foreach ($data as $k => $v) {
                $stmt->bindValue(':' . $k, $v);
            }
            $stmt->execute();

            $newId = (int) $pdo->lastInsertId();
            Auth::auditLog((int) $actor['id'], 'cms_create', $table, (string) $newId, ['resource' => $resource]);
            $row = $pdo->query("SELECT * FROM {$table} WHERE id = {$newId}")->fetch();
            unset($row['pin_hash'], $row['password_hash']);
            Response::ok($row, [], 201);
        }

        if ($method === 'PUT' || $method === 'PATCH') {
            $in = Response::jsonInput();
            $targetId = $id !== null && $id !== '' ? (int) $id : (int) ($in['id'] ?? 0);
            if ($targetId <= 0 && $resource === 'settings' && !empty($in['setting_key'])) {
                $stmt = $pdo->prepare('UPDATE as27_project_settings SET value_text = :vt, updated_by = :ub, updated_at = :now WHERE setting_key = :sk');
                $stmt->execute([
                    ':vt' => (string) ($in['value_text'] ?? ''),
                    ':ub' => (int) $actor['id'],
                    ':now' => Database::now(),
                    ':sk' => (string) $in['setting_key'],
                ]);
                Auth::auditLog((int) $actor['id'], 'cms_update', $table, (string) $in['setting_key']);
                Response::ok(['setting_key' => $in['setting_key'], 'value_text' => $in['value_text'] ?? '']);
            }
            if ($targetId <= 0) {
                Response::error('กรุณาระบุ id รายการที่ต้องการแก้ไข', 422);
            }

            $data = self::filterFields($in, $cfg['fields']);
            if ($resource === 'users' && !empty($in['pin'])) {
                $data['pin_hash'] = password_hash((string) $in['pin'], PASSWORD_BCRYPT);
            }
            if ($resource === 'team' && isset($in['research_areas']) && is_array($in['research_areas'])) {
                $data['research_areas_json'] = json_encode($in['research_areas'], JSON_UNESCAPED_UNICODE);
            }
            if ($data === []) {
                Response::error('ไม่มีฟิลด์ที่ต้องการอัปเดต', 422);
            }

            $sets = [];
            foreach (array_keys($data) as $col) {
                $sets[] = "{$col} = :{$col}";
            }
            $sql = sprintf('UPDATE %s SET %s WHERE id = :_id', $table, implode(', ', $sets));
            $stmt = $pdo->prepare($sql);
            foreach ($data as $k => $v) {
                $stmt->bindValue(':' . $k, $v);
            }
            $stmt->bindValue(':_id', $targetId, PDO::PARAM_INT);
            $stmt->execute();

            Auth::auditLog((int) $actor['id'], 'cms_update', $table, (string) $targetId, ['resource' => $resource]);
            $row = $pdo->query("SELECT * FROM {$table} WHERE id = {$targetId}")->fetch();
            unset($row['pin_hash'], $row['password_hash']);
            Response::ok($row);
        }

        if ($method === 'DELETE') {
            $in = Response::jsonInput();
            $targetId = $id !== null && $id !== '' ? (int) $id : (int) ($in['id'] ?? $_GET['id'] ?? 0);
            if ($targetId <= 0) {
                Response::error('กรุณาระบุ id รายการที่ต้องการลบ', 422);
            }

            if ($cfg['soft_delete']) {
                $stmt = $pdo->prepare("UPDATE {$table} SET is_active = 0, deleted_at = :now WHERE id = :id");
                $stmt->execute([':now' => Database::now(), ':id' => $targetId]);
            } else {
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = :id");
                $stmt->execute([':id' => $targetId]);
            }

            Auth::auditLog((int) $actor['id'], 'cms_soft_delete', $table, (string) $targetId, ['resource' => $resource]);
            Response::ok(['deleted_id' => $targetId, 'soft_deleted' => $cfg['soft_delete']]);
        }

        Response::error('Method Not Allowed', 405);
    }

    public static function importLeqs(): never
    {
        $actor = Auth::requireRole(['pi_admin']);
        $pdo = Database::pdo();

        $canonical = self::canonicalLeqsMembers();
        $jsonPath = (string) Config::get('leqs_json_path');
        $source = 'canonical_embedded';

        if (is_file($jsonPath) && is_readable($jsonPath)) {
            $raw = @file_get_contents($jsonPath);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded) && count($decoded) > 0) {
                $source = 'loqs_xai2027_json';
                $list = isset($decoded['team']) && is_array($decoded['team']) ? $decoded['team'] : $decoded;
                foreach ($list as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $slug = strtolower(trim((string) ($item['id'] ?? $item['slug'] ?? '')));
                    if ($slug !== '' && isset($canonical[$slug])) {
                        if (!empty($item['bio'])) {
                            $canonical[$slug]['bio'] = (string) $item['bio'];
                        }
                        if (!empty($item['name_en'])) {
                            $canonical[$slug]['name_en'] = (string) $item['name_en'];
                        }
                    }
                }
            }
        }

        $synced = 0;
        foreach ($canonical as $m) {
            $check = $pdo->prepare('SELECT id FROM as27_team_profiles WHERE slug = :slug');
            $check->execute([':slug' => $m['slug']]);
            $existingId = $check->fetchColumn();

            if ($existingId) {
                $upd = $pdo->prepare('UPDATE as27_team_profiles SET name_th = :nth, name_en = :nen, project_role = :pr, leqs_sphere = :sp, department = :dept, accent_color = :ac, photo_path = :pp, bio = :bio, research_areas_json = :ra, display_order = :ord, is_active = 1, deleted_at = NULL, updated_at = :now WHERE slug = :slug');
                $upd->execute([
                    ':nth' => $m['name_th'],
                    ':nen' => $m['name_en'],
                    ':pr' => $m['project_role'],
                    ':sp' => $m['leqs_sphere'],
                    ':dept' => $m['department'],
                    ':ac' => $m['accent_color'],
                    ':pp' => $m['photo_path'],
                    ':bio' => $m['bio'],
                    ':ra' => json_encode($m['research_areas'], JSON_UNESCAPED_UNICODE),
                    ':ord' => $m['display_order'],
                    ':now' => Database::now(),
                    ':slug' => $m['slug'],
                ]);
            } else {
                $ins = $pdo->prepare('INSERT INTO as27_team_profiles (slug, name_th, name_en, project_role, leqs_sphere, department, accent_color, photo_path, bio, research_areas_json, display_order, is_active) VALUES (:slug, :nth, :nen, :pr, :sp, :dept, :ac, :pp, :bio, :ra, :ord, 1)');
                $ins->execute([
                    ':slug' => $m['slug'],
                    ':nth' => $m['name_th'],
                    ':nen' => $m['name_en'],
                    ':pr' => $m['project_role'],
                    ':sp' => $m['leqs_sphere'],
                    ':dept' => $m['department'],
                    ':ac' => $m['accent_color'],
                    ':pp' => $m['photo_path'],
                    ':bio' => $m['bio'],
                    ':ra' => json_encode($m['research_areas'], JSON_UNESCAPED_UNICODE),
                    ':ord' => $m['display_order'],
                ]);
            }
            $synced++;
        }

        Auth::auditLog((int) $actor['id'], 'import_leqs_team', 'as27_team_profiles', null, ['source' => $source, 'count' => $synced]);
        $rows = $pdo->query('SELECT * FROM as27_team_profiles WHERE is_active = 1 AND deleted_at IS NULL ORDER BY display_order ASC')->fetchAll();
        Response::ok(['synced_count' => $synced, 'source' => $source, 'team' => $rows]);
    }

    private static function filterFields(array $in, array $allowed): array
    {
        $out = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $in)) {
                $val = $in[$field];
                if (is_array($val)) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                }
                $out[$field] = $val;
            }
        }
        return $out;
    }

    private static function canonicalLeqsMembers(): array
    {
        return [
            'jirapat' => [
                'slug' => 'jirapat',
                'name_th' => 'ผศ.ดร.จิรภัทร จันทมาลี',
                'name_en' => 'Asst. Prof. Dr. Jirapat Chantamalee',
                'project_role' => 'หัวหน้าโครงการ (PI) — ปุ๋ยชีวภาพ RBRU Bio-NPlus และแปลงทดลอง RCBD',
                'leqs_sphere' => 'PEDOSPHERE',
                'department' => 'สาขาวิชาจุลชีววิทยา',
                'accent_color' => '#f97316',
                'photo_path' => 'assets/images/team/speaker_jiraporn.png',
                'bio' => 'ผู้เชี่ยวชาญด้านปฐพีวิทยาและจุลชีววิทยาดิน พัฒนาและควบคุมคุณภาพหัวเชื้อแบคทีเรียตรึงไนโตรเจนอิสระ RBRU Bio-NPlus (PND2-3 + SND3-3) และดูแลแปลงทดลอง RCBD',
                'research_areas' => ['ปฐพีวิทยาและจุลชีววิทยาดิน', 'RBRU Bio-NPlus (PND2-3 + SND3-3)', 'แปลงสาธิต RCBD'],
                'display_order' => 1,
            ],
            'chewa' => [
                'slug' => 'chewa',
                'name_th' => 'ผศ.ดร.ชีวะ ทัศนา',
                'name_en' => 'Asst. Prof. Dr. Chewa Thassana',
                'project_role' => 'ผู้ร่วมรับผิดชอบ & สถาปนิกเกษตรแม่นยำ/AI — ระบบ AI แนะนำปุ๋ยและ Admin CMS',
                'leqs_sphere' => 'EDGE xAIoT',
                'department' => 'สาขาวิชาฟิสิกส์',
                'accent_color' => '#10b981',
                'photo_path' => 'assets/images/team/speaker_chewa.png',
                'bio' => 'สถาปนิกระบบ AI แนะนำการจัดการธาตุอาหารเฉพาะแปลง แพลตฟอร์ม Admin CMS ระบบวิเคราะห์สถิติ ANOVA/DMRT และประเมินผล GVH/SROI',
                'research_areas' => ['AI แนะนำธาตุอาหารเฉพาะแปลง', 'Admin CMS & Edge xAIoT', 'สถิติ ANOVA/DMRT & GVH/SROI'],
                'display_order' => 2,
            ],
            'nantaporn' => [
                'slug' => 'nantaporn',
                'name_th' => 'รศ.ดร.นันทพร มูลรังษี',
                'name_en' => 'Assoc. Prof. Dr. Nantaporn Moonrungsee',
                'project_role' => 'หัวหน้าทีมวิจัย LEQs × xAI & ผู้เชี่ยวชาญเคมีวิเคราะห์ดิน-ใบ',
                'leqs_sphere' => 'HYDROSPHERE',
                'department' => 'สาขาวิชาเคมีประยุกต์',
                'accent_color' => '#f59e0b',
                'photo_path' => 'assets/images/team/speaker_nantaporn.png',
                'bio' => 'หัวหน้าชุดโครงการวิจัย LEQs × xAI ผู้เชี่ยวชาญเคมีวิเคราะห์ ตรวจวิเคราะห์ธาตุอาหารดิน/ใบ (N, P, K, OM, pH) ชุดทดสอบเชิงสีสมาร์ตโฟน และโปรโตคอลสอบเทียบเซนเซอร์',
                'research_areas' => ['เคมีวิเคราะห์ดินและใบ', 'ชุดทดสอบเชิงสีสมาร์ตโฟน', 'สอบเทียบเซนเซอร์และ QC ห้องแล็บ'],
                'display_order' => 3,
            ],
            'namonrak' => [
                'slug' => 'namonrak',
                'name_th' => 'ผศ.ดร.ณมนรัก คำฉัตร',
                'name_en' => 'Asst. Prof. Dr. Namonrak Khamchat',
                'project_role' => 'ผู้ร่วมวิจัยและวิทยากรด้านชีวมณฑลและพฤกษศาสตร์ทุเรียน',
                'leqs_sphere' => 'BIOSPHERE',
                'department' => 'ภาควิชาชีววิทยา',
                'accent_color' => '#ec4899',
                'photo_path' => 'assets/images/team/speaker_namonruk.png',
                'bio' => 'ประเมินระยะพัฒนาการทุเรียน (S1_RECOVERY–S6_MATURITY) คะแนนการแตกใบอ่อน (leaf_flush_score) การตรวจอาการขาดธาตุอาหาร และนิเวศวิทยาแปลงสวน',
                'research_areas' => ['ระยะพัฒนาการทุเรียน S1–S6', 'การแตกใบอ่อนและอาการขาดธาตุอาหาร', 'นิเวศวิทยาแปลงสวน'],
                'display_order' => 4,
            ],
            'atthakorn' => [
                'slug' => 'atthakorn',
                'name_th' => 'ผศ.อรรถกร คำฉัตร',
                'name_en' => 'Asst. Prof. Atthakorn Khamchat',
                'project_role' => 'ผู้ร่วมวิจัยและวิทยากรด้านสิ่งแวดล้อม & Climate Change',
                'leqs_sphere' => 'CLIMATE & CARBON',
                'department' => 'สาขาวิชาวิทยาศาสตร์สิ่งแวดล้อม',
                'accent_color' => '#06b6d4',
                'photo_path' => 'assets/images/team/speaker_attaporn.png',
                'bio' => 'ประเมินผลกระทบสิ่งแวดล้อม (SDG 13/15) การลดก๊าซเรือนกระจก (N2O) จากการลดปุ๋ยเคมี และเชื่อมโยงแนวทาง LESS/T-VER',
                'research_areas' => ['ผลกระทบสิ่งแวดล้อม SDG 13/15', 'การลดก๊าซเรือนกระจก N2O', 'แนวทาง LESS/T-VER'],
                'display_order' => 5,
            ],
            'niphat' => [
                'slug' => 'niphat',
                'name_th' => 'รศ.ดร.นิภัทร เปี่ยมอรุณ',
                'name_en' => 'Assoc. Prof. Dr. Niphat Piam-arun',
                'project_role' => 'ผู้ร่วมวิจัยและวิทยากรด้านบรรยากาศ เคมีประยุกต์ & คาร์บอนฟุตพริ้นท์',
                'leqs_sphere' => 'ATMOSPHERE',
                'department' => 'สาขาวิชาเคมีประยุกต์',
                'accent_color' => '#a855f7',
                'photo_path' => 'assets/images/team/speaker_niphat.png',
                'bio' => 'ประเมินคาร์บอนฟุตพริ้นท์จากการลดปุ๋ยไนโตรเจนเคมีและวิเคราะห์สภาพอากาศจุลภาค/VPD ในแปลงสาธิตทุเรียน',
                'research_areas' => ['คาร์บอนฟุตพริ้นท์ปุ๋ยเคมี', 'สภาพอากาศจุลภาค/VPD', 'เคมีบรรยากาศประยุกต์'],
                'display_order' => 6,
            ],
        ];
    }
}
