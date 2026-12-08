"""AI Site-Specific Nutrient Recommendation Engine (Hybrid Rule-Based + Constrained ML).

Implements Section 1 of docs/02-ai-engine-and-scientific-specs.md for Eastern Thailand
durian orchards paired with RBRU Bio-NPlus (Pseudomonas vlassakiae PND2-3 +
Alcaligenes nematophilus SND3-3). Pure Python stdlib only.
"""

from __future__ import annotations

import datetime
from typing import Any, Dict, List, Optional, Tuple


# Eastern Thailand Durian Phenological Stage Base Demand (g pure nutrient / tree / application at k_age = 1.0)
PHENOLOGY_DEMAND: Dict[str, Dict[str, Any]] = {
    "S1_RECOVERY": {
        "name_th": "ฟื้นฟูต้นหลังเก็บเกี่ยว (แตกใบอ่อนชุดที่ 1)",
        "N": 450.0,
        "P": 150.0,
        "K": 150.0,
        "primary_formula": "15-15-15 + 46-0-0",
    },
    "S2_LEAF_FLUSH": {
        "name_th": "สะสมอาหารสร้างใบอ่อนชุดที่ 2–3",
        "N": 360.0,
        "P": 180.0,
        "K": 180.0,
        "primary_formula": "15-15-15 + 46-0-0",
    },
    "S3_PRE_FLOWER": {
        "name_th": "สะสมอาหารเตรียมออกดอก (ชะลอ N เพิ่ม P, K)",
        "N": 120.0,
        "P": 360.0,
        "K": 360.0,
        "primary_formula": "8-24-24",
    },
    "S4_FLOWER_SET": {
        "name_th": "ระยะดอกบานถึงติดผลอ่อน (หางแย้–ไข่ไก่)",
        "N": 150.0,
        "P": 150.0,
        "K": 150.0,
        "primary_formula": "15-15-15",
    },
    "S5_FRUIT_DEV": {
        "name_th": "ระยะขยายขนาดผลและพัฒนาเนื้อ",
        "N": 240.0,
        "P": 240.0,
        "K": 480.0,
        "primary_formula": "12-12-17 / 15-15-15 + 0-0-50",
    },
    "S6_MATURITY": {
        "name_th": "ระยะก่อนเก็บเกี่ยว (เพิ่มความหวาน–คุณภาพเนื้อ)",
        "N": 60.0,
        "P": 60.0,
        "K": 300.0,
        "primary_formula": "15-15-15 + 0-0-50",
    },
}

# Bio-NPlus Substitution Coefficients (eta_bio_X)
BIO_SUBSTITUTION: Dict[str, Dict[str, float]] = {
    "consortium": {"N": 0.25, "P": 0.20, "K": 0.15},     # T2: PND2-3 + SND3-3 (Primary)
    "pnd2_3_single": {"N": 0.25, "P": 0.20, "K": 0.15},  # T3: PND2-3 alone (Alternative)
    "none": {"N": 0.00, "P": 0.00, "K": 0.00},           # T1: Control
}

# Standard Thai Commercial Fertilizers (grade % and typical Eastern Thailand price THB/kg)
FERTILIZER_CATALOG: Dict[str, Dict[str, float]] = {
    "15-15-15": {"N": 15.0, "P": 15.0, "K": 15.0, "price_thb_kg": 24.0},
    "46-0-0":   {"N": 46.0, "P": 0.0,  "K": 0.0,  "price_thb_kg": 18.0},
    "8-24-24":  {"N": 8.0,  "P": 24.0, "K": 24.0, "price_thb_kg": 28.0},
    "0-46-0":   {"N": 0.0,  "P": 46.0, "K": 0.0,  "price_thb_kg": 22.0},
    "0-0-50":   {"N": 0.0,  "P": 0.0,  "K": 50.0, "price_thb_kg": 26.0},
}

SOIL_TEXTURE_BETA: Dict[str, float] = {
    "sandy": 1.5,
    "loam": 2.5,
    "clay": 3.5,
    "clay_loam": 3.5,
}


def classify_soil_level(value: float, thresholds: Tuple[float, float, float, float]) -> Tuple[str, float]:
    """Classify soil nutrient into 5 levels and return (level_label, f_soil_multiplier)."""
    t1, t2, t3, t4 = thresholds
    if value < t1:
        return "very_low", 1.20
    if value <= t2:
        return "low", 1.10
    if value <= t3:
        return "medium", 1.00
    if value <= t4:
        return "high", 0.80
    return "very_high", 0.60


def canopy_age_factor(age_years: float) -> float:
    """Compute k_age(A) canopy size multiplier for durian tree age A (years)."""
    a = max(1.0, float(age_years))
    if a < 5.0:
        return 0.15 + 0.08 * a
    if a < 8.0:
        return 0.55 + 0.1125 * (a - 4.0)
    if a <= 15.0:
        return 1.00
    return min(1.25, 1.00 + 0.025 * (a - 15.0))


def _solve_least_cost_blend(
    req_n: float,
    req_p: float,
    req_k: float,
    stage: str,
) -> Dict[str, Any]:
    """Solve non-negative fertilizer blend (kg/tree) meeting >= req_N, req_P, req_K.

    Uses exact closed-form base compound + straight nutrient top-up so that every
    nutrient mass balance constraint sum(10 * g_mX * w_m) >= R_X holds strictly.
    """
    candidates: List[Dict[str, float]] = []

    # Candidate A: 15-15-15 compound + straight 46-0-0 / 0-46-0 / 0-0-50
    w_15 = min(req_n / 150.0, req_p / 150.0, req_k / 150.0) if min(req_n, req_p, req_k) > 0 else 0.0
    rem_n = max(0.0, req_n - 150.0 * w_15)
    rem_p = max(0.0, req_p - 150.0 * w_15)
    rem_k = max(0.0, req_k - 150.0 * w_15)
    candidates.append({
        "15-15-15": w_15,
        "46-0-0": rem_n / 460.0,
        "0-46-0": rem_p / 460.0,
        "0-0-50": rem_k / 500.0,
    })

    # Candidate B: 8-24-24 compound (optimal for S3_PRE_FLOWER) + straight top-ups
    w_824 = min(req_n / 80.0, req_p / 240.0, req_k / 240.0) if min(req_n, req_p, req_k) > 0 else 0.0
    rem_n_b = max(0.0, req_n - 80.0 * w_824)
    rem_p_b = max(0.0, req_p - 240.0 * w_824)
    rem_k_b = max(0.0, req_k - 240.0 * w_824)
    candidates.append({
        "8-24-24": w_824,
        "46-0-0": rem_n_b / 460.0,
        "0-46-0": rem_p_b / 460.0,
        "0-0-50": rem_k_b / 500.0,
    })

    # Candidate C: Pure straight fertilizers (46-0-0, 0-46-0, 0-0-50)
    candidates.append({
        "46-0-0": req_n / 460.0,
        "0-46-0": req_p / 460.0,
        "0-0-50": req_k / 500.0,
    })

    def blend_cost(blend: Dict[str, float]) -> float:
        return sum(w * FERTILIZER_CATALOG[name]["price_thb_kg"] for name, w in blend.items())

    # Prefer compound blend (A or B) unless straight is significantly cheaper; pick minimum cost
    best = min(candidates, key=blend_cost)
    cleaned = {k: round(v, 4) for k, v in best.items() if v > 1e-6}
    # Compute exact supplied nutrients and exact cost from unrounded weights for conservation
    supplied_n = sum(10.0 * FERTILIZER_CATALOG[k]["N"] * v for k, v in best.items())
    supplied_p = sum(10.0 * FERTILIZER_CATALOG[k]["P"] * v for k, v in best.items())
    supplied_k = sum(10.0 * FERTILIZER_CATALOG[k]["K"] * v for k, v in best.items())
    total_kg_tree = sum(best.values())
    cost_thb_tree = blend_cost(best)

    return {
        "blend_kg_per_tree": cleaned,
        "raw_weights_kg_per_tree": best,
        "total_kg_per_tree": round(total_kg_tree, 4),
        "cost_thb_per_tree": cost_thb_tree,
        "supplied_g_per_tree": {
            "N": round(supplied_n, 4),
            "P": round(supplied_p, 4),
            "K": round(supplied_k, 4),
        },
        "stage_hint": stage,
    }


def _ml_residual_correction(
    soil_om_pct: float,
    soil_ph: float,
    delta_override: Optional[Dict[str, float]] = None,
) -> Dict[str, float]:
    """Layer 2: Constrained ML residual correction capped strictly to [-0.10, +0.10]."""
    if delta_override:
        return {
            k: max(-0.10, min(0.10, float(delta_override.get(k, 0.0))))
            for k in ("N", "P", "K")
        }
    # Lightweight agronomic residual calibration prior to >=48 RCBD samples:
    # Low OM slightly reduces N mineralization; acidic soil (<5.5) reduces P availability.
    d_n = 0.03 if soil_om_pct < 1.5 else (-0.02 if soil_om_pct > 3.5 else 0.0)
    d_p = 0.04 if soil_ph < 5.5 else 0.0
    d_k = 0.0
    return {
        "N": max(-0.10, min(0.10, d_n)),
        "P": max(-0.10, min(0.10, d_p)),
        "K": max(-0.10, min(0.10, d_k)),
    }


def recommend_nutrients(payload: Dict[str, Any]) -> Dict[str, Any]:
    """Compute site-specific chemical fertilizer recommendation paired with RBRU Bio-NPlus."""
    soil_n = float(payload.get("soil_avail_n", 50.0))
    soil_p = float(payload.get("soil_ext_p", 30.0))
    soil_k = float(payload.get("soil_exch_k", 100.0))
    soil_om = float(payload.get("soil_om_pct", 2.0))
    soil_ph = float(payload.get("soil_ph", 5.8))
    tree_age = float(payload.get("tree_age_years", 10.0))
    stage = str(payload.get("phenological_stage", "S1_RECOVERY")).upper()
    if stage not in PHENOLOGY_DEMAND:
        raise ValueError(
            f"Invalid phenological_stage '{stage}'. Must be one of {list(PHENOLOGY_DEMAND.keys())}."
        )

    trees_per_rai = float(payload.get("trees_per_rai", 20.0))
    area_rai = float(payload.get("area_rai", 1.0))
    soil_texture = str(payload.get("soil_texture", "loam")).lower()
    use_bionplus = bool(payload.get("use_bionplus", True))
    bio_mode = str(payload.get("bio_mode", "consortium" if use_bionplus else "none")).lower()
    if not use_bionplus:
        bio_mode = "none"
    if bio_mode not in BIO_SUBSTITUTION:
        bio_mode = "consortium"

    leaf_n_pct = payload.get("leaf_n_pct")
    if leaf_n_pct is not None:
        leaf_n_pct = float(leaf_n_pct)
    n_deficiency_symptom = bool(payload.get("n_deficiency_symptom", False))

    # Optional Bio-NPlus batch QC metadata for Guardrail #3
    batch_qc = payload.get("batch_qc")  # e.g. {"qc_status": "passed", "cfu_per_ml": 2e8, "contamination_flag": False, "expiry_date": "2027-08-06"}
    sample_age_months = float(payload.get("soil_sample_age_months", 0.0))
    bio_cost_per_rai = float(payload.get("bio_cost_thb_per_rai", 45.0 if use_bionplus else 0.0))

    # Layer 1: Soil fertility thresholds & canopy age factor
    n_lvl, f_n = classify_soil_level(soil_n, (20.0, 40.0, 80.0, 120.0))
    p_lvl, f_p = classify_soil_level(soil_p, (10.0, 25.0, 45.0, 75.0))
    k_lvl, f_k = classify_soil_level(soil_k, (40.0, 80.0, 120.0, 180.0))
    k_age = canopy_age_factor(tree_age)
    d0 = PHENOLOGY_DEMAND[stage]

    # Layer 2: Constrained ML residual calibration
    delta_ml = _ml_residual_correction(soil_om, soil_ph, payload.get("delta_ml_override"))

    r_full = {
        "N": d0["N"] * k_age * f_n * (1.0 + delta_ml["N"]),
        "P": d0["P"] * k_age * f_p * (1.0 + delta_ml["P"]),
        "K": d0["K"] * k_age * f_k * (1.0 + delta_ml["K"]),
    }

    # Layer 3: Bio-NPlus substitution & 4 Safety Guardrails
    eta = dict(BIO_SUBSTITUTION[bio_mode])
    guardrails: List[Dict[str, str]] = []
    confidence = 0.95
    qc_gate_passed = True

    # Guardrail 3: Bio-NPlus QC Gate
    if use_bionplus and batch_qc is not None:
        qc_status = str(batch_qc.get("qc_status", "passed")).lower()
        cfu = float(batch_qc.get("cfu_per_ml", 1e8))
        contaminated = bool(batch_qc.get("contamination_flag", False))
        expired = False
        exp_str = batch_qc.get("expiry_date")
        if exp_str:
            try:
                exp_date = datetime.date.fromisoformat(str(exp_str))
                expired = exp_date < datetime.date.today()
            except ValueError:
                expired = False

        if qc_status != "passed" or cfu < 1e8 or contaminated or expired:
            qc_gate_passed = False
            eta = {"N": 0.0, "P": 0.0, "K": 0.0}
            confidence -= 0.30
            guardrails.append({
                "code": "BIO_QC_GATE_BLOCKED",
                "severity": "critical",
                "message_th": "ระงับการลดปุ๋ยเคมี 25% เนื่องจากรุ่นปุ๋ยชีวภาพ RBRU Bio-NPlus ไม่ผ่านเกณฑ์ QC (CFU < 10^8, พบปนเปื้อน, สถานะไม่เป็น passed หรือหมดอายุ)",
            })

    # Guardrail 1: N-Deficiency Floor
    n_deficiency_guard_triggered = False
    if use_bionplus and qc_gate_passed:
        if (soil_n < 20.0 and ((leaf_n_pct is not None and leaf_n_pct < 2.0) or n_deficiency_symptom)):
            n_deficiency_guard_triggered = True
            eta["N"] = min(eta["N"], 0.15)
            confidence -= 0.10
            guardrails.append({
                "code": "N_DEFICIENCY_FLOOR",
                "severity": "warning",
                "message_th": "ตรวจพบดินมี N ต่ำมาก (<20 mg/kg) ร่วมกับภาวะใบขาด N (Leaf N < 2.0%) ระบบจำกัดการลด N เคมีไว้ที่ 15% ชั่วคราวและแนะนำให้เสริมปุ๋ยหมักพร้อมตรวจซ้ำใน 4 สัปดาห์",
            })

    # Guardrail 2: Acid-Shock Alert
    if soil_ph < 4.5:
        confidence -= 0.10
        guardrails.append({
            "code": "ACID_SHOCK_ALERT",
            "severity": "critical",
            "message_th": "ดินเป็นกรดจัดมาก (pH < 4.5) ต้องปรับสภาพดินด้วยปูนโดโลไมต์ก่อนราด RBRU Bio-NPlus อย่างน้อย 7–14 วัน เพื่อให้แบคทีเรียตรึงไนโตรเจนรอดชีวิตเต็มที่",
        })
    elif soil_ph < 5.5:
        guardrails.append({
            "code": "ACID_SOIL_ADVISORY",
            "severity": "info",
            "message_th": "ดินเป็นกรด (pH < 5.5) แนะนำใส่ปูนโดโลไมต์ปรับ pH สู่ช่วงเหมาะสม 5.5–6.5 ห่างจากการใส่ Bio-NPlus อย่างน้อย 7 วัน",
        })

    # Guardrail 4: Data Freshness Penalty
    if sample_age_months > 12.0:
        confidence -= 0.25
        guardrails.append({
            "code": "STALE_SOIL_DATA",
            "severity": "warning",
            "message_th": "ผลวิเคราะห์ดินมีอายุเกิน 12 เดือน ความเชื่อมั่นลดลง แนะนำเก็บตัวอย่างดินวิเคราะห์ใหม่",
        })

    confidence = round(max(0.10, min(1.0, confidence)), 2)

    r_rec = {
        "N": r_full["N"] * (1.0 - eta["N"]),
        "P": r_full["P"] * (1.0 - eta["P"]),
        "K": r_full["K"] * (1.0 - eta["K"]),
    }

    # Solve full vs recommended commercial fertilizer blends
    full_blend = _solve_least_cost_blend(r_full["N"], r_full["P"], r_full["K"], stage)
    rec_blend = _solve_least_cost_blend(r_rec["N"], r_rec["P"], r_rec["K"], stage)

    cost_full_rai = trees_per_rai * full_blend["cost_thb_per_tree"]
    cost_rec_rai = trees_per_rai * rec_blend["cost_thb_per_tree"]
    cost_saving_rai = cost_full_rai - cost_rec_rai
    cost_saving_pct = (cost_saving_rai / cost_full_rai * 100.0) if cost_full_rai > 0 else 0.0
    n_reduction_pct = ((r_full["N"] - r_rec["N"]) / r_full["N"] * 100.0) if r_full["N"] > 0 else 0.0

    # pH & OM Correction Advisories
    beta_tex = SOIL_TEXTURE_BETA.get(soil_texture, 2.5)
    dolomite_raw = max(0.0, (5.8 - soil_ph) * beta_tex * k_age) if soil_ph < 5.5 else 0.0
    dolomite_per_app = min(4.0, dolomite_raw)
    dolomite_split_required = dolomite_raw > 4.0
    compost_kg_tree = max(0.0, (2.0 - soil_om) * 15.0 * k_age) if soil_om < 2.0 else 0.0

    # Supplementary IPCC Tier 1 Carbon Footprint Avoidance (from saved chemical N across plot area)
    saved_n_kg_rai = (r_full["N"] - r_rec["N"]) * trees_per_rai / 1000.0
    saved_n_kg_plot = saved_n_kg_rai * area_rai
    # Direct + Indirect N2O (~5.89446) + Upstream (~3.30) = ~9.19446 kg CO2e / kg N
    co2e_avoided_kg_plot = saved_n_kg_plot * ((0.01 + 0.11 * 0.010 + 0.24 * 0.011) * (44.0 / 28.0) * 273.0 + 3.30)

    return {
        "inputs": {
            "soil_avail_n": soil_n,
            "soil_ext_p": soil_p,
            "soil_exch_k": soil_k,
            "soil_om_pct": soil_om,
            "soil_ph": soil_ph,
            "tree_age_years": tree_age,
            "phenological_stage": stage,
            "stage_name_th": d0["name_th"],
            "trees_per_rai": trees_per_rai,
            "area_rai": area_rai,
            "use_bionplus": use_bionplus,
            "bio_mode": bio_mode,
        },
        "soil_classification": {
            "N": {"level": n_lvl, "multiplier": f_n},
            "P": {"level": p_lvl, "multiplier": f_p},
            "K": {"level": k_lvl, "multiplier": f_k},
            "k_age": round(k_age, 4),
            "delta_ml": delta_ml,
        },
        "nutrient_demand_g_per_tree": {
            "full": {k: round(v, 4) for k, v in r_full.items()},
            "recommended": {k: round(v, 4) for k, v in r_rec.items()},
            "eta_bio": eta,
        },
        "recommendation": {
            "primary_formula": d0["primary_formula"],
            "blend_kg_per_tree": rec_blend["blend_kg_per_tree"],
            "total_kg_per_tree": rec_blend["total_kg_per_tree"],
            "total_kg_per_rai": round(rec_blend["total_kg_per_tree"] * trees_per_rai, 4),
            "supplied_g_per_tree": rec_blend["supplied_g_per_tree"],
            "bionplus_application_th": (
                "ราดโคนต้นด้วยปุ๋ยชีวภาพ RBRU Bio-NPlus อัตรา 100 มล./น้ำ 20 ลิตร/ต้น หลังปรับความชื้นดิน (ช่วงเช้าหรือเย็น)"
                if (use_bionplus and qc_gate_passed)
                else "ไม่ใช้ปุ๋ยชีวภาพ (ควบคุมตามเกณฑ์ปกติ)"
            ),
        },
        "economics": {
            "cost_full_thb_per_rai": round(cost_full_rai, 2),
            "cost_rec_thb_per_rai": round(cost_rec_rai, 2),
            "cost_saving_thb_per_rai": round(cost_saving_rai, 2),
            "cost_saving_pct": round(cost_saving_pct, 2),
            "n_reduction_pct": round(n_reduction_pct, 2),
            "bio_cost_thb_per_rai": round(bio_cost_per_rai if (use_bionplus and qc_gate_passed) else 0.0, 2),
            "net_saving_thb_per_rai": round(
                cost_saving_rai - (bio_cost_per_rai if (use_bionplus and qc_gate_passed) else 0.0), 2
            ),
            "plot_total_saving_thb": round(cost_saving_rai * area_rai, 2),
        },
        "soil_amendments": {
            "dolomite_kg_per_tree_year": round(dolomite_raw, 2),
            "dolomite_max_per_application_kg": round(dolomite_per_app, 2),
            "dolomite_split_2x_required": dolomite_split_required,
            "compost_kg_per_tree_year": round(compost_kg_tree, 2),
        },
        "supplementary_climate": {
            "saved_chemical_n_kg_per_plot": round(saved_n_kg_plot, 4),
            "avoided_co2e_kg_per_plot": round(co2e_avoided_kg_plot, 2),
            "note": "Supplementary IPCC Tier 1 SDG 13.3.1 estimate (excluded from conservative SROI)",
        },
        "guardrails": guardrails,
        "qc_gate_passed": qc_gate_passed,
        "n_deficiency_guard_triggered": n_deficiency_guard_triggered,
        "confidence_score": confidence,
    }
