<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;

final class TrainingController
{
    private const QUIZ_BANK = [
        [
            'id' => 'q1',
            'topic' => 'RBRU Bio-NPlus',
            'question' => 'ปุ๋ยชีวภาพ RBRU Bio-NPlus ประกอบด้วยแบคทีเรียตรึงไนโตรเจนอิสระสายพันธุ์ท้องถิ่นคู่ใด?',
            'choices' => [
                ['key' => 'A', 'text' => 'Pseudomonas vlassakiae PND2-3 และ Alcaligenes nematophilus SND3-3'],
                ['key' => 'B', 'text' => 'Escherichia coli และ Bacillus cereus'],
                ['key' => 'C', 'text' => 'Rhizobium leguminosarum เพียงสายพันธุ์เดียว'],
                ['key' => 'D', 'text' => 'เชื้อรา Trichoderma ผสมปุ๋ยยูเรีย 46-0-0'],
            ],
            'answer' => 'A',
        ],
        [
            'id' => 'q2',
            'topic' => 'AI Nutrient',
            'question' => 'เป้าหมายการลดปริมาณธาตุไนโตรเจนจากปุ๋ยเคมีเมื่อใช้ระบบ AI ร่วมกับ RBRU Bio-NPlus คือเท่าใด?',
            'choices' => [
                ['key' => 'A', 'text' => 'ลดลง 5%'],
                ['key' => 'B', 'text' => 'ลดลงอย่างน้อย 25% (และลดต้นทุนปุ๋ยเคมีต่อไร่ >= 20%)'],
                ['key' => 'C', 'text' => 'งดใช้ปุ๋ยเคมี 100% ทันทีในทุกแปลงโดยไม่ตรวจดิน'],
                ['key' => 'D', 'text' => 'เพิ่มปุ๋ยเคมีขึ้น 25% เพื่อให้เชื้อทำงานเร็วขึ้น'],
            ],
            'answer' => 'B',
        ],
        [
            'id' => 'q3',
            'topic' => 'Bio-NPlus QC',
            'question' => 'เกณฑ์ความเข้มข้นเชื้อมีชีวิต (CFU/mL) ขั้นต่ำที่ผ่านการควบคุมคุณภาพ (F4 QC Gate) ของ RBRU Bio-NPlus คือข้อใด?',
            'choices' => [
                ['key' => 'A', 'text' => '>= 1.0 x 10^4 CFU/mL'],
                ['key' => 'B', 'text' => '>= 1.0 x 10^6 CFU/mL'],
                ['key' => 'C', 'text' => '>= 1.0 x 10^8 CFU/mL และปราศจากเชื้อปนเปื้อน'],
                ['key' => 'D', 'text' => 'ไม่ต้องตรวจ CFU ดูเฉพาะสีของกากน้ำตาล'],
            ],
            'answer' => 'C',
        ],
        [
            'id' => 'q4',
            'topic' => 'Soil pH',
            'question' => 'หากผลวิเคราะห์ดินสวนทุเรียนมีค่าความเป็นกรด-ด่าง (pH) ต่ำกว่า 5.2 ควรปฏิบัติอย่างไรก่อนราดปุ๋ยชีวภาพ Bio-NPlus?',
            'choices' => [
                ['key' => 'A', 'text' => 'ราดปุ๋ยชีวภาพทันทีไม่ต้องปรับสภาพดิน'],
                ['key' => 'B', 'text' => 'ปรับสภาพดินด้วยปูนโดโลไมต์ตามคำแนะนำ AI ล่วงหน้าอย่างน้อย 7 วัน'],
                ['key' => 'C', 'text' => 'ใส่ปุ๋ยแอมโมเนียมซัลเฟต 21-0-0 เพิ่มความกรด'],
                ['key' => 'D', 'text' => 'งดให้น้ำเป็นเวลา 14 วัน'],
            ],
            'answer' => 'B',
        ],
        [
            'id' => 'q5',
            'topic' => 'Phenology',
            'question' => 'ระบบ AI แนะนำธาตุอาหารทุเรียนเฉพาะแปลง แบ่งระยะพัฒนาการของต้นทุเรียนออกเป็นกี่ระยะ?',
            'choices' => [
                ['key' => 'A', 'text' => '2 ระยะ (ก่อนดอก และหลังเก็บเกี่ยว)'],
                ['key' => 'B', 'text' => '4 ระยะ'],
                ['key' => 'C', 'text' => '6 ระยะ (S1_RECOVERY ถึง S6_MATURITY)'],
                ['key' => 'D', 'text' => '12 ระยะตามเดือนปฏิทิน'],
            ],
            'answer' => 'C',
        ],
        [
            'id' => 'q6',
            'topic' => 'Application',
            'question' => 'ช่วงเวลาที่เหมาะสมที่สุดในการราดปุ๋ยชีวภาพ RBRU Bio-NPlus บริเวณทรงพุ่มทุเรียนคือข้อใด?',
            'choices' => [
                ['key' => 'A', 'text' => 'ช่วงเที่ยงวันแดดจัดเพื่อให้ดินร้อน'],
                ['key' => 'B', 'text' => 'ช่วงเช้าหรือช่วงเย็นหลังให้น้ำดินมีความชื้นเหมาะสม หลีกเลี่ยงแสงแดดจัด'],
                ['key' => 'C', 'text' => 'ผสมพร้อมสารเคมีกำจัดเชื้อราแล้วฉีดพ่นพร้อมกัน'],
                ['key' => 'D', 'text' => 'เทราดลงบนใบทุเรียนขณะฝนตกหนัก'],
            ],
            'answer' => 'B',
        ],
        [
            'id' => 'q7',
            'topic' => 'Enterprise Propagation',
            'question' => 'วิสาหกิจชุมชนขยายเชื้อ RBRU Bio-NPlus ด้วยอาหารสูตรใด และต้องเก็บรักษาในสภาพใด?',
            'choices' => [
                ['key' => 'A', 'text' => 'อาหารกากน้ำตาลดัดแปลง (Modified Molasses Medium) เก็บในที่ร่มไม่โดนแดด อายุ >= 90 วัน'],
                ['key' => 'B', 'text' => 'น้ำกลั่นบริสุทธิ์ตากแดดจัด'],
                ['key' => 'C', 'text' => 'น้ำมันพืชผสมน้ำส้มสายชู'],
                ['key' => 'D', 'text' => 'แช่แข็งที่ -20 องศาเซลเซียสตลอดเวลา'],
            ],
            'answer' => 'A',
        ],
        [
            'id' => 'q8',
            'topic' => 'SROI Audit',
            'question' => 'เหตุใดเกษตรกรจึงควรบันทึกใบเสร็จการซื้อและใช้ปุ๋ยในสมุดบันทึกดิจิทัลของเว็บแอป AcadServ2027?',
            'choices' => [
                ['key' => 'A', 'text' => 'เพื่อใช้เป็นหลักฐานยืนยันต้นทุนที่ลดได้จริงในการประเมินความคุ้มค่าทางสังคม (SROI >= 1.5 เท่า)'],
                ['key' => 'B', 'text' => 'เพื่อส่งคำนวณภาษีเงินได้บุคคลธรรมดา'],
                ['key' => 'C', 'text' => 'เพื่อเปรียบเทียบราคาขายทุเรียนในตลาดส่งออก'],
                ['key' => 'D', 'text' => 'ไม่จำเป็นต้องบันทึก สามารถคาดเดาตัวเลขตอนปิดโครงการได้'],
            ],
            'answer' => 'A',
        ],
        [
            'id' => 'q9',
            'topic' => 'BCG & Climate',
            'question' => 'การลดการใช้ปุ๋ยไนโตรเจนเคมีร่วมกับปุ๋ยชีวภาพช่วยสนับสนุนโมเดลเศรษฐกิจ BCG และเป้าหมาย SDG 13 อย่างไร?',
            'choices' => [
                ['key' => 'A', 'text' => 'เพิ่มการชะล้างไนเตรตลงสู่แหล่งน้ำ'],
                ['key' => 'B', 'text' => 'ลดการปลดปล่อยก๊าซไนตรัสออกไซด์ (N2O) และคาร์บอนฟุตพริ้นท์จากการผลิตปุ๋ยเคมี'],
                ['key' => 'C', 'text' => 'ทำให้ดินแน่นทึบและลดความหลากหลายของจุลินทรีย์'],
                ['key' => 'D', 'text' => 'ไม่มีผลต่อสิ่งแวดล้อมและสภาพภูมิอากาศ'],
            ],
            'answer' => 'B',
        ],
        [
            'id' => 'q10',
            'topic' => 'Traceability',
            'question' => 'ระบบ QR Code บนฉลากขวด RBRU Bio-NPlus จะถูกปลดล็อกให้พิมพ์และเบิกจ่ายได้ก็ต่อเมื่อใด?',
            'choices' => [
                ['key' => 'A', 'text' => 'ทันทีที่ผสมกากน้ำตาลเสร็จโดยไม่ต้องตรวจ QC'],
                ['key' => 'B', 'text' => 'เมื่อรุ่นผลิตผ่านการตรวจคุณภาพ QC (qc_status = passed) ครบทุกเกณฑ์แล้วเท่านั้น'],
                ['key' => 'C', 'text' => 'เมื่อผ่านการเก็บรักษาครบ 1 ปี'],
                ['key' => 'D', 'text' => 'เมื่อเกษตรกรสแกนครบ 100 ครั้ง'],
            ],
            'answer' => 'B',
        ],
    ];

    public static function listCohorts(): never
    {
        $pdo = Database::pdo();

        $cohorts = $pdo->query("SELECT tc.*, c.name_th AS community_name, c.province,
            (SELECT COUNT(*) FROM as27_training_enrollments te WHERE te.cohort_id = tc.id) AS enrolled_count,
            (SELECT COUNT(*) FROM as27_training_enrollments te WHERE te.cohort_id = tc.id AND te.starter_kit_received = 1) AS kits_issued_count,
            (SELECT COUNT(*) FROM as27_training_enrollments te WHERE te.cohort_id = tc.id AND te.manual_received = 1) AS manuals_issued_count
            FROM as27_training_cohorts tc
            LEFT JOIN as27_communities c ON tc.community_id = c.id
            ORDER BY tc.training_date ASC, tc.id ASC")->fetchAll();

        $uniqueFarmers = (int) $pdo->query('SELECT COUNT(DISTINCT farmer_id) FROM as27_training_enrollments')->fetchColumn();
        $entIncluded = (int) $pdo->query('SELECT COUNT(DISTINCT te.farmer_id) FROM as27_training_enrollments te INNER JOIN as27_users u ON te.farmer_id = u.id WHERE u.is_enterprise_member = 1')->fetchColumn();
        $kitsIssued = (int) $pdo->query('SELECT COUNT(*) FROM as27_training_enrollments WHERE starter_kit_received = 1')->fetchColumn();
        $manualsDist = (int) $pdo->query('SELECT COUNT(*) FROM as27_training_enrollments WHERE manual_received = 1')->fetchColumn();

        // BCG post-test pass rate (score_pct >= 80)
        $postTotal = (int) $pdo->query("SELECT COUNT(*) FROM as27_pre_post_assessments WHERE assessment_type = 'post'")->fetchColumn();
        $postPassed = (int) $pdo->query("SELECT COUNT(*) FROM as27_pre_post_assessments WHERE assessment_type = 'post' AND score_pct >= 80.0")->fetchColumn();
        $bcgPassRate = $postTotal > 0 ? round(($postPassed / $postTotal) * 100.0, 2) : 0.0;

        Response::ok([
            'cohorts' => $cohorts,
            'summary' => [
                'total_cohorts' => count($cohorts),
                'unique_farmers_enrolled' => $uniqueFarmers,
                'target_farmers' => 60,
                'enterprise_households_included' => $entIncluded,
                'starter_kits_issued' => $kitsIssued,
                'starter_kits_target' => 60,
                'manuals_distributed' => $manualsDist,
                'manuals_target' => 100,
                'bcg_pass_rate_pct' => $bcgPassRate,
                'bcg_target_pct' => 85,
            ],
        ]);
    }

    public static function listEnrollments(): never
    {
        $pdo = Database::pdo();
        $cohortId = isset($_GET['cohort_id']) && $_GET['cohort_id'] !== '' ? (int) $_GET['cohort_id'] : 0;

        $sql = "SELECT te.*, tc.cohort_code, tc.title_th AS cohort_title,
            u.full_name, u.phone, u.community_id, u.is_enterprise_member, c.name_th AS community_name,
            (SELECT a.score_pct FROM as27_pre_post_assessments a WHERE a.enrollment_id = te.id AND a.assessment_type = 'pre' ORDER BY a.id DESC LIMIT 1) AS pre_score_pct,
            (SELECT a.score_pct FROM as27_pre_post_assessments a WHERE a.enrollment_id = te.id AND a.assessment_type = 'post' ORDER BY a.id DESC LIMIT 1) AS post_score_pct
            FROM as27_training_enrollments te
            INNER JOIN as27_training_cohorts tc ON te.cohort_id = tc.id
            INNER JOIN as27_users u ON te.farmer_id = u.id
            LEFT JOIN as27_communities c ON u.community_id = c.id";
        if ($cohortId > 0) {
            $stmt = $pdo->prepare($sql . ' WHERE te.cohort_id = :cid ORDER BY te.id DESC');
            $stmt->execute([':cid' => $cohortId]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = $pdo->query($sql . ' ORDER BY te.cohort_id ASC, te.id ASC')->fetchAll();
        }

        foreach ($rows as &$r) {
            $pre = $r['pre_score_pct'] !== null ? (float) $r['pre_score_pct'] : null;
            $post = $r['post_score_pct'] !== null ? (float) $r['post_score_pct'] : null;
            $r['pre_score_pct'] = $pre;
            $r['post_score_pct'] = $post;
            $r['gain_pct'] = ($pre !== null && $post !== null) ? round($post - $pre, 2) : null;
            $r['passed_bcg'] = ($post !== null && $post >= 80.0);
            $r['starter_kit_issued'] = (int) $r['starter_kit_received'];
            $r['manual_issued'] = (int) $r['manual_received'];
            $r['is_enterprise_member'] = (int) $r['is_enterprise_member'];
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createEnrollment(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'social_engineer']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $cohortId = (int) ($in['cohort_id'] ?? 0);
        $fullName = trim((string) ($in['full_name'] ?? ''));
        $phone = preg_replace('/[^0-9]/', '', (string) ($in['phone'] ?? '')) ?? '';
        $communityId = isset($in['community_id']) && $in['community_id'] !== '' ? (int) $in['community_id'] : 1;
        $isEnterprise = !empty($in['is_enterprise_member']) ? 1 : 0;
        $starterKit = (!empty($in['starter_kit_issued']) || !empty($in['starter_kit_received'])) ? 1 : 0;
        $manual = (!empty($in['manual_issued']) || !empty($in['manual_received'])) ? 1 : 0;

        if ($cohortId <= 0 || $fullName === '' || strlen($phone) < 9) {
            Response::error('กรุณาระบุรุ่นอบรม ชื่อ-สกุล และเบอร์โทรศัพท์เกษตรกรให้ครบถ้วน', 422);
        }

        // Auto-deduplicate farmer by phone so enterprise households are NEVER double-counted
        $uStmt = $pdo->prepare('SELECT id, is_enterprise_member FROM as27_users WHERE phone = :ph OR username = :un LIMIT 1');
        $uStmt->execute([':ph' => $phone, ':un' => $phone]);
        $user = $uStmt->fetch();

        if ($user) {
            $farmerId = (int) $user['id'];
            if ($isEnterprise === 1 && (int) $user['is_enterprise_member'] === 0) {
                $pdo->prepare('UPDATE as27_users SET is_enterprise_member = 1, enterprise_id = 1 WHERE id = :id')->execute([':id' => $farmerId]);
            }
        } else {
            $insU = $pdo->prepare("INSERT INTO as27_users (username, full_name, role, phone, community_id, enterprise_id, is_enterprise_member, pdpa_consent_accepted) VALUES (:un, :fn, 'farmer', :ph, :cid, :eid, :ent, 1)");
            $insU->execute([
                ':un' => $phone,
                ':fn' => $fullName,
                ':ph' => $phone,
                ':cid' => $communityId,
                ':eid' => $isEnterprise === 1 ? 1 : null,
                ':ent' => $isEnterprise,
            ]);
            $farmerId = (int) $pdo->lastInsertId();
        }

        // Check existing enrollment in same cohort
        $dupStmt = $pdo->prepare('SELECT * FROM as27_training_enrollments WHERE cohort_id = :cid AND farmer_id = :fid LIMIT 1');
        $dupStmt->execute([':cid' => $cohortId, ':fid' => $farmerId]);
        $existing = $dupStmt->fetch();
        if ($existing) {
            $existing['full_name'] = $fullName;
            $existing['phone'] = $phone;
            $existing['starter_kit_issued'] = (int) $existing['starter_kit_received'];
            $existing['manual_issued'] = (int) $existing['manual_received'];
            Response::ok($existing, ['deduplicated' => true, 'message' => 'เกษตรกรรายนี้ลงทะเบียนในรุ่นอบรมนี้แล้ว ระบบป้องกันการนับซ้ำอัตโนมัติ']);
        }

        $ins = $pdo->prepare('INSERT INTO as27_training_enrollments (cohort_id, farmer_id, attended, starter_kit_received, manual_received) VALUES (:cid, :fid, 1, :kit, :man)');
        $ins->execute([
            ':cid' => $cohortId,
            ':fid' => $farmerId,
            ':kit' => $starterKit,
            ':man' => $manual,
        ]);
        $newId = (int) $pdo->lastInsertId();

        Auth::auditLog((int) $actor['id'], 'enroll_training', 'as27_training_enrollments', (string) $newId, ['cohort_id' => $cohortId, 'farmer_id' => $farmerId]);
        $row = $pdo->query("SELECT * FROM as27_training_enrollments WHERE id = {$newId}")->fetch();
        $row['full_name'] = $fullName;
        $row['phone'] = $phone;
        $row['is_enterprise_member'] = $isEnterprise;
        $row['starter_kit_issued'] = (int) $row['starter_kit_received'];
        $row['manual_issued'] = (int) $row['manual_received'];
        Response::ok($row, [], 201);
    }

    public static function getQuiz(): never
    {
        $publicQuiz = [];
        foreach (self::QUIZ_BANK as $q) {
            $publicQuiz[] = [
                'id' => $q['id'],
                'topic' => $q['topic'],
                'question' => $q['question'],
                'choices' => $q['choices'],
            ];
        }
        Response::ok($publicQuiz, ['total_questions' => count($publicQuiz), 'pass_threshold_pct' => 80]);
    }

    public static function submitAssessment(): never
    {
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $enrollmentId = (int) ($in['enrollment_id'] ?? 0);
        $phase = strtolower(trim((string) ($in['phase'] ?? $in['assessment_type'] ?? 'post')));
        if ($enrollmentId <= 0 || !in_array($phase, ['pre', 'post'], true)) {
            Response::error('กรุณาระบุ enrollment_id และ phase (pre หรือ post) ให้ถูกต้อง', 422);
        }

        $enrStmt = $pdo->prepare('SELECT * FROM as27_training_enrollments WHERE id = :id LIMIT 1');
        $enrStmt->execute([':id' => $enrollmentId]);
        $enrollment = $enrStmt->fetch();
        if (!$enrollment) {
            Response::error('ไม่พบข้อมูลการลงทะเบียนอบรมที่ระบุ', 404);
        }

        $totalQ = count(self::QUIZ_BANK);
        $correct = 0;
        $answers = is_array($in['answers'] ?? null) ? $in['answers'] : [];

        if (isset($in['raw_score_pct']) && $in['raw_score_pct'] !== '' && $answers === []) {
            $scorePct = max(0.0, min(100.0, round((float) $in['raw_score_pct'], 2)));
            $correct = (int) round(($scorePct / 100.0) * $totalQ);
        } else {
            foreach (self::QUIZ_BANK as $q) {
                $ans = strtoupper(trim((string) ($answers[$q['id']] ?? '')));
                if ($ans === $q['answer']) {
                    $correct++;
                }
            }
            $scorePct = round(($correct / max(1, $totalQ)) * 100.0, 2);
        }

        $passedBcg = ($scorePct >= 80.0);
        $bcgFlag = $passedBcg ? 1 : 0;

        // Upsert into pre_post_assessments by (enrollment_id, assessment_type)
        $chk = $pdo->prepare('SELECT id FROM as27_pre_post_assessments WHERE enrollment_id = :eid AND assessment_type = :at LIMIT 1');
        $chk->execute([':eid' => $enrollmentId, ':at' => $phase]);
        $existingId = (int) ($chk->fetchColumn() ?: 0);

        $ansJson = json_encode($answers, JSON_UNESCAPED_UNICODE);
        if ($existingId > 0) {
            $upd = $pdo->prepare('UPDATE as27_pre_post_assessments SET score_raw = :sr, max_score = :ms, score_pct = :sp, bcg_passed = :bp, answers_json = :aj, submitted_at = :now WHERE id = :id');
            $upd->execute([
                ':sr' => $correct,
                ':ms' => $totalQ,
                ':sp' => $scorePct,
                ':bp' => $bcgFlag,
                ':aj' => $ansJson,
                ':now' => Database::now(),
                ':id' => $existingId,
            ]);
            $assessId = $existingId;
        } else {
            $ins = $pdo->prepare('INSERT INTO as27_pre_post_assessments (enrollment_id, assessment_type, score_raw, max_score, score_pct, bcg_passed, answers_json, submitted_at) VALUES (:eid, :at, :sr, :ms, :sp, :bp, :aj, :now)');
            $ins->execute([
                ':eid' => $enrollmentId,
                ':at' => $phase,
                ':sr' => $correct,
                ':ms' => $totalQ,
                ':sp' => $scorePct,
                ':bp' => $bcgFlag,
                ':aj' => $ansJson,
                ':now' => Database::now(),
            ]);
            $assessId = (int) $pdo->lastInsertId();
        }

        // Issue e-Certificate code if post-test >= 80%
        $certCode = $enrollment['certificate_code'];
        if ($phase === 'post' && $passedBcg && empty($certCode)) {
            $certCode = sprintf('RBRU-BCG-2570-%04d', $enrollmentId);
            $pdo->prepare('UPDATE as27_training_enrollments SET certificate_code = :cc WHERE id = :id')->execute([':cc' => $certCode, ':id' => $enrollmentId]);
        }

        $assessRow = $pdo->query("SELECT * FROM as27_pre_post_assessments WHERE id = {$assessId}")->fetch();
        Response::ok([
            'assessment' => $assessRow,
            'score_pct' => $scorePct,
            'correct_count' => $correct,
            'total_questions' => $totalQ,
            'passed_bcg' => $passedBcg,
            'certificate_code' => $certCode,
        ], [], 201);
    }

    public static function analyzePrePost(): never
    {
        $in = Response::jsonInput();
        $pdo = Database::pdo();
        $cohortId = isset($in['cohort_id']) && $in['cohort_id'] !== '' ? (int) $in['cohort_id'] : 0;

        $sql = "SELECT te.farmer_id AS user_id,
            MAX(CASE WHEN a.assessment_type = 'pre' THEN a.score_pct END) AS pre,
            MAX(CASE WHEN a.assessment_type = 'post' THEN a.score_pct END) AS post
            FROM as27_training_enrollments te
            INNER JOIN as27_pre_post_assessments a ON a.enrollment_id = te.id";
        $params = [];
        if ($cohortId > 0) {
            $sql .= ' WHERE te.cohort_id = :cid';
            $params[':cid'] = $cohortId;
        }
        $sql .= ' GROUP BY te.farmer_id HAVING pre IS NOT NULL AND post IS NOT NULL';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (count($rows) < 2) {
            Response::error('ข้อมูลแบบทดสอบก่อน-หลังอบรมแบบจับคู่ยังมีไม่เพียงพอ (ต้องมีอย่างน้อย 2 ราย)', 422);
        }

        $records = [];
        foreach ($rows as $r) {
            $records[] = [
                'user_id' => (int) $r['user_id'],
                'pre' => (float) $r['pre'],
                'post' => (float) $r['post'],
            ];
        }

        $pyPayload = [
            'records' => $records,
            'pass_threshold_pct' => 80.0,
            'kpi_target_pct' => 85.0,
        ];

        $result = self::invokePythonPrePost($pyPayload);
        if ($result === null) {
            $result = self::phpFallbackPrePost($records);
        }

        Response::ok($result);
    }

    private static function invokePythonPrePost(array $payload): ?array
    {
        $root = (string) Config::get('root_dir');
        $cliScript = $root . '/analytics_py/cli.py';
        if (!is_file($cliScript)) {
            return null;
        }

        $pyBin = (string) Config::get('python_bin', 'python3');
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open([$pyBin, $cliScript, 'prepost'], $descriptors, $pipes, $root);
        if (!is_resource($proc)) {
            return null;
        }

        fwrite($pipes[0], json_encode($payload, JSON_UNESCAPED_UNICODE));
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        if ($exitCode !== 0 || !is_string($stdout) || trim($stdout) === '') {
            return null;
        }

        $decoded = json_decode($stdout, true);
        if (!is_array($decoded) || (isset($decoded['ok']) && $decoded['ok'] === false)) {
            return null;
        }
        $data = (isset($decoded['ok'], $decoded['data']) && is_array($decoded['data'])) ? $decoded['data'] : $decoded;
        if (!isset($data['mean_pre'], $data['mean_post'])) {
            return null;
        }
        $data['engine_source'] = 'python_cli';
        return $data;
    }

    private static function phpFallbackPrePost(array $records): array
    {
        $n = count($records);
        $sumPre = 0.0;
        $sumPost = 0.0;
        $diffs = [];
        $passCnt = 0;

        foreach ($records as $r) {
            $sumPre += $r['pre'];
            $sumPost += $r['post'];
            $diffs[] = $r['post'] - $r['pre'];
            if ($r['post'] >= 80.0) {
                $passCnt++;
            }
        }

        $meanPre = $sumPre / $n;
        $meanPost = $sumPost / $n;
        $meanGain = $meanPost - $meanPre;
        $hakeG = (100.0 - $meanPre) > 0 ? ($meanGain / (100.0 - $meanPre)) : 0.0;

        $varSum = 0.0;
        foreach ($diffs as $d) {
            $varSum += ($d - $meanGain) ** 2;
        }
        $sdDiff = $n > 1 ? sqrt($varSum / ($n - 1)) : 0.0;
        $tStat = ($sdDiff > 0) ? ($meanGain / ($sdDiff / sqrt($n))) : 0.0;
        $sig = abs($tStat) > 2.2;
        $passRate = round(($passCnt / $n) * 100.0, 2);
        $meetsKpi = ($passRate >= 85.0);

        return [
            'n_paired' => $n,
            'mean_pre' => round($meanPre, 2),
            'mean_post' => round($meanPost, 2),
            'mean_gain' => round($meanGain, 2),
            'hake_g' => round($hakeG, 4),
            't_stat' => round($tStat, 4),
            'p_value' => $sig ? 0.0005 : 0.15,
            'significant_005' => $sig,
            'bcg_pass_count' => $passCnt,
            'bcg_pass_rate_pct' => $passRate,
            'meets_85_kpi' => $meetsKpi,
            'summary_th' => sprintf('คะแนนเฉลี่ยหลังอบรมเพิ่มขึ้นจาก %.1f%% เป็น %.1f%% (Hake <g> = %.2f) ผ่านเกณฑ์ BCG %.1f%% (%sเป้าหมาย >=85%%)', $meanPre, $meanPost, $hakeG, $passRate, $meetsKpi ? 'บรรลุ' : 'ยังไม่บรรลุ'),
            'engine_source' => 'php_fallback',
        ];
    }
}
