<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Response;

final class AiController
{
    public static function recommend(): never
    {
        $in = Response::jsonInput();
        $user = Auth::currentUser();

        $payload = [
            'plot_id' => isset($in['plot_id']) && $in['plot_id'] !== '' ? (int) $in['plot_id'] : null,
            'soil_avail_n' => (float) ($in['soil_avail_n'] ?? $in['soil_n_mg_kg'] ?? 22.0),
            'soil_ext_p' => (float) ($in['soil_ext_p'] ?? $in['soil_p_mg_kg'] ?? 18.0),
            'soil_exch_k' => (float) ($in['soil_exch_k'] ?? $in['soil_k_mg_kg'] ?? 95.0),
            'soil_om_pct' => (float) ($in['soil_om_pct'] ?? 1.8),
            'soil_ph' => (float) ($in['soil_ph'] ?? 5.5),
            'tree_age_years' => (float) ($in['tree_age_years'] ?? 7.0),
            'phenological_stage' => (string) ($in['phenological_stage'] ?? 'S1_RECOVERY'),
            'area_rai' => (float) ($in['area_rai'] ?? 1.0),
            'trees_per_rai' => (int) ($in['trees_per_rai'] ?? 20),
            'use_bionplus' => array_key_exists('use_bionplus', $in) ? (bool) $in['use_bionplus'] : true,
        ];

        $validStages = ['S1_RECOVERY', 'S2_LEAF_FLUSH', 'S3_PRE_FLOWER', 'S4_FLOWER_SET', 'S5_FRUIT_DEV', 'S6_MATURITY'];
        if (!in_array($payload['phenological_stage'], $validStages, true)) {
            $payload['phenological_stage'] = 'S1_RECOVERY';
        }

        // Try invoking Python analytics_py/cli.py recommend first
        $engineSource = 'python_cli';
        $result = self::invokePythonRecommend($payload);
        if ($result === null) {
            $engineSource = 'php_fallback';
            $result = self::phpFallbackRecommend($payload);
        }

        $result['engine_source'] = $engineSource;

        // Persist recommendation if plot_id is valid
        if ($payload['plot_id'] !== null && $user !== null) {
            try {
                $pdo = Database::pdo();
                $insA = $pdo->prepare('INSERT INTO as27_soil_leaf_analyses (plot_id, source_type, sampled_date, soil_n_mg_kg, soil_p_mg_kg, soil_k_mg_kg, soil_om_pct, soil_ph, recorded_by) VALUES (:pid, :src, :dt, :n, :p, :k, :om, :ph, :uid)');
                $insA->execute([
                    ':pid' => $payload['plot_id'],
                    ':src' => 'field_soil_kit',
                    ':dt' => date('Y-m-d'),
                    ':n' => $payload['soil_avail_n'],
                    ':p' => $payload['soil_ext_p'],
                    ':k' => $payload['soil_exch_k'],
                    ':om' => $payload['soil_om_pct'],
                    ':ph' => $payload['soil_ph'],
                    ':uid' => (int) $user['id'],
                ]);
                $analysisId = (int) $pdo->lastInsertId();

                $insR = $pdo->prepare('INSERT INTO as27_ai_recommendations (plot_id, analysis_id, model_version, phenological_stage, rec_n_kg_per_tree, rec_p2o5_kg_per_tree, rec_k2o_kg_per_tree, rec_formula_text, bionplus_dosage_ml_per_tree, n_reduction_pct, est_cost_saving_pct, est_cost_saving_thb_per_rai, ph_om_advisory, guardrail_flags, confidence_score, input_snapshot_json) VALUES (:pid, :aid, :mv, :st, :rn, :rp, :rk, :ft, :bp, :nred, :csav, :cthb, :adv, :gf, :conf, :snap)');
                $insR->execute([
                    ':pid' => $payload['plot_id'],
                    ':aid' => $analysisId,
                    ':mv' => (string) ($result['model_version'] ?? 'hybrid-v1.0'),
                    ':st' => $payload['phenological_stage'],
                    ':rn' => (float) ($result['rec_n_kg_per_tree'] ?? 0.3),
                    ':rp' => (float) ($result['rec_p2o5_kg_per_tree'] ?? 0.2),
                    ':rk' => (float) ($result['rec_k2o_kg_per_tree'] ?? 0.3),
                    ':ft' => (string) ($result['rec_formula_text'] ?? 'ปุ๋ยเคมีลดไนโตรเจนร่วมกับ RBRU Bio-NPlus'),
                    ':bp' => (float) ($result['bionplus_dosage_ml_per_tree'] ?? 200.0),
                    ':nred' => (float) ($result['n_reduction_pct'] ?? 25.0),
                    ':csav' => (float) ($result['est_cost_saving_pct'] ?? 22.0),
                    ':cthb' => (float) ($result['est_cost_saving_thb_per_rai'] ?? 1500.0),
                    ':adv' => (string) ($result['ph_om_advisory'] ?? ''),
                    ':gf' => json_encode($result['guardrail_flags'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':conf' => (float) ($result['confidence_score'] ?? 0.91),
                    ':snap' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                ]);
                $result['recommendation_id'] = (int) $pdo->lastInsertId();
            } catch (\Throwable) {
                // Keep API resilient even if plot_id does not exist
            }
        }

        Response::ok($result);
    }

    private static function invokePythonRecommend(array $payload): ?array
    {
        $root = (string) Config::get('root_dir');
        $cliScript = $root . '/analytics_py/cli.py';
        if (!is_file($cliScript)) {
            return null;
        }

        $pyBin = (string) Config::get('python_bin', 'python3');
        $cmd = [$pyBin, $cliScript, 'recommend'];
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = @proc_open($cmd, $descriptors, $pipes, $root);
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
        if (!is_array($decoded)) {
            return null;
        }
        if (isset($decoded['ok']) && $decoded['ok'] === false) {
            return null;
        }
        $py = (isset($decoded['ok'], $decoded['data']) && is_array($decoded['data'])) ? $decoded['data'] : $decoded;

        $rec = $py['recommendation'] ?? [];
        $econ = $py['economics'] ?? [];
        $dem = $py['nutrient_demand_g_per_tree']['recommended'] ?? [];
        $amend = $py['soil_amendments'] ?? [];

        $advisories = [];
        $dolomite = (float) ($amend['dolomite_kg_per_tree_year'] ?? 0);
        $compost = (float) ($amend['compost_kg_per_tree_year'] ?? 0);
        if ($dolomite > 0) {
            $advisories[] = sprintf('ปรับสภาพดินด้วยปูนโดโลไมต์ %.2f กก./ต้น/ปี', $dolomite);
        }
        if ($compost > 0) {
            $advisories[] = sprintf('เสริมปุ๋ยหมัก/อินทรียวัตถุ %.2f กก./ต้น/ปี เพื่อช่วยเชื้อ RBRU Bio-NPlus', $compost);
        }
        if ($advisories === []) {
            $advisories[] = 'ค่า pH และอินทรียวัตถุอยู่ในเกณฑ์เหมาะสมสำหรับแบคทีเรีย RBRU Bio-NPlus';
        }

        $formulaText = (string) ($rec['primary_formula'] ?? 'ปุ๋ยเคมีลดไนโตรเจนร่วมกับ RBRU Bio-NPlus');
        $bionplusRate = (string) ($rec['bionplus_application_th'] ?? '100 มล./น้ำ 20 ลิตร/ต้น');
        $costSavingPct = (float) ($econ['cost_saving_pct'] ?? 20.0);
        $costSavingThb = (float) ($econ['cost_saving_thb_per_rai'] ?? 0.0);
        $nRedPct = (float) ($econ['n_reduction_pct'] ?? 25.0);

        return array_merge($py, [
            'model_version' => 'hybrid-v1.0-python',
            'phenological_stage' => $payload['phenological_stage'],
            'rec_n_kg_per_tree' => round(((float) ($dem['N'] ?? 0)) / 1000.0, 4),
            'rec_p2o5_kg_per_tree' => round(((float) ($dem['P'] ?? 0)) / 1000.0, 4),
            'rec_k2o_kg_per_tree' => round(((float) ($dem['K'] ?? 0)) / 1000.0, 4),
            'rec_formula_text' => $formulaText,
            'recommended_formula' => $formulaText,
            'chemical_kg_per_tree' => (float) ($rec['total_kg_per_tree'] ?? 0.0),
            'bionplus_rate' => $bionplusRate,
            'bionplus_dosage_ml_per_tree' => $payload['use_bionplus'] ? 100.0 : 0.0,
            'n_reduction_pct' => $nRedPct,
            'est_cost_saving_pct' => $costSavingPct,
            'cost_reduction_pct' => $costSavingPct,
            'est_cost_saving_thb_per_rai' => $costSavingThb,
            'cost_savings_per_rai_thb' => $costSavingThb,
            'ph_om_advisory' => implode(' | ', $advisories),
            'advisories' => $advisories,
            'guardrail_flags' => $py['guardrails'] ?? [],
            'confidence_score' => (float) ($py['confidence_score'] ?? 0.95),
        ]);
    }

    private static function phpFallbackRecommend(array $p): array
    {
        $stageMap = [
            'S1_RECOVERY' => ['n' => 0.45, 'p' => 0.30, 'k' => 0.30, 'formula' => '15-15-15 + ยูเรียลดอัตรา'],
            'S2_LEAF_FLUSH' => ['n' => 0.50, 'p' => 0.20, 'k' => 0.25, 'formula' => '25-7-7 ลดอัตรา'],
            'S3_PRE_FLOWER' => ['n' => 0.20, 'p' => 0.45, 'k' => 0.45, 'formula' => '8-24-24'],
            'S4_FLOWER_SET' => ['n' => 0.25, 'p' => 0.35, 'k' => 0.35, 'formula' => '12-24-12'],
            'S5_FRUIT_DEV' => ['n' => 0.35, 'p' => 0.25, 'k' => 0.50, 'formula' => '15-15-15 เสริม 13-13-21'],
            'S6_MATURITY' => ['n' => 0.15, 'p' => 0.20, 'k' => 0.55, 'formula' => '0-0-50 / 13-13-21'],
        ];

        $base = $stageMap[$p['phenological_stage']] ?? $stageMap['S1_RECOVERY'];
        $ageFactor = min(1.5, max(0.5, $p['tree_age_years'] / 8.0));

        // Soil supply adjustment
        $nSupplyFactor = $p['soil_avail_n'] < 20 ? 1.10 : ($p['soil_avail_n'] > 40 ? 0.85 : 1.00);
        $pSupplyFactor = $p['soil_ext_p'] < 15 ? 1.15 : ($p['soil_ext_p'] > 35 ? 0.80 : 1.00);
        $kSupplyFactor = $p['soil_exch_k'] < 80 ? 1.15 : ($p['soil_exch_k'] > 160 ? 0.85 : 1.00);

        $baselineN = round($base['n'] * $ageFactor * $nSupplyFactor, 3);
        $baselineP = round($base['p'] * $ageFactor * $pSupplyFactor, 3);
        $baselineK = round($base['k'] * $ageFactor * $kSupplyFactor, 3);

        $guardrails = [];
        $nRedPct = $p['use_bionplus'] ? 28.0 : 0.0;
        if ($p['soil_avail_n'] < 12.0) {
            $nRedPct = $p['use_bionplus'] ? 25.0 : 0.0;
            $guardrails[] = 'LOW_SOIL_N_CAP: ดินมีไนโตรเจนต่ำมาก จำกัดการลด N ไว้ที่ 25% และติดตามสีใบ SPAD ทุก 4 สัปดาห์';
        }
        if ($p['soil_ph'] < 5.2) {
            $guardrails[] = 'ACIDIC_SOIL_PH: ดินกรดจัด (pH < 5.2) ควรปรับสภาพด้วยปูนโดโลไมต์ 1.5–2.0 กก./ต้น ก่อนราด Bio-NPlus 7 วัน';
        }
        if ($p['soil_om_pct'] < 1.5) {
            $guardrails[] = 'LOW_ORGANIC_MATTER: อินทรียวัตถุต่ำ (< 1.5%) ควรเสริมปุ๋ยหมัก/อินทรีย์ 15–25 กก./ต้น เพื่อช่วยให้เชื้อ PND2-3 และ SND3-3 ตั้งตัวได้ดี';
        }

        $recN = round($baselineN * (1.0 - ($nRedPct / 100.0)), 3);
        $recP = round($baselineP * ($p['use_bionplus'] ? 0.90 : 1.0), 3);
        $recK = round($baselineK * ($p['use_bionplus'] ? 0.92 : 1.0), 3);
        $bionplusMl = $p['use_bionplus'] ? round(200.0 * $ageFactor, 1) : 0.0;

        $treesPerRai = max(1, (int) $p['trees_per_rai']);
        $baselineCostPerRai = round(($baselineN * 52.0 + $baselineP * 48.0 + $baselineK * 42.0) * $treesPerRai, 2);
        $recCostPerRai = round(($recN * 52.0 + $recP * 48.0 + $recK * 42.0) * $treesPerRai, 2);
        $savingPerRai = max(0.0, round($baselineCostPerRai - $recCostPerRai, 2));
        $savingPct = $baselineCostPerRai > 0 ? round(($savingPerRai / $baselineCostPerRai) * 100.0, 2) : 0.0;

        $advisories = [];
        if ($p['soil_ph'] < 5.5) {
            $advisories[] = 'ปรับค่า pH ดินด้วยปูนโดโลไมต์ 1–2 กก./ต้น';
        }
        if ($p['soil_om_pct'] < 2.0) {
            $advisories[] = 'เพิ่มปุ๋ยอินทรีย์คุณภาพสูง 15–20 กก./ต้น เพื่อเป็นแหล่งคาร์บอนให้แบคทีเรียตรึงไนโตรเจน';
        }
        if ($advisories === []) {
            $advisories[] = 'ค่า pH และอินทรียวัตถุอยู่ในเกณฑ์เหมาะสมสำหรับแบคทีเรีย RBRU Bio-NPlus';
        }

        return [
            'model_version' => 'hybrid-v1.0-php-fallback',
            'phenological_stage' => $p['phenological_stage'],
            'baseline_n_kg_per_tree' => $baselineN,
            'rec_n_kg_per_tree' => $recN,
            'rec_p2o5_kg_per_tree' => $recP,
            'rec_k2o_kg_per_tree' => $recK,
            'rec_formula_text' => sprintf('%s — N %.2f / P2O5 %.2f / K2O %.2f กก./ต้น (+ RBRU Bio-NPlus %.0f มล./ต้น)', $base['formula'], $recN, $recP, $recK, $bionplusMl),
            'recommended_formula' => $base['formula'],
            'chemical_kg_per_tree' => round($recN + $recP + $recK, 3),
            'bionplus_rate' => sprintf('ราดโคนต้น RBRU Bio-NPlus %.0f มล./น้ำ 20 ลิตร/ต้น', $bionplusMl),
            'bionplus_dosage_ml_per_tree' => $bionplusMl,
            'n_reduction_pct' => $nRedPct,
            'baseline_cost_thb_per_rai' => $baselineCostPerRai,
            'recommended_cost_thb_per_rai' => $recCostPerRai,
            'est_cost_saving_thb_per_rai' => $savingPerRai,
            'cost_savings_per_rai_thb' => $savingPerRai,
            'est_cost_saving_pct' => $savingPct,
            'cost_reduction_pct' => $savingPct,
            'total_saving_thb_for_plot' => round($savingPerRai * max(0.1, (float) $p['area_rai']), 2),
            'ph_om_advisory' => implode(' | ', $advisories),
            'advisories' => $advisories,
            'guardrail_flags' => $guardrails,
            'confidence_score' => 0.91,
        ];
    }
}
