"""Scientific Falsifiers & Automated Verification Suite (F1-F7) for AcadServ2027.

Runnable with zero third-party dependencies via:
    python3 -m unittest discover -s analytics_py/tests -v
and also compatible with pytest.
"""

from __future__ import annotations

import json
import math
import os
import subprocess
import sys
import unittest

_THIS_DIR = os.path.dirname(os.path.abspath(__file__))
_ROOT_DIR = os.path.dirname(os.path.dirname(_THIS_DIR))
if _ROOT_DIR not in sys.path:
    sys.path.insert(0, _ROOT_DIR)

from analytics_py.bionplus_qc import evaluate_bionplus_qc  # noqa: E402
from analytics_py.impact_engine import (  # noqa: E402
    calculate_carbon_reduction,
    calculate_gvh,
    calculate_sroi,
    calculate_vpd,
    compute_evidence_hash,
)
from analytics_py.nutrient_engine import recommend_nutrients  # noqa: E402
from analytics_py.stats_engine import (  # noqa: E402
    combined_rcbd_anova,
    pre_post_analysis,
    rcbd_anova,
)


class TestScientificFalsifiers(unittest.TestCase):
    """Layer 1 Scientific Grounding & Falsifiers (F1-F7) from docs/02."""

    # ------------------------------------------------------------------
    # F1: Nutrient Mass Balance & >= 25% Chemical N Reduction
    # ------------------------------------------------------------------
    def test_f1_nutrient_mass_balance_and_n_reduction(self) -> None:
        res = recommend_nutrients({
            "soil_avail_n": 55.0,
            "soil_ext_p": 35.0,
            "soil_exch_k": 100.0,
            "soil_om_pct": 2.2,
            "soil_ph": 5.8,
            "tree_age_years": 10,
            "phenological_stage": "S1_RECOVERY",
            "trees_per_rai": 20,
            "use_bionplus": True,
            "bio_mode": "consortium",
        })
        req = res["nutrient_demand_g_per_tree"]["recommended"]
        full = res["nutrient_demand_g_per_tree"]["full"]
        sup = res["recommendation"]["supplied_g_per_tree"]

        # Mass balance: supplied commercial blend must meet or exceed recommended NPK
        self.assertGreaterEqual(sup["N"], req["N"] - 1e-4)
        self.assertGreaterEqual(sup["P"], req["P"] - 1e-4)
        self.assertGreaterEqual(sup["K"], req["K"] - 1e-4)

        # >= 25% chemical N reduction
        self.assertLessEqual(req["N"], 0.75 * full["N"] + 1e-4)
        self.assertGreaterEqual(res["economics"]["n_reduction_pct"], 25.0)

    # ------------------------------------------------------------------
    # F2: N-Deficiency Floor Guardrail
    # ------------------------------------------------------------------
    def test_f2_n_deficiency_floor_guardrail(self) -> None:
        res = recommend_nutrients({
            "soil_avail_n": 15.0,  # Very low (< 20 mg/kg)
            "soil_ext_p": 30.0,
            "soil_exch_k": 90.0,
            "soil_om_pct": 1.2,
            "soil_ph": 5.6,
            "tree_age_years": 9,
            "phenological_stage": "S1_RECOVERY",
            "leaf_n_pct": 1.75,    # Deficient (< 2.0%)
            "use_bionplus": True,
        })
        self.assertTrue(res["n_deficiency_guard_triggered"])
        self.assertLessEqual(res["nutrient_demand_g_per_tree"]["eta_bio"]["N"], 0.15 + 1e-9)
        codes = {g["code"] for g in res["guardrails"]}
        self.assertIn("N_DEFICIENCY_FLOOR", codes)

    # ------------------------------------------------------------------
    # F3: Fertilizer Cost Conservation & >= 20% Cost Saving / Rai
    # ------------------------------------------------------------------
    def test_f3_fertilizer_cost_conservation(self) -> None:
        res = recommend_nutrients({
            "soil_avail_n": 50.0,
            "soil_ext_p": 30.0,
            "soil_exch_k": 100.0,
            "soil_om_pct": 2.0,
            "soil_ph": 5.8,
            "tree_age_years": 10,
            "phenological_stage": "S1_RECOVERY",
            "trees_per_rai": 20,
            "area_rai": 5.0,
            "use_bionplus": True,
        })
        econ = res["economics"]
        self.assertGreaterEqual(econ["cost_saving_pct"], 20.0)
        self.assertAlmostEqual(
            econ["cost_full_thb_per_rai"] - econ["cost_rec_thb_per_rai"],
            econ["cost_saving_thb_per_rai"],
            places=1,
        )
        self.assertAlmostEqual(
            econ["cost_saving_thb_per_rai"] * 5.0,
            econ["plot_total_saving_thb"],
            places=1,
        )

    # ------------------------------------------------------------------
    # F4: Bio-NPlus QC Gate Enforcement
    # ------------------------------------------------------------------
    def test_f4_bionplus_qc_gate_blocks_failed_batch(self) -> None:
        # Low CFU (< 1e8) or contaminated batch must block -25% N reduction
        res = recommend_nutrients({
            "soil_avail_n": 50.0,
            "soil_ext_p": 30.0,
            "soil_exch_k": 100.0,
            "soil_om_pct": 2.0,
            "soil_ph": 5.8,
            "tree_age_years": 10,
            "phenological_stage": "S1_RECOVERY",
            "use_bionplus": True,
            "batch_qc": {
                "qc_status": "quarantined",
                "cfu_per_ml": 5.0e7,
                "contamination_flag": True,
                "expiry_date": "2027-08-06",
            },
        })
        self.assertFalse(res["qc_gate_passed"])
        self.assertEqual(res["economics"]["n_reduction_pct"], 0.0)
        codes = {g["code"] for g in res["guardrails"]}
        self.assertIn("BIO_QC_GATE_BLOCKED", codes)

    # ------------------------------------------------------------------
    # F5: RCBD ANOVA & DMRT Reference Parity
    # ------------------------------------------------------------------
    def test_f5_rcbd_anova_and_dmrt_parity(self) -> None:
        # 4 Treatments (T1-T4) x 4 Blocks (B1-B4) - Soil Available N (mg/kg)
        matrix = [
            [32.0, 34.5, 31.0, 33.5],  # T1 Control
            [46.5, 48.0, 45.0, 47.5],  # T2 Bio-NPlus Consortium
            [43.0, 44.5, 42.0, 44.0],  # T3 PND2-3 Alone
            [41.5, 42.0, 40.5, 41.0],  # T4 DOA PGPR
        ]
        res = rcbd_anova(matrix, treatment_labels=["T1", "T2", "T3", "T4"])
        tbl = res["anova_table"]

        # Exact degrees of freedom
        self.assertEqual(tbl["treatment"]["df"], 3)
        self.assertEqual(tbl["block"]["df"], 3)
        self.assertEqual(tbl["error"]["df"], 9)
        self.assertEqual(tbl["total"]["df"], 15)

        # Exact SS additivity: SS_Total == SS_Trt + SS_Blk + SS_Err
        self.assertAlmostEqual(
            tbl["total"]["ss"],
            tbl["treatment"]["ss"] + tbl["block"]["ss"] + tbl["error"]["ss"],
            places=10,
        )

        # Significant F-test (p < 0.05) and T2/T3 significantly higher than T1 in DMRT
        self.assertTrue(res["significant"])
        self.assertLess(tbl["treatment"]["p_value"], 0.0001)
        dmrt_map = {g["treatment"]: g["dmrt_group"] for g in res["dmrt"]["groups"]}
        self.assertEqual(dmrt_map["T2"], "a")
        self.assertNotIn("a", dmrt_map["T1"])
        self.assertNotEqual(dmrt_map["T3"], dmrt_map["T1"])

    # ------------------------------------------------------------------
    # F6: SROI Dynamic Budget (280,000 THB) & GVH Boundary / Monotonicity
    # ------------------------------------------------------------------
    def test_f6_sroi_dynamic_budget_and_gvh_boundaries(self) -> None:
        # GVH deduplication & >= 15% increase across active communities
        gvh_records = [
            {"user_id": 1, "community_id": "BP_TRAT", "phase": "pre",  "total_score": 60.0},
            {"user_id": 1, "community_id": "BP_TRAT", "phase": "post", "total_score": 72.0},
            {"user_id": 1, "community_id": "BP_TRAT", "phase": "post", "total_score": 72.0},  # duplicate
            {"user_id": 2, "community_id": "CK_CHAN", "phase": "pre",  "total_score": 64.0},
            {"user_id": 2, "community_id": "CK_CHAN", "phase": "post", "total_score": 75.0},
        ]
        gvh = calculate_gvh(gvh_records, target_increase_pct=15.0)
        self.assertEqual(gvh["overall"]["n_paired_users"], 2)  # zero double-counting
        self.assertTrue(gvh["overall"]["kpi_passed"])
        self.assertGreaterEqual(gvh["overall"]["increase_pct"], 15.0)

        # Dynamic budget denominator = 280,000 THB (Act 1-5 active + 1 soft-deleted row ignored)
        budget_rows = [
            {"activity": 1, "planned_amount": 40_000.0, "disbursed_amount": 40_000.0, "is_active": True,  "deleted_at": None},
            {"activity": 2, "planned_amount": 80_000.0, "disbursed_amount": 80_000.0, "is_active": True,  "deleted_at": None},
            {"activity": 3, "planned_amount": 70_000.0, "disbursed_amount": 70_000.0, "is_active": True,  "deleted_at": None},
            {"activity": 4, "planned_amount": 62_000.0, "disbursed_amount": 62_000.0, "is_active": True,  "deleted_at": None},
            {"activity": 5, "planned_amount": 28_000.0, "disbursed_amount": 28_000.0, "is_active": True,  "deleted_at": None},
            {"activity": 9, "planned_amount": 20_000.0, "disbursed_amount": 0.0,      "is_active": False, "deleted_at": "2026-12-08"},
        ]
        fert_rows = [
            {
                "area_rai": 300.0,
                "baseline_cost_per_rai": 6000.0,
                "actual_cost_per_rai": 4200.0,
                "evidence_hash": compute_evidence_hash("receipt-001"),
            }
        ]
        bio_rows = [
            {"volume_liters": 600.0, "market_price_per_liter": 250.0, "production_cost_per_liter": 50.0, "qc_status": "passed"},
            {"volume_liters": 999.0, "market_price_per_liter": 250.0, "production_cost_per_liter": 50.0, "qc_status": "failed"},  # ignored!
        ]

        sroi_base = calculate_sroi(budget_rows, fert_rows, bio_rows, deadweight_pct=10.0, attribution_pct=15.0)
        self.assertAlmostEqual(sroi_base["budget_denominator"]["planned_budget_thb"], 280_000.0, places=2)
        self.assertEqual(sroi_base["outcomes_thb"]["passed_bio_batch_count"], 1)  # failed batch excluded
        self.assertTrue(sroi_base["kpi_passed"])
        self.assertGreaterEqual(sroi_base["sroi_ratio"], 1.50)

        # Monotonicity against stricter DW/AT
        sroi_strict = calculate_sroi(budget_rows, fert_rows, bio_rows, deadweight_pct=20.0, attribution_pct=20.0)
        self.assertLess(sroi_strict["sroi_ratio"], sroi_base["sroi_ratio"])

        # Inverse response when budget is edited dynamically in Admin CMS (+20,000 THB)
        edited_budget = list(budget_rows) + [
            {"activity": 6, "planned_amount": 20_000.0, "disbursed_amount": 0.0, "is_active": True, "deleted_at": None}
        ]
        sroi_edited = calculate_sroi(edited_budget, fert_rows, bio_rows, deadweight_pct=10.0, attribution_pct=15.0)
        self.assertAlmostEqual(sroi_edited["budget_denominator"]["planned_budget_thb"], 300_000.0, places=2)
        self.assertLess(sroi_edited["sroi_ratio"], sroi_base["sroi_ratio"])

    # ------------------------------------------------------------------
    # F7: Dynamic Multi-Community (K >= 3) & Pre/Post-Test Parity
    # ------------------------------------------------------------------
    def test_f7_dynamic_multi_community_and_prepost_parity(self) -> None:
        # Combined RCBD ANOVA across 3 active communities (2 baseline + 1 added via Admin CMS)
        sites = {
            "BP_TRAT": [
                [32.0, 34.5, 31.0, 33.5],
                [46.5, 48.0, 45.0, 47.5],
                [43.0, 44.5, 42.0, 44.0],
                [41.5, 42.0, 40.5, 41.0],
            ],
            "CK_CHAN": [
                [30.0, 32.0, 29.5, 31.5],
                [45.0, 46.5, 44.0, 46.0],
                [42.0, 43.0, 41.0, 42.5],
                [40.0, 41.0, 39.5, 40.5],
            ],
            "NEW_COMM_3": [
                [31.0, 33.0, 30.5, 32.5],
                [47.0, 48.5, 46.0, 47.5],
                [43.5, 44.0, 42.5, 43.5],
                [41.0, 41.5, 40.0, 41.0],
            ],
        }
        comb = combined_rcbd_anova(sites, treatment_labels=["T1", "T2", "T3", "T4"])
        self.assertEqual(comb["n_communities"], 3)
        self.assertTrue(comb["significant"])
        tbl = comb["anova_table"]
        self.assertEqual(tbl["location"]["df"], 2)
        self.assertEqual(tbl["treatment"]["df"], 3)
        self.assertEqual(tbl["location_x_treatment"]["df"], 6)
        self.assertAlmostEqual(
            tbl["total"]["ss"],
            tbl["location"]["ss"]
            + tbl["block_within_location"]["ss"]
            + tbl["treatment"]["ss"]
            + tbl["location_x_treatment"]["ss"]
            + tbl["error"]["ss"],
            places=10,
        )

        # Pre/Post-test stratified across 3 communities with duplicate user_id removed
        records = [
            {"user_id": 1, "community_id": "BP_TRAT",    "target_group_id": "FARMER", "pre_score": 55.0, "post_score": 88.0},
            {"user_id": 1, "community_id": "BP_TRAT",    "target_group_id": "CE",     "pre_score": 55.0, "post_score": 88.0},  # dup!
            {"user_id": 2, "community_id": "BP_TRAT",    "target_group_id": "FARMER", "pre_score": 60.0, "post_score": 90.0},
            {"user_id": 3, "community_id": "CK_CHAN",    "target_group_id": "FARMER", "pre_score": 50.0, "post_score": 86.0},
            {"user_id": 4, "community_id": "CK_CHAN",    "target_group_id": "FARMER", "pre_score": 58.0, "post_score": 92.0},
            {"user_id": 5, "community_id": "NEW_COMM_3", "target_group_id": "FARMER", "pre_score": 52.0, "post_score": 87.0},
        ]
        pp = pre_post_analysis(records, pass_threshold=85.0)
        self.assertEqual(pp["duplicates_removed"], 1)
        self.assertEqual(pp["n_active_communities"], 3)
        self.assertEqual(pp["overall"]["n_unique_users"], 5)
        self.assertTrue(pp["overall"]["kpi_passed"])
        self.assertLess(pp["overall"]["p_value"], 0.001)
        self.assertGreaterEqual(pp["overall"]["hake_normalized_gain"], 0.70)

    # ------------------------------------------------------------------
    # Supplementary: IPCC Tier 1 Carbon Footprint & CLI End-to-End Smoke
    # ------------------------------------------------------------------
    def test_supplementary_carbon_and_vpd(self) -> None:
        c = calculate_carbon_reduction(100.0)
        # Direct+Indirect (5.89446) + Upstream (3.30) = 9.19446 kg CO2e / kg N
        self.assertAlmostEqual(c["effective_factor_kg_co2e_per_kg_n"], 9.1945, places=3)
        self.assertAlmostEqual(c["total_avoided_co2e_kg"], 919.446, places=2)

        vpd = calculate_vpd(32.0, 65.0)
        self.assertGreater(vpd["vpd_kpa"], 1.0)
        self.assertLess(vpd["vpd_kpa"], 2.5)

    def test_cli_recommend_roundtrip(self) -> None:
        cli_path = os.path.join(_ROOT_DIR, "analytics_py", "cli.py")
        payload = json.dumps({
            "soil_avail_n": 48.0,
            "soil_ext_p": 28.0,
            "soil_exch_k": 95.0,
            "soil_om_pct": 1.8,
            "soil_ph": 5.2,
            "tree_age_years": 9,
            "phenological_stage": "S2_LEAF_FLUSH",
            "use_bionplus": True,
        })
        proc = subprocess.run(
            [sys.executable, cli_path, "recommend"],
            input=payload,
            text=True,
            capture_output=True,
            check=True,
        )
        out = json.loads(proc.stdout)
        self.assertTrue(out["ok"])
        self.assertGreaterEqual(out["data"]["economics"]["n_reduction_pct"], 25.0)
        self.assertGreater(out["data"]["soil_amendments"]["dolomite_kg_per_tree_year"], 0.0)

    # ------------------------------------------------------------------
    # Sprint 2 — F4 Bio-NPlus Lab & Community Enterprise QC Evaluator
    # ------------------------------------------------------------------
    def test_f4_bionplus_qc_pass_quarantine_fail_and_cli(self) -> None:
        # 1) PASS case: meets all 5 F4 thresholds -> unlocks QR
        passed = evaluate_bionplus_qc({
            "cfu_per_ml": 2.4e8,
            "ammonium_mg_l": 24.5,
            "is_contamination_free": True,
            "ph_value": 6.8,
            "shelf_life_days": 90,
            "strain_formula": "PND2-3+SND3-3",
        })
        self.assertEqual(passed["qc_status"], "passed")
        self.assertTrue(passed["qr_unlocked"])
        self.assertEqual(passed["reasons"], [])

        # 2) QUARANTINED case: clean, but low CFU (< 1e8) -> QR locked
        quarantined = evaluate_bionplus_qc({
            "cfu_per_ml": 4.5e7,
            "ammonium_mg_l": 18.0,
            "is_contamination_free": True,
            "ph_value": 6.5,
            "shelf_life_days": 90,
        })
        self.assertEqual(quarantined["qc_status"], "quarantined")
        self.assertFalse(quarantined["qr_unlocked"])
        self.assertFalse(quarantined["checks"]["cfu_ok"])
        self.assertGreaterEqual(len(quarantined["reasons"]), 1)

        # 3) QUARANTINED case: out-of-range pH or short shelf-life -> QR locked
        bad_ph = evaluate_bionplus_qc({
            "cfu_per_ml": 1.5e8,
            "ammonium_mg_l": 16.0,
            "is_contamination_free": True,
            "ph_value": 5.2,
            "shelf_life_days": 60,
        })
        self.assertEqual(bad_ph["qc_status"], "quarantined")
        self.assertFalse(bad_ph["qr_unlocked"])
        self.assertFalse(bad_ph["checks"]["ph_ok"])
        self.assertFalse(bad_ph["checks"]["shelf_life_ok"])

        # 4) FAILED case: contamination detected even if CFU/NH4+ high -> immediate 'failed'
        failed = evaluate_bionplus_qc({
            "cfu_per_ml": 3.0e8,
            "ammonium_mg_l": 25.0,
            "is_contamination_free": False,
            "ph_value": 6.8,
            "shelf_life_days": 120,
        })
        self.assertEqual(failed["qc_status"], "failed")
        self.assertFalse(failed["qr_unlocked"])
        self.assertFalse(failed["checks"]["contamination_free_ok"])

        # 5) CLI `qc` roundtrip test
        cli_path = os.path.join(_ROOT_DIR, "analytics_py", "cli.py")
        payload = json.dumps({
            "cfu_per_ml": 1.8e8,
            "ammonium_mg_l": 21.0,
            "is_contamination_free": True,
            "ph_value": 6.9,
            "shelf_life_days": 90,
        })
        proc = subprocess.run(
            [sys.executable, cli_path, "qc"],
            input=payload,
            text=True,
            capture_output=True,
            check=True,
        )
        out = json.loads(proc.stdout)
        self.assertTrue(out["ok"])
        self.assertEqual(out["data"]["qc_status"], "passed")
        self.assertTrue(out["data"]["qr_unlocked"])

    # ------------------------------------------------------------------
    # Sprint 3 — Combined 2-Site RCBD ANOVA + DMRT CLI Observations Roundtrip
    # ------------------------------------------------------------------
    def test_sprint3_combined_rcbd_observations_cli_roundtrip(self) -> None:
        cli_path = os.path.join(_ROOT_DIR, "analytics_py", "cli.py")
        site_data = {
            "BP_TRAT": {
                "T1": [31.5, 33.0, 30.8, 32.2],
                "T2": [46.8, 48.2, 45.5, 47.1],
                "T3": [43.2, 44.6, 42.1, 43.8],
                "T4": [41.0, 41.8, 40.2, 41.2],
            },
            "CK_CHAN": {
                "T1": [30.2, 31.8, 29.6, 31.0],
                "T2": [45.4, 46.9, 44.3, 45.8],
                "T3": [42.0, 43.1, 41.2, 42.6],
                "T4": [39.8, 40.9, 39.2, 40.3],
            },
        }
        observations = []
        for site, trts in site_data.items():
            for trt, vals in trts.items():
                for blk_idx, val in enumerate(vals, start=1):
                    observations.append({
                        "site": site,
                        "block": blk_idx,
                        "treatment": trt,
                        "value": val,
                        "n_deficiency_symptom": 0,
                    })

        payload = json.dumps({
            "mode": "combined",
            "metric": "soil_avail_n",
            "week_no": 16,
            "observations": observations,
        })
        proc = subprocess.run(
            [sys.executable, cli_path, "anova"],
            input=payload,
            text=True,
            capture_output=True,
            check=True,
        )
        out = json.loads(proc.stdout)
        self.assertTrue(out["ok"])
        d = out["data"]
        self.assertEqual(d["analysis_mode"], "combined")
        self.assertEqual(d["metric"], "soil_avail_n")
        self.assertEqual(d["week_no"], 16)
        self.assertTrue(d["significant_005"])
        self.assertLess(d["p_value"], 0.0001)
        self.assertTrue(d["hypothesis_t2_gt_t1"])
        self.assertEqual(d["n_deficiency_count"], 0)
        self.assertEqual(len(d["treatment_means"]), 4)
        by_t = {x["treatment"]: x for x in d["treatment_means"]}
        self.assertEqual(by_t["T2"]["dmrt_group"], "a")
        self.assertNotIn("a", by_t["T1"]["dmrt_group"])
        self.assertIn("T2", d["summary_th"])

    # ------------------------------------------------------------------
    # Sprint 4 — Pre/Post-Test Paired t-test & Hake's <g> CLI Roundtrip
    # ------------------------------------------------------------------
    def test_sprint4_prepost_cli_roundtrip(self) -> None:
        cli_path = os.path.join(_ROOT_DIR, "analytics_py", "cli.py")
        records = [
            {"user_id": 101, "pre": 50.0, "post": 90.0},
            {"user_id": 101, "pre": 50.0, "post": 90.0},  # duplicate must be removed
            {"user_id": 102, "pre": 60.0, "post": 90.0},
            {"user_id": 103, "pre": 50.0, "post": 80.0},
            {"user_id": 104, "pre": 40.0, "post": 90.0},
            {"user_id": 105, "pre": 60.0, "post": 100.0},
            {"user_id": 106, "pre": 55.0, "post": 85.0},
            {"user_id": 107, "pre": 50.0, "post": 90.0},
            {"user_id": 108, "pre": 65.0, "post": 95.0},
            {"user_id": 109, "pre": 45.0, "post": 80.0},
            {"user_id": 110, "pre": 60.0, "post": 90.0},
        ]
        payload = json.dumps({
            "records": records,
            "pass_threshold_pct": 80.0,
            "kpi_target_pct": 85.0,
        })
        proc = subprocess.run(
            [sys.executable, cli_path, "prepost"],
            input=payload,
            text=True,
            capture_output=True,
            check=True,
        )
        out = json.loads(proc.stdout)
        self.assertTrue(out["ok"])
        d = out["data"]
        self.assertEqual(d["n_paired"], 10)
        self.assertEqual(d["duplicates_removed"], 1)
        self.assertGreater(d["mean_post"], d["mean_pre"])
        self.assertGreater(d["hake_g"], 0.70)
        self.assertTrue(d["significant_005"])
        self.assertLess(d["p_value"], 0.0001)
        self.assertEqual(d["bcg_pass_count"], 10)
        self.assertEqual(d["bcg_pass_rate_pct"], 100.0)
        self.assertTrue(d["meets_85_kpi"])
        self.assertIn("Hake", d["summary_th"])

    # ------------------------------------------------------------------
    # Sprint 5 — Executive Impact (GVH + Live-Budget SROI + Carbon) CLI Roundtrip
    # ------------------------------------------------------------------
    def test_sprint5_impact_cli_roundtrip(self) -> None:
        cli_path = os.path.join(_ROOT_DIR, "analytics_py", "cli.py")
        budget_items = [
            {"planned_amount": 40_000.0, "is_active": True,  "deleted_at": None},
            {"planned_amount": 80_000.0, "is_active": True,  "deleted_at": None},
            {"planned_amount": 70_000.0, "is_active": True,  "deleted_at": None},
            {"planned_amount": 62_000.0, "is_active": True,  "deleted_at": None},
            {"planned_amount": 28_000.0, "is_active": True,  "deleted_at": None},
            {"planned_amount": 20_000.0, "is_active": False, "deleted_at": "2026-12-08"},
        ]
        gvh_records = [
            {"respondent_code": "BP-01", "community_id": 1, "community_name": "บ้านบ่อพลอย", "phase": "pre",  "total_score": 60.0},
            {"respondent_code": "BP-01", "community_id": 1, "community_name": "บ้านบ่อพลอย", "phase": "post", "total_score": 72.0},
            {"respondent_code": "BP-02", "community_id": 1, "community_name": "บ้านบ่อพลอย", "phase": "pre",  "total_score": 62.0},
            {"respondent_code": "BP-02", "community_id": 1, "community_name": "บ้านบ่อพลอย", "phase": "post", "total_score": 74.0},
            {"respondent_code": "CK-01", "community_id": 2, "community_name": "บ้านช้างข้าม", "phase": "pre",  "total_score": 58.0},
            {"respondent_code": "CK-01", "community_id": 2, "community_name": "บ้านช้างข้าม", "phase": "post", "total_score": 70.0},
            {"respondent_code": "CK-02", "community_id": 2, "community_name": "บ้านช้างข้าม", "phase": "pre",  "total_score": 64.0},
            {"respondent_code": "CK-02", "community_id": 2, "community_name": "บ้านช้างข้าม", "phase": "post", "total_score": 76.0},
        ]
        sroi_records = [
            {
                "benefit_category": "chem_fert_saving",
                "gross_amount_thb": 540_000.0,
                "deadweight_pct": 10.0,
                "attribution_pct": 15.0,
                "displacement_pct": 0.0,
                "dropoff_pct": 20.0,
                "discount_rate_pct": 3.5,
                "evidence_ref": "RCPT-BATCH-01",
            },
            {
                "benefit_category": "enterprise_starter_value",
                "gross_amount_thb": 150_000.0,
                "deadweight_pct": 10.0,
                "attribution_pct": 15.0,
                "displacement_pct": 0.0,
                "dropoff_pct": 20.0,
                "discount_rate_pct": 3.5,
                "evidence_ref": "BNP-CE-01",
            },
        ]
        payload = json.dumps({
            "budget_items": budget_items,
            "gvh_records": gvh_records,
            "sroi_records": sroi_records,
            "n_saved_kg": 250.0,
        })
        proc = subprocess.run(
            [sys.executable, cli_path, "impact"],
            input=payload,
            text=True,
            capture_output=True,
            check=True,
        )
        out = json.loads(proc.stdout)
        self.assertTrue(out["ok"])
        d = out["data"]

        # GVH checks
        self.assertEqual(d["gvh"]["n_paired"], 4)
        self.assertTrue(d["gvh"]["meets_15_kpi"])
        self.assertGreaterEqual(d["gvh"]["pct_increase"], 15.0)
        self.assertEqual(len(d["gvh"]["by_community"]), 2)

        # Live-budget SROI checks (280,000 THB active)
        self.assertAlmostEqual(d["sroi"]["total_investment_thb"], 280_000.0, places=2)
        self.assertTrue(d["sroi"]["meets_15x_kpi"])
        self.assertGreaterEqual(d["sroi"]["sroi_ratio"], 1.50)
        self.assertEqual(len(d["sroi"]["evidence_hash"]), 64)
        self.assertAlmostEqual(d["sroi"]["breakdown"]["chem_fert_saving_thb"], 540_000.0, places=2)
        self.assertAlmostEqual(d["sroi"]["breakdown"]["enterprise_starter_value_thb"], 150_000.0, places=2)

        # Carbon supplementary checks
        self.assertEqual(d["carbon_supplementary"]["n_saved_kg"], 250.0)
        self.assertGreater(d["carbon_supplementary"]["co2e_saved_kg"], 2200.0)
        self.assertGreater(d["carbon_supplementary"]["co2e_saved_tons"], 2.2)

        # Verify dynamic budget change immediately updates SROI inversely
        payload_edited = json.dumps({
            "budget_items": budget_items + [{"planned_amount": 20_000.0, "is_active": True, "deleted_at": None}],
            "gvh_records": gvh_records,
            "sroi_records": sroi_records,
            "n_saved_kg": 250.0,
        })
        proc2 = subprocess.run(
            [sys.executable, cli_path, "impact"],
            input=payload_edited,
            text=True,
            capture_output=True,
            check=True,
        )
        out2 = json.loads(proc2.stdout)
        self.assertAlmostEqual(out2["data"]["sroi"]["total_investment_thb"], 300_000.0, places=2)
        self.assertLess(out2["data"]["sroi"]["sroi_ratio"], d["sroi"]["sroi_ratio"])


if __name__ == "__main__":
    unittest.main()
