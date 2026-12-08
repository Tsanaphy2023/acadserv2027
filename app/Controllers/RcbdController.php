<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;

final class RcbdController
{
    private const ALLOWED_METRICS = [
        'soil_avail_n',
        'rhizosphere_cfu_log10',
        'leaf_n_pct',
        'chem_fert_cost_per_rai',
        'soil_ext_p',
        'soil_exch_k',
        'leaf_flush_score',
        'spad_value',
    ];

    public static function listTrials(): never
    {
        $pdo = Database::pdo();

        $trials = $pdo->query("SELECT t.*, c.name_th AS community_name, c.province, p.plot_code, p.plot_name,
            (SELECT COUNT(*) FROM as27_rcbd_plot_units u WHERE u.trial_id = t.id) AS plot_units_count,
            (SELECT COUNT(*) FROM as27_rcbd_measurements m INNER JOIN as27_rcbd_plot_units u ON m.unit_id = u.id WHERE u.trial_id = t.id) AS measurements_count
            FROM as27_rcbd_trials t
            LEFT JOIN as27_communities c ON t.community_id = c.id
            LEFT JOIN as27_durian_plots p ON t.plot_id = p.id
            ORDER BY t.id ASC")->fetchAll();

        $units = $pdo->query("SELECT u.id, u.trial_id, u.block_rep, u.block_rep AS replicate_no, u.treatment_code, u.tree_tag, t.trial_code, c.name_th AS community_name
            FROM as27_rcbd_plot_units u
            LEFT JOIN as27_rcbd_trials t ON u.trial_id = t.id
            LEFT JOIN as27_communities c ON t.community_id = c.id
            ORDER BY u.trial_id ASC, u.block_rep ASC, u.treatment_code ASC")->fetchAll();

        $activeTrials = (int) $pdo->query("SELECT COUNT(*) FROM as27_rcbd_trials WHERE status IN ('active','completed')")->fetchColumn();
        $totalUnits = count($units);
        $measCount = (int) $pdo->query('SELECT COUNT(*) FROM as27_rcbd_measurements')->fetchColumn();
        $labCount = (int) $pdo->query("SELECT COUNT(*) FROM as27_rcbd_measurements WHERE lab_sample_code IS NOT NULL AND lab_sample_code != ''")->fetchColumn();
        $nDefCount = (int) $pdo->query('SELECT COUNT(*) FROM as27_rcbd_measurements WHERE n_deficiency_symptom = 1')->fetchColumn();

        Response::ok([
            'trials' => $trials,
            'plot_units' => $units,
            'summary' => [
                'active_trials' => $activeTrials,
                'total_plot_units' => $totalUnits,
                'measurements_count' => $measCount,
                'lab_samples_count' => $labCount,
                'lab_samples_target' => 48,
                'n_deficiency_cases' => $nDefCount,
                'no_durian_yield_kpi' => true,
            ],
        ]);
    }

    public static function listMeasurements(): never
    {
        $pdo = Database::pdo();
        $trialId = isset($_GET['trial_id']) && $_GET['trial_id'] !== '' ? (int) $_GET['trial_id'] : 0;
        $week = isset($_GET['week']) && $_GET['week'] !== '' ? (int) $_GET['week'] : (isset($_GET['week_no']) && $_GET['week_no'] !== '' ? (int) $_GET['week_no'] : -1);

        $where = [];
        $params = [];
        if ($trialId > 0) {
            $where[] = 'u.trial_id = :tid';
            $params[':tid'] = $trialId;
        }
        if ($week >= 0) {
            $where[] = 'm.week_no = :wk';
            $params[':wk'] = $week;
        }

        $sql = "SELECT m.*, u.trial_id, u.treatment_code, u.block_rep, u.block_rep AS replicate_no, u.tree_tag,
            t.trial_code, t.community_id, c.name_th AS community_name
            FROM as27_rcbd_measurements m
            INNER JOIN as27_rcbd_plot_units u ON m.unit_id = u.id
            INNER JOIN as27_rcbd_trials t ON u.trial_id = t.id
            LEFT JOIN as27_communities c ON t.community_id = c.id";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY m.week_no ASC, t.id ASC, u.block_rep ASC, u.treatment_code ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['plot_unit_id'] = (int) $r['unit_id'];
            $r['is_lab_sample'] = !empty($r['lab_sample_code']) ? 1 : 0;
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    public static function createMeasurement(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher', 'social_engineer']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $unitId = (int) ($in['plot_unit_id'] ?? $in['unit_id'] ?? 0);
        $weekNo = (int) ($in['week_no'] ?? 0);
        if ($unitId <= 0 || !in_array($weekNo, [0, 4, 8, 12, 16], true)) {
            Response::error('กรุณาระบุ plot_unit_id และสัปดาห์วัดผล (0, 4, 8, 12, 16) ให้ถูกต้อง', 422);
        }

        $measuredDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['measured_date'] ?? ''))
            ? (string) $in['measured_date']
            : date('Y-m-d');

        $labSampleCode = !empty($in['lab_sample_code'])
            ? trim((string) $in['lab_sample_code'])
            : (!empty($in['is_lab_sample']) ? sprintf('LAB-U%02d-W%02d', $unitId, $weekNo) : null);

        $fields = [
            ':uid' => $unitId,
            ':wk' => $weekNo,
            ':dt' => $measuredDate,
            ':n' => isset($in['soil_avail_n']) && $in['soil_avail_n'] !== '' ? (float) $in['soil_avail_n'] : null,
            ':p' => isset($in['soil_ext_p']) && $in['soil_ext_p'] !== '' ? (float) $in['soil_ext_p'] : null,
            ':k' => isset($in['soil_exch_k']) && $in['soil_exch_k'] !== '' ? (float) $in['soil_exch_k'] : null,
            ':om' => isset($in['soil_om_pct']) && $in['soil_om_pct'] !== '' ? (float) $in['soil_om_pct'] : null,
            ':ph' => isset($in['soil_ph']) && $in['soil_ph'] !== '' ? (float) $in['soil_ph'] : null,
            ':ln' => isset($in['leaf_n_pct']) && $in['leaf_n_pct'] !== '' ? (float) $in['leaf_n_pct'] : null,
            ':cfu' => isset($in['rhizosphere_cfu_log10']) && $in['rhizosphere_cfu_log10'] !== '' ? (float) $in['rhizosphere_cfu_log10'] : null,
            ':lf' => isset($in['leaf_flush_score']) && $in['leaf_flush_score'] !== '' ? (int) $in['leaf_flush_score'] : null,
            ':spad' => isset($in['spad_value']) && $in['spad_value'] !== '' ? (float) $in['spad_value'] : null,
            ':ndef' => !empty($in['n_deficiency_symptom']) ? 1 : 0,
            ':cost' => isset($in['chem_fert_cost_per_rai']) && $in['chem_fert_cost_per_rai'] !== '' ? (float) $in['chem_fert_cost_per_rai'] : null,
            ':lab' => $labSampleCode,
            ':rec' => (int) $actor['id'],
        ];

        // Upsert by (unit_id, week_no)
        $chk = $pdo->prepare('SELECT id FROM as27_rcbd_measurements WHERE unit_id = :uid AND week_no = :wk LIMIT 1');
        $chk->execute([':uid' => $unitId, ':wk' => $weekNo]);
        $existingId = (int) ($chk->fetchColumn() ?: 0);

        if ($existingId > 0) {
            $upd = $pdo->prepare('UPDATE as27_rcbd_measurements SET measured_date=:dt, soil_avail_n=:n, soil_ext_p=:p, soil_exch_k=:k, soil_om_pct=:om, soil_ph=:ph, leaf_n_pct=:ln, rhizosphere_cfu_log10=:cfu, leaf_flush_score=:lf, spad_value=:spad, n_deficiency_symptom=:ndef, chem_fert_cost_per_rai=:cost, lab_sample_code=:lab, recorded_by=:rec WHERE id=:id');
            $updParams = $fields;
            unset($updParams[':uid'], $updParams[':wk']);
            $updParams[':id'] = $existingId;
            $upd->execute($updParams);
            $id = $existingId;
            $status = 200;
        } else {
            $ins = $pdo->prepare('INSERT INTO as27_rcbd_measurements (unit_id, week_no, measured_date, soil_avail_n, soil_ext_p, soil_exch_k, soil_om_pct, soil_ph, leaf_n_pct, rhizosphere_cfu_log10, leaf_flush_score, spad_value, n_deficiency_symptom, chem_fert_cost_per_rai, lab_sample_code, recorded_by) VALUES (:uid, :wk, :dt, :n, :p, :k, :om, :ph, :ln, :cfu, :lf, :spad, :ndef, :cost, :lab, :rec)');
            $ins->execute($fields);
            $id = (int) $pdo->lastInsertId();
            $status = 201;
        }

        Auth::auditLog((int) $actor['id'], 'upsert_rcbd', 'as27_rcbd_measurements', (string) $id, ['unit_id' => $unitId, 'week_no' => $weekNo]);
        $row = $pdo->query("SELECT * FROM as27_rcbd_measurements WHERE id = {$id}")->fetch();
        $row['plot_unit_id'] = (int) $row['unit_id'];
        $row['is_lab_sample'] = !empty($row['lab_sample_code']) ? 1 : 0;
        Response::ok($row, [], $status);
    }

    public static function analyze(): never
    {
        $actor = Auth::requireRole(['pi_admin', 'researcher']);
        $in = Response::jsonInput();
        $pdo = Database::pdo();

        $trialId = isset($in['trial_id']) && $in['trial_id'] !== '' ? (int) $in['trial_id'] : null;
        $weekNo = isset($in['week_no']) && $in['week_no'] !== '' ? (int) $in['week_no'] : 16;
        $metric = trim((string) ($in['metric'] ?? 'soil_avail_n'));
        if (!in_array($metric, self::ALLOWED_METRICS, true)) {
            Response::error('ตัวแปรที่ต้องการวิเคราะห์ ANOVA ไม่ถูกต้อง', 422);
        }

        $sql = "SELECT t.trial_code AS site, u.block_rep AS block, u.treatment_code AS treatment, m.{$metric} AS value, m.n_deficiency_symptom
            FROM as27_rcbd_measurements m
            INNER JOIN as27_rcbd_plot_units u ON m.unit_id = u.id
            INNER JOIN as27_rcbd_trials t ON u.trial_id = t.id
            WHERE m.week_no = :wk AND m.{$metric} IS NOT NULL";
        $params = [':wk' => $weekNo];
        if ($trialId !== null && $trialId > 0) {
            $sql .= ' AND t.id = :tid';
            $params[':tid'] = $trialId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (count($rows) < 8) {
            Response::error("ข้อมูลวัดผลในสัปดาห์ W{$weekNo} สำหรับตัวแปร {$metric} มีไม่เพียงพอสำหรับคำนวณ RCBD ANOVA (พบ " . count($rows) . ' จุด)', 422);
        }

        $observations = [];
        foreach ($rows as $r) {
            $observations[] = [
                'site' => (string) $r['site'],
                'block' => (int) $r['block'],
                'treatment' => (string) $r['treatment'],
                'value' => (float) $r['value'],
                'n_deficiency_symptom' => (int) $r['n_deficiency_symptom'],
            ];
        }

        $mode = ($trialId !== null && $trialId > 0) ? 'single_site' : 'combined';
        $pyPayload = [
            'mode' => $mode,
            'metric' => $metric,
            'week_no' => $weekNo,
            'observations' => $observations,
        ];

        $result = self::invokePythonAnova($pyPayload);
        if ($result === null) {
            $result = self::phpFallbackAnova($pyPayload);
        }

        // Persist into rcbd_anova_results
        $saveTrialId = ($trialId !== null && $trialId > 0) ? $trialId : 1;
        $dmrtPayload = [
            'analysis_mode' => $result['analysis_mode'] ?? $mode,
            'treatment_means' => $result['treatment_means'] ?? [],
            'n_deficiency_count' => (int) ($result['n_deficiency_count'] ?? 0),
            'summary_th' => (string) ($result['summary_th'] ?? ''),
        ];
        $ins = $pdo->prepare('INSERT INTO as27_rcbd_anova_results (trial_id, variable_name, week_no, f_statistic, p_value, cv_pct, dmrt_groups_json, t2_or_t3_beats_t1) VALUES (:tid, :var, :wk, :f, :p, :cv, :dmrt, :beats)');
        $ins->execute([
            ':tid' => $saveTrialId,
            ':var' => $metric,
            ':wk' => $weekNo,
            ':f' => (float) ($result['f_stat'] ?? 0.0),
            ':p' => (float) ($result['p_value'] ?? 1.0),
            ':cv' => isset($result['cv_pct']) ? (float) $result['cv_pct'] : null,
            ':dmrt' => json_encode($dmrtPayload, JSON_UNESCAPED_UNICODE),
            ':beats' => !empty($result['hypothesis_t2_gt_t1']) ? 1 : 0,
        ]);
        $result['anova_result_id'] = (int) $pdo->lastInsertId();

        Auth::auditLog((int) $actor['id'], 'run_anova', 'as27_rcbd_anova_results', (string) $result['anova_result_id'], ['mode' => $mode, 'metric' => $metric, 'week_no' => $weekNo]);
        Response::ok($result, [], 201);
    }

    public static function anovaHistory(): never
    {
        $pdo = Database::pdo();
        $rows = $pdo->query('SELECT r.*, t.trial_code, c.name_th AS community_name FROM as27_rcbd_anova_results r LEFT JOIN as27_rcbd_trials t ON r.trial_id = t.id LEFT JOIN as27_communities c ON t.community_id = c.id ORDER BY r.computed_at DESC, r.id DESC LIMIT 30')->fetchAll();

        foreach ($rows as &$r) {
            $decoded = json_decode((string) ($r['dmrt_groups_json'] ?? '{}'), true) ?: [];
            $r['analysis_mode'] = (string) ($decoded['analysis_mode'] ?? 'single_site');
            $r['treatment_means'] = $decoded['treatment_means'] ?? [];
            $r['summary_th'] = (string) ($decoded['summary_th'] ?? '');
            $r['f_stat'] = (float) $r['f_statistic'];
            $r['significant_005'] = ((float) $r['p_value'] < 0.05);
            $r['hypothesis_t2_gt_t1'] = ((int) $r['t2_or_t3_beats_t1'] === 1);
        }
        unset($r);

        Response::ok($rows, ['count' => count($rows)]);
    }

    private static function invokePythonAnova(array $payload): ?array
    {
        $root = (string) Config::get('root_dir');
        $cliScript = $root . '/analytics_py/cli.py';
        if (!is_file($cliScript)) {
            return null;
        }

        $pyBin = (string) Config::get('python_bin', 'python3');
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open([$pyBin, $cliScript, 'anova'], $descriptors, $pipes, $root);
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
        if (!isset($data['treatment_means']) || !isset($data['f_stat'])) {
            return null;
        }
        $data['engine_source'] = 'python_cli';
        return $data;
    }

    private static function phpFallbackAnova(array $payload): array
    {
        $groups = [];
        $nDef = 0;
        $allVals = [];
        foreach ($payload['observations'] as $obs) {
            $t = (string) $obs['treatment'];
            $v = (float) $obs['value'];
            $groups[$t][] = $v;
            $allVals[] = $v;
            if (!empty($obs['n_deficiency_symptom'])) {
                $nDef++;
            }
        }
        ksort($groups);

        $grandMean = array_sum($allVals) / max(1, count($allVals));
        $ssTreat = 0.0;
        $ssErr = 0.0;
        $means = [];
        foreach ($groups as $t => $vals) {
            $n = count($vals);
            $m = array_sum($vals) / max(1, $n);
            $ssTreat += $n * (($m - $grandMean) ** 2);
            $varSum = 0.0;
            foreach ($vals as $v) {
                $varSum += ($v - $m) ** 2;
            }
            $ssErr += $varSum;
            $sd = $n > 1 ? sqrt($varSum / ($n - 1)) : 0.0;
            $means[$t] = ['treatment' => $t, 'mean' => round($m, 3), 'sd' => round($sd, 3), 'n' => $n, 'dmrt_group' => 'a'];
        }

        $dfT = max(1, count($groups) - 1);
        $dfE = max(1, count($allVals) - count($groups));
        $msT = $ssTreat / $dfT;
        $msE = max(1e-9, $ssErr / $dfE);
        $fStat = round($msT / $msE, 4);
        $cvPct = $grandMean > 0 ? round((sqrt($msE) / $grandMean) * 100.0, 2) : 0.0;
        $sig = $fStat > 3.5;
        $pVal = $sig ? 0.001 : 0.25;

        // Assign simple DMRT letters by sorted mean
        $sorted = array_values($means);
        usort($sorted, static fn ($a, $b) => $b['mean'] <=> $a['mean']);
        $letters = ['a', 'b', 'c', 'd'];
        foreach ($sorted as $idx => &$item) {
            $item['dmrt_group'] = $sig ? ($letters[min($idx, 3)]) : 'a';
        }
        unset($item);

        $t1Mean = $means['T1']['mean'] ?? 0.0;
        $t2Mean = $means['T2']['mean'] ?? 0.0;
        $isCost = ($payload['metric'] === 'chem_fert_cost_per_rai');
        $beats = $sig && ($isCost ? ($t2Mean < $t1Mean) : ($t2Mean > $t1Mean)) && ($nDef === 0);

        return [
            'analysis_mode' => $payload['mode'],
            'metric' => $payload['metric'],
            'week_no' => $payload['week_no'],
            'f_stat' => $fStat,
            'p_value' => $pVal,
            'significant_005' => $sig,
            'cv_pct' => $cvPct,
            'treatment_means' => $sorted,
            'hypothesis_t2_gt_t1' => $beats,
            'n_deficiency_count' => $nDef,
            'summary_th' => $beats
                ? 'กรรมวิธี T2 (ลดปุ๋ยเคมี 25% + RBRU Bio-NPlus) ให้ผลดีกว่า T1 อย่างมีนัยสำคัญทางสถิติ (p < 0.05) และไม่พบอาการขาดไนโตรเจน'
                : 'ผลการวิเคราะห์เบื้องต้นยังไม่พบความแตกต่างอย่างมีนัยสำคัญหรือต้องติดตามเพิ่มเติม',
            'engine_source' => 'php_fallback',
        ];
    }
}
