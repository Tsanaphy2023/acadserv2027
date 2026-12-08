<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;

final class AnalyticsController
{
    public static function summary(): never
    {
        $pdo = Database::pdo();
        $format = strtolower(trim((string) ($_GET['format'] ?? 'json')));
        $dataset = strtolower(trim((string) ($_GET['dataset'] ?? 'budget')));

        if ($format === 'csv') {
            self::exportCsv($pdo, $dataset);
        }

        // 1. Live Dynamic Budget (never hardcoded)
        $budgetRows = $pdo->query('SELECT line_code, activity_no, quarter, item_name, planned_amount, disbursed_amount, status FROM as27_budget_tracking WHERE is_active = 1 AND deleted_at IS NULL ORDER BY activity_no ASC, quarter ASC, id ASC')->fetchAll();
        $totalPlanned = 0.0;
        $totalDisbursed = 0.0;
        $quarters = ['Q1' => 0.0, 'Q2' => 0.0, 'Q3' => 0.0, 'Q4' => 0.0];
        $byActivity = [];
        foreach ($budgetRows as $b) {
            $p = (float) $b['planned_amount'];
            $d = (float) $b['disbursed_amount'];
            $totalPlanned += $p;
            $totalDisbursed += $d;
            $q = (string) $b['quarter'];
            if (isset($quarters[$q])) {
                $quarters[$q] += $p;
            }
            $act = 'ACT' . (int) $b['activity_no'];
            $byActivity[$act] = ($byActivity[$act] ?? 0.0) + $p;
        }
        ksort($byActivity);

        // 2. Registrations & deduplicated farmer counts
        $regTotal = (int) $pdo->query('SELECT COUNT(*) FROM as27_activity_registrations WHERE is_active = 1 AND deleted_at IS NULL')->fetchColumn();
        $regUnique = (int) $pdo->query('SELECT COUNT(DISTINCT dedup_key) FROM as27_activity_registrations WHERE is_active = 1 AND deleted_at IS NULL')->fetchColumn();
        $regByComm = $pdo->query('SELECT c.name_th AS community_name, COUNT(r.id) AS total_regs FROM as27_communities c LEFT JOIN as27_activity_registrations r ON r.community_id = c.id AND r.is_active = 1 AND r.deleted_at IS NULL WHERE c.is_active = 1 AND c.deleted_at IS NULL GROUP BY c.id, c.name_th')->fetchAll();

        // 3. Fertilizer logs & AI recommendations
        $fertStats = $pdo->query('SELECT COUNT(*) AS total_logs, SUM(CASE WHEN is_biofertilizer = 0 THEN total_cost_thb ELSE 0 END) AS chem_cost_thb, SUM(CASE WHEN is_biofertilizer = 1 THEN 1 ELSE 0 END) AS bio_apps FROM as27_fertilizer_logs')->fetch();
        $aiCount = (int) $pdo->query('SELECT COUNT(*) FROM as27_ai_recommendations')->fetchColumn();

        // 4. Social Engineer 4 tools summary
        $seByTool = $pdo->query('SELECT tool_type, COUNT(*) AS cnt FROM as27_social_engineer_records GROUP BY tool_type')->fetchAll();
        $seByCourse = $pdo->query('SELECT course_code, COUNT(*) AS cnt FROM as27_social_engineer_records GROUP BY course_code')->fetchAll();

        // 5. Dynamic SROI denominator & projected baseline ratio
        $denominator = $totalPlanned > 0 ? $totalPlanned : 280000.0;
        $projectedBenefit = 445000.0; // Conservative baseline projection (chem savings + starter culture)
        $projectedSroi = round($projectedBenefit / $denominator, 2);

        Response::ok([
            'budget' => [
                'total_planned' => round($totalPlanned, 2),
                'total_disbursed' => round($totalDisbursed, 2),
                'disbursement_pct' => $totalPlanned > 0 ? round(($totalDisbursed / $totalPlanned) * 100, 2) : 0.0,
                'quarters' => $quarters,
                'by_activity' => $byActivity,
                'line_count' => count($budgetRows),
            ],
            'registrations' => [
                'total' => $regTotal,
                'unique_participants' => $regUnique,
                'by_community' => $regByComm,
            ],
            'field_activity' => [
                'fertilizer_logs' => (int) ($fertStats['total_logs'] ?? 0),
                'chem_cost_logged_thb' => round((float) ($fertStats['chem_cost_thb'] ?? 0), 2),
                'bionplus_applications' => (int) ($fertStats['bio_apps'] ?? 0),
                'ai_recommendations' => $aiCount,
                'social_engineer_by_tool' => $seByTool,
                'social_engineer_by_course' => $seByCourse,
            ],
            'impact_kpi' => [
                'sroi_denominator_thb' => round($denominator, 2),
                'projected_sroi_ratio' => $projectedSroi,
                'target_sroi_min' => 1.5,
                'target_gvh_increase_pct' => 15.0,
                'target_n_reduction_pct' => 25.0,
                'target_cost_reduction_pct' => 20.0,
                'target_bcg_pass_pct' => 85.0,
                'no_durian_yield_kpi' => true,
            ],
        ]);
    }

    private static function exportCsv(\PDO $pdo, string $dataset): never
    {
        if ($dataset === 'registrations') {
            $rows = $pdo->query('SELECT r.id, a.activity_code, r.applicant_name, r.phone, c.name_th AS community, r.is_enterprise_member, r.status, r.qr_ticket_token, r.created_at FROM as27_activity_registrations r LEFT JOIN as27_activities a ON r.activity_id = a.id LEFT JOIN as27_communities c ON r.community_id = c.id WHERE r.is_active = 1 AND r.deleted_at IS NULL ORDER BY r.id DESC')->fetchAll();
            Response::csv(
                'acadserv2027_registrations_' . date('Ymd') . '.csv',
                ['ID', 'ActivityCode', 'ApplicantName', 'Phone', 'Community', 'EnterpriseMember', 'Status', 'QrTicketToken', 'CreatedAt'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'fertilizer_logs') {
            $rows = $pdo->query('SELECT fl.id, p.plot_code, fl.log_type, fl.action_date, fl.fertilizer_name, fl.is_biofertilizer, fl.quantity_kg_or_l, fl.n_element_kg, fl.total_cost_thb FROM as27_fertilizer_logs fl LEFT JOIN as27_durian_plots p ON fl.plot_id = p.id ORDER BY fl.action_date DESC, fl.id DESC')->fetchAll();
            Response::csv(
                'acadserv2027_fertilizer_logs_' . date('Ymd') . '.csv',
                ['ID', 'PlotCode', 'LogType', 'ActionDate', 'FertilizerName', 'IsBiofertilizer', 'Quantity', 'N_Element_kg', 'TotalCostTHB'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'bionplus') {
            $rows = $pdo->query('SELECT b.id, b.batch_code, b.producer_type, b.strain_formula, b.sets_produced, b.volume_liters, b.production_date, b.expiry_date, b.qc_status, b.qr_token FROM as27_bionplus_batches b ORDER BY b.production_date DESC, b.id DESC')->fetchAll();
            Response::csv(
                'acadserv2027_bionplus_batches_' . date('Ymd') . '.csv',
                ['ID', 'BatchCode', 'ProducerType', 'StrainFormula', 'SetsProduced', 'VolumeLiters', 'ProductionDate', 'ExpiryDate', 'QcStatus', 'QrToken'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'checkins') {
            $rows = $pdo->query("SELECT fc.id, e.title_th AS event_title, COALESCE(r.applicant_name, u.full_name, '') AS full_name, COALESCE(r.phone, u.phone, '') AS phone, fc.checkin_method, fc.gps_lat, fc.gps_lng, fc.checked_in_at FROM as27_field_checkins fc LEFT JOIN as27_field_events e ON fc.field_event_id = e.id LEFT JOIN as27_activity_registrations r ON fc.registration_id = r.id LEFT JOIN as27_users u ON fc.user_id = u.id ORDER BY fc.checked_in_at DESC, fc.id DESC")->fetchAll();
            Response::csv(
                'acadserv2027_field_checkins_' . date('Ymd') . '.csv',
                ['ID', 'FieldEvent', 'FullName', 'Phone', 'CheckinMethod', 'GpsLat', 'GpsLng', 'CheckedInAt'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'form_submissions') {
            $rows = $pdo->query('SELECT s.id, t.title_th AS template_title, c.name_th AS community, s.payload_json, s.gps_lat, s.gps_lng, s.submitted_at FROM as27_dynamic_form_submissions s LEFT JOIN as27_dynamic_form_templates t ON s.template_id = t.id LEFT JOIN as27_communities c ON s.community_id = c.id ORDER BY s.submitted_at DESC, s.id DESC')->fetchAll();
            Response::csv(
                'acadserv2027_form_submissions_' . date('Ymd') . '.csv',
                ['ID', 'TemplateTitle', 'Community', 'PayloadJSON', 'GpsLat', 'GpsLng', 'SubmittedAt'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'rcbd') {
            $rows = $pdo->query('SELECT m.id, t.trial_code, c.name_th AS community, u.block_rep AS replicate_no, u.treatment_code, u.tree_tag, m.week_no, m.measured_date, m.soil_avail_n, m.soil_ext_p, m.soil_exch_k, m.soil_om_pct, m.soil_ph, m.leaf_n_pct, m.rhizosphere_cfu_log10, m.leaf_flush_score, m.spad_value, m.n_deficiency_symptom, m.chem_fert_cost_per_rai, m.lab_sample_code FROM as27_rcbd_measurements m INNER JOIN as27_rcbd_plot_units u ON m.unit_id = u.id INNER JOIN as27_rcbd_trials t ON u.trial_id = t.id LEFT JOIN as27_communities c ON t.community_id = c.id ORDER BY m.week_no ASC, t.id ASC, u.block_rep ASC, u.treatment_code ASC')->fetchAll();
            Response::csv(
                'acadserv2027_rcbd_measurements_' . date('Ymd') . '.csv',
                ['ID', 'TrialCode', 'Community', 'ReplicateNo', 'Treatment', 'TreeTag', 'WeekNo', 'MeasuredDate', 'SoilAvailN', 'SoilExtP', 'SoilExchK', 'SoilOM', 'SoilPH', 'LeafN', 'RhizosphereCFU_log10', 'LeafFlushScore', 'SPAD', 'NDeficiency', 'ChemFertCostPerRai', 'LabSampleCode'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'training') {
            $rows = $pdo->query("SELECT te.id, tc.cohort_code, u.full_name, u.phone, c.name_th AS community, u.is_enterprise_member, te.starter_kit_received, te.manual_received,
                (SELECT a.score_pct FROM as27_pre_post_assessments a WHERE a.enrollment_id = te.id AND a.assessment_type = 'pre' ORDER BY a.id DESC LIMIT 1) AS pre_score_pct,
                (SELECT a.score_pct FROM as27_pre_post_assessments a WHERE a.enrollment_id = te.id AND a.assessment_type = 'post' ORDER BY a.id DESC LIMIT 1) AS post_score_pct,
                te.certificate_code
                FROM as27_training_enrollments te
                INNER JOIN as27_training_cohorts tc ON te.cohort_id = tc.id
                INNER JOIN as27_users u ON te.farmer_id = u.id
                LEFT JOIN as27_communities c ON u.community_id = c.id
                ORDER BY te.cohort_id ASC, te.id ASC")->fetchAll();
            Response::csv(
                'acadserv2027_training_enrollments_' . date('Ymd') . '.csv',
                ['ID', 'CohortCode', 'FarmerName', 'Phone', 'Community', 'EnterpriseMember', 'StarterKitIssued', 'ManualIssued', 'PreScorePct', 'PostScorePct', 'CertificateCode'],
                array_map('array_values', $rows)
            );
        }

        if ($dataset === 'gvh') {
            $rows = $pdo->query("SELECT g.id, g.farmer_id, u.username, c.name_th AS community, g.phase, g.total_gvh_score, g.surveyed_at FROM as27_gvh_surveys g LEFT JOIN as27_users u ON g.farmer_id = u.id LEFT JOIN as27_communities c ON g.community_id = c.id ORDER BY g.community_id ASC, g.farmer_id ASC, g.phase ASC")->fetchAll();
            $csvRows = array_map(static fn (array $r): array => [
                $r['id'],
                !empty($r['username']) ? $r['username'] : ('GVH-' . $r['farmer_id']),
                $r['community'],
                $r['phase'],
                $r['total_gvh_score'],
                $r['surveyed_at'],
            ], $rows);
            Response::csv(
                'acadserv2027_gvh_surveys_' . date('Ymd') . '.csv',
                ['ID', 'RespondentCode_Masked', 'Community', 'Phase', 'TotalGvhScore', 'SurveyedDate'],
                $csvRows
            );
        }

        if ($dataset === 'sroi') {
            $rows = $pdo->query('SELECT id, eval_code, total_investment_thb, chem_cost_savings_thb, starter_culture_value_thb, deadweight_pct, attribution_pct, displacement_pct, drop_off_pct, discount_rate_pct, net_social_value_thb, sroi_ratio, evidence_hash, computed_at FROM as27_sroi_records ORDER BY id ASC')->fetchAll();
            Response::csv(
                'acadserv2027_sroi_records_' . date('Ymd') . '.csv',
                ['ID', 'EvalCode', 'LiveInvestmentTHB', 'ChemCostSavingsTHB', 'StarterCultureValueTHB', 'DeadweightPct', 'AttributionPct', 'DisplacementPct', 'DropOffPct', 'DiscountRatePct', 'NetSocialValueTHB', 'SroiRatio', 'EvidenceHashSHA256', 'ComputedAt'],
                array_map('array_values', $rows)
            );
        }

        // Default: budget
        $rows = $pdo->query('SELECT line_code, activity_no, quarter, item_name, unit_qty, unit_price, unit_label, planned_amount, disbursed_amount, status FROM as27_budget_tracking WHERE is_active = 1 AND deleted_at IS NULL ORDER BY activity_no ASC, quarter ASC, id ASC')->fetchAll();
        Response::csv(
            'acadserv2027_budget_280k_' . date('Ymd') . '.csv',
            ['LineCode', 'ActivityNo', 'Quarter', 'ItemName', 'UnitQty', 'UnitPrice', 'UnitLabel', 'PlannedAmountTHB', 'DisbursedAmountTHB', 'Status'],
            array_map('array_values', $rows)
        );
    }
}
