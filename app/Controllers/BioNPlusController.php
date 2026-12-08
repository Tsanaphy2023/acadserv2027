<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;

final class BioNPlusController
{
    public static function listBatches(): never
    {
        $pdo = Database::pdo();

        $batches = $pdo->query("SELECT b.*, ce.name_th AS enterprise_name, u.full_name AS producer_name,
            (SELECT COUNT(*) FROM as27_bionplus_qc_tests q WHERE q.batch_id = b.id) AS qc_count,
            (SELECT COALESCE(SUM(d.sets_issued), 0) FROM as27_bionplus_distributions d WHERE d.batch_id = b.id) AS sets_distributed
            FROM as27_bionplus_batches b
            LEFT JOIN as27_community_enterprises ce ON b.enterprise_id = ce.id
            LEFT JOIN as27_users u ON b.produced_by = u.id
            ORDER BY b.production_date DESC, b.id DESC")->fetchAll();

        $labSets = 0;
        $entPassed = 0;
        foreach ($batches as &$b) {
            $b['sets_count'] = (int) $b['sets_produced'];
            $b['produced_date'] = $b['production_date'];
            $b['qr_unlocked'] = ($b['qc_status'] === 'passed');
            $b['sets_remaining'] = max(0, (int) $b['sets_produced'] - (int) $b['sets_distributed']);
            $b['strain_label'] = $b['strain_formula'] === 'pnd23_only' ? 'PND2-3' : 'PND2-3+SND3-3';
            if (in_array($b['producer_type'], ['lab_rbru', 'lab'], true)) {
                $labSets += (int) $b['sets_produced'];
            }
            if ($b['producer_type'] === 'community_enterprise' && $b['qc_status'] === 'passed') {
                $entPassed++;
            }
        }
        unset($b);

        $qcCount = (int) $pdo->query('SELECT COUNT(*) FROM as27_bionplus_qc_tests')->fetchColumn();

        Response::ok([
            'summary' => [
                'lab_sets_produced' => $labSets,
                'lab_sets_target' => 300,
                'enterprise_batches_passed' => $entPassed,
                'enterprise_batches_target' => 3,
                'qc_tests_count' => $qcCount,
                'qc_tests_target' => 20,
            ],
            'batches' => $batches,
        ]);
    }

    public static function createBatch(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'enterprise_lead']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $batchCode = trim((string) ($in['batch_code'] ?? ''));
        if ($batchCode === '') {
            $batchCode = 'BNP-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        }

        $rawProducer = strtolower(trim((string) ($in['producer_type'] ?? 'lab')));
        $producerType = ($rawProducer === 'community_enterprise') ? 'community_enterprise' : 'lab_rbru';

        $rawStrain = trim((string) ($in['strain_formula'] ?? 'PND2-3+SND3-3'));
        $strainFormula = (stripos($rawStrain, 'SND3-3') === false && stripos($rawStrain, 'consortium') === false)
            ? 'pnd23_only'
            : 'consortium_pnd23_snd33';

        $setsCount = max(1, (int) ($in['sets_count'] ?? $in['sets_produced'] ?? 50));
        $volumeLiters = max(0.5, (float) ($in['volume_liters'] ?? ($setsCount * 1.0)));
        $prodDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['produced_date'] ?? $in['production_date'] ?? ''))
            ? (string) ($in['produced_date'] ?? $in['production_date'])
            : date('Y-m-d');
        $expDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['expiry_date'] ?? ''))
            ? (string) $in['expiry_date']
            : date('Y-m-d', strtotime($prodDate . ' +90 days'));

        $enterpriseId = null;
        if ($producerType === 'community_enterprise') {
            $enterpriseId = !empty($in['enterprise_id']) ? (int) $in['enterprise_id'] : 1;
        }

        $qrToken = bin2hex(random_bytes(16));
        $ins = $pdo->prepare('INSERT INTO as27_bionplus_batches (batch_code, qr_token, producer_type, enterprise_id, strain_formula, medium_type, sets_produced, volume_liters, production_date, expiry_date, qc_status, produced_by, notes) VALUES (:bc, :qr, :pt, :eid, :sf, :med, :sets, :vol, :pd, :ed, :qs, :pb, :notes)');
        $ins->execute([
            ':bc' => $batchCode,
            ':qr' => $qrToken,
            ':pt' => $producerType,
            ':eid' => $enterpriseId,
            ':sf' => $strainFormula,
            ':med' => trim((string) ($in['medium_type'] ?? 'Modified Molasses Medium')),
            ':sets' => $setsCount,
            ':vol' => $volumeLiters,
            ':pd' => $prodDate,
            ':ed' => $expDate,
            ':qs' => 'pending',
            ':pb' => (int) $actor['id'],
            ':notes' => trim((string) ($in['notes'] ?? '')),
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog((int) $actor['id'], 'create', 'as27_bionplus_batches', (string) $newId, ['batch_code' => $batchCode]);
        $row = $pdo->query("SELECT * FROM as27_bionplus_batches WHERE id = {$newId}")->fetch();
        $row['sets_count'] = (int) $row['sets_produced'];
        $row['produced_date'] = $row['production_date'];
        $row['qr_unlocked'] = false;

        Response::ok($row, [], 201);
    }

    public static function createQcTest(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $batchId = (int) ($in['batch_id'] ?? 0);
        if ($batchId <= 0) {
            Response::error('กรุณาระบุ batch_id ที่ต้องการตรวจสอบคุณภาพ QC', 422);
        }

        $bStmt = $pdo->prepare('SELECT * FROM as27_bionplus_batches WHERE id = :id');
        $bStmt->execute([':id' => $batchId]);
        $batch = $bStmt->fetch();
        if (!$batch) {
            Response::error('ไม่พบรุ่นผลิต RBRU Bio-NPlus ที่ระบุ', 404);
        }

        $qcInput = [
            'batch_code' => $batch['batch_code'],
            'cfu_per_ml' => (float) ($in['cfu_per_ml'] ?? $in['viable_cfu_per_ml'] ?? 0),
            'ammonium_mg_l' => (float) ($in['ammonium_mg_l'] ?? 0),
            'is_contamination_free' => array_key_exists('is_contamination_free', $in) ? (bool) $in['is_contamination_free'] : (bool) ($in['contamination_free'] ?? true),
            'ph_value' => (float) ($in['ph_value'] ?? 6.8),
            'shelf_life_days' => (int) ($in['shelf_life_days'] ?? 90),
            'biosafety_verified' => array_key_exists('biosafety_verified', $in) ? (bool) $in['biosafety_verified'] : true,
        ];

        $eval = self::invokePythonQc($qcInput);
        if ($eval === null) {
            $eval = self::phpFallbackQc($qcInput);
        }

        $qcStatus = (string) ($eval['qc_status'] ?? 'quarantined');
        if (!in_array($qcStatus, ['passed', 'quarantined', 'failed'], true)) {
            $qcStatus = 'quarantined';
        }
        $overallPass = ($qcStatus === 'passed') ? 1 : 0;
        $qrUnlocked = ($qcStatus === 'passed');

        $testCode = 'QC-' . $batch['batch_code'] . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $testedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['tested_date'] ?? $in['test_date'] ?? ''))
            ? (string) ($in['tested_date'] ?? $in['test_date'])
            : date('Y-m-d');

        $ins = $pdo->prepare('INSERT INTO as27_bionplus_qc_tests (batch_id, test_code, test_date, viable_cfu_per_ml, ammonium_mg_l, contamination_free, biosafety_verified, shelf_life_days, ph_value, overall_pass, tester_id) VALUES (:bid, :tc, :td, :cfu, :nh4, :cf, :bs, :sl, :ph, :op, :tid)');
        $ins->execute([
            ':bid' => $batchId,
            ':tc' => $testCode,
            ':td' => $testedDate,
            ':cfu' => $qcInput['cfu_per_ml'],
            ':nh4' => $qcInput['ammonium_mg_l'],
            ':cf' => $qcInput['is_contamination_free'] ? 1 : 0,
            ':bs' => $qcInput['biosafety_verified'] ? 1 : 0,
            ':sl' => $qcInput['shelf_life_days'],
            ':ph' => $qcInput['ph_value'],
            ':op' => $overallPass,
            ':tid' => (int) $actor['id'],
        ]);
        $qcId = (int) $pdo->lastInsertId();

        $upd = $pdo->prepare('UPDATE as27_bionplus_batches SET qc_status = :qs WHERE id = :id');
        $upd->execute([':qs' => $qcStatus, ':id' => $batchId]);

        Auth::auditLog((int) $actor['id'], 'qc_evaluate', 'as27_bionplus_qc_tests', (string) $qcId, ['batch_id' => $batchId, 'qc_status' => $qcStatus]);

        $qcRow = $pdo->query("SELECT * FROM as27_bionplus_qc_tests WHERE id = {$qcId}")->fetch();
        Response::ok([
            'qc_test' => $qcRow,
            'batch_qc_status' => $qcStatus,
            'qr_unlocked' => $qrUnlocked,
            'reasons' => $eval['reasons'] ?? [],
            'engine_source' => $eval['engine_source'] ?? 'php_fallback',
        ], [], 201);
    }

    public static function listDistributions(): never
    {
        $pdo = Database::pdo();
        $rows = $pdo->query("SELECT d.*, b.batch_code, b.qc_status, u.full_name AS recipient_name, u.community_id, c.name_th AS community_name, iu.full_name AS issuer_name
            FROM as27_bionplus_distributions d
            LEFT JOIN as27_bionplus_batches b ON d.batch_id = b.id
            LEFT JOIN as27_users u ON d.recipient_user_id = u.id
            LEFT JOIN as27_communities c ON u.community_id = c.id
            LEFT JOIN as27_users iu ON d.issued_by = iu.id
            ORDER BY d.issued_date DESC, d.id DESC LIMIT 100")->fetchAll();

        foreach ($rows as &$r) {
            $r['sets_distributed'] = (int) $r['sets_issued'];
            $r['distributed_date'] = $r['issued_date'];
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createDistribution(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'enterprise_lead']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $batchId = (int) ($in['batch_id'] ?? 0);
        $setsDistributed = max(1, (int) ($in['sets_distributed'] ?? $in['sets_issued'] ?? 0));
        $recipientName = trim((string) ($in['recipient_name'] ?? ''));
        $communityId = isset($in['community_id']) && $in['community_id'] !== '' ? (int) $in['community_id'] : 1;

        if ($batchId <= 0 || ($recipientName === '' && empty($in['recipient_user_id']))) {
            Response::error('กรุณาระบุรุ่นผลิต ผู้รับ และจำนวนชุดที่เบิกจ่าย', 422);
        }

        // Strict F4 QC Gate enforcement
        $bStmt = $pdo->prepare('SELECT * FROM as27_bionplus_batches WHERE id = :id');
        $bStmt->execute([':id' => $batchId]);
        $batch = $bStmt->fetch();
        if (!$batch) {
            Response::error('ไม่พบรุ่นผลิต RBRU Bio-NPlus ที่ระบุ', 404);
        }
        if ($batch['qc_status'] !== 'passed') {
            Response::error(
                "F4 QC Gate Blocked: ไม่สามารถเบิกจ่ายรุ่น {$batch['batch_code']} ได้ เนื่องจากยังไม่ผ่านการตรวจคุณภาพ QC (สถานะปัจจุบัน: {$batch['qc_status']})",
                422,
                ['batch_id' => $batchId, 'qc_status' => $batch['qc_status'], 'falsifier' => 'F4']
            );
        }

        // Resolve or create recipient user cleanly to preserve 3NF FK
        $recipientUserId = !empty($in['recipient_user_id']) ? (int) $in['recipient_user_id'] : 0;
        if ($recipientUserId <= 0 && $recipientName !== '') {
            $uStmt = $pdo->prepare('SELECT id FROM as27_users WHERE full_name = :fn LIMIT 1');
            $uStmt->execute([':fn' => $recipientName]);
            $recipientUserId = (int) ($uStmt->fetchColumn() ?: 0);

            if ($recipientUserId <= 0) {
                $uname = 'rcpt_' . substr(bin2hex(random_bytes(4)), 0, 8);
                $insU = $pdo->prepare("INSERT INTO as27_users (username, full_name, role, community_id, pdpa_consent_accepted) VALUES (:un, :fn, 'farmer', :cid, 1)");
                $insU->execute([':un' => $uname, ':fn' => $recipientName, ':cid' => $communityId]);
                $recipientUserId = (int) $pdo->lastInsertId();
            }
        }

        $purpose = (string) ($in['purpose'] ?? 'plot_application');
        if (!in_array($purpose, ['rcbd_trial', 'farmer_training_kit', 'community_propagation', 'plot_application'], true)) {
            $purpose = 'plot_application';
        }
        $distDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['distributed_date'] ?? $in['issued_date'] ?? ''))
            ? (string) ($in['distributed_date'] ?? $in['issued_date'])
            : date('Y-m-d');

        $ins = $pdo->prepare('INSERT INTO as27_bionplus_distributions (batch_id, recipient_user_id, purpose, sets_issued, issued_date, issued_by) VALUES (:bid, :ruid, :purp, :sets, :dt, :ib)');
        $ins->execute([
            ':bid' => $batchId,
            ':ruid' => $recipientUserId,
            ':purp' => $purpose,
            ':sets' => $setsDistributed,
            ':dt' => $distDate,
            ':ib' => (int) $actor['id'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        Auth::auditLog((int) $actor['id'], 'distribute', 'as27_bionplus_distributions', (string) $newId, [
            'batch_id' => $batchId,
            'sets_distributed' => $setsDistributed,
            'notes' => trim((string) ($in['notes'] ?? '')),
        ]);

        $row = $pdo->query("SELECT d.*, b.batch_code, u.full_name AS recipient_name FROM as27_bionplus_distributions d LEFT JOIN as27_bionplus_batches b ON d.batch_id = b.id LEFT JOIN as27_users u ON d.recipient_user_id = u.id WHERE d.id = {$newId}")->fetch();
        $row['sets_distributed'] = (int) $row['sets_issued'];
        $row['distributed_date'] = $row['issued_date'];
        Response::ok($row, [], 201);
    }

    private static function invokePythonQc(array $payload): ?array
    {
        $root = (string) Config::get('root_dir');
        $cliScript = $root . '/analytics_py/cli.py';
        if (!is_file($cliScript)) {
            return null;
        }

        $pyBin = (string) Config::get('python_bin', 'python3');
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open([$pyBin, $cliScript, 'qc'], $descriptors, $pipes, $root);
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
        $data['engine_source'] = 'python_cli';
        return $data;
    }

    private static function phpFallbackQc(array $q): array
    {
        $reasons = [];
        if (!$q['is_contamination_free']) {
            $reasons[] = 'ตรวจพบเชื้อปนเปื้อน (Contamination detected) — ต้องคัดทิ้งทันที';
            return ['qc_status' => 'failed', 'reasons' => $reasons, 'engine_source' => 'php_fallback'];
        }
        if ($q['cfu_per_ml'] < 1.0e8) {
            $reasons[] = sprintf('ปริมาณเชื้อมีชีวิต %.2e CFU/mL ต่ำกว่าเกณฑ์ 1.0e8 CFU/mL', $q['cfu_per_ml']);
        }
        if ($q['ammonium_mg_l'] < 15.0) {
            $reasons[] = sprintf('ปริมาณแอมโมเนียม %.2f mg/L ต่ำกว่าเกณฑ์ 15.0 mg/L', $q['ammonium_mg_l']);
        }
        if ($q['ph_value'] < 5.5 || $q['ph_value'] > 7.8) {
            $reasons[] = sprintf('ค่า pH %.2f อยู่นอกช่วงเหมาะสม 5.5–7.8', $q['ph_value']);
        }
        if ($q['shelf_life_days'] < 90) {
            $reasons[] = sprintf('อายุเก็บรักษา %d วัน ต่ำกว่าเกณฑ์ 90 วัน', $q['shelf_life_days']);
        }

        $status = ($reasons === []) ? 'passed' : 'quarantined';
        return ['qc_status' => $status, 'reasons' => $reasons, 'engine_source' => 'php_fallback'];
    }
}
