"""GVH (CUPT), Dynamic-Budget Conservative NPV SROI & Supplementary IPCC Tier 1 Carbon Engine.

Implements Section 4 (4.1, 4.2, 4.3) of docs/02-ai-engine-and-scientific-specs.md.
Never hardcodes budget denominators or community counts; all aggregates are computed
dynamically from active non-soft-deleted records. Pure Python stdlib only.
"""

from __future__ import annotations

import hashlib
import json
import math
from typing import Any, Dict, List, Optional, Sequence

from .stats_engine import t_two_tailed_p


# ---------------------------------------------------------------------------
# 4.1 CUPT Gross Village Happiness (GVH >= 15%)
# ---------------------------------------------------------------------------

def _gvh_block(pairs: List[Dict[str, float]], target_increase_pct: float) -> Dict[str, Any]:
    n = len(pairs)
    if n == 0:
        return {
            "n_paired_users": 0,
            "pre_mean": 0.0,
            "post_mean": 0.0,
            "increase_pct": 0.0,
            "t_stat": 0.0,
            "p_value": 1.0,
            "kpi_passed": False,
        }

    pre_vals = [p["pre"] for p in pairs]
    post_vals = [p["post"] for p in pairs]
    diffs = [post_vals[i] - pre_vals[i] for i in range(n)]

    pre_mean = sum(pre_vals) / n
    post_mean = sum(post_vals) / n
    mean_diff = sum(diffs) / n

    if pre_mean <= 1e-12:
        increase_pct = 0.0
    else:
        increase_pct = ((post_mean - pre_mean) / pre_mean) * 100.0

    if n >= 2:
        var_d = sum((d - mean_diff) ** 2 for d in diffs) / (n - 1)
        sd_d = math.sqrt(var_d)
        if sd_d > 1e-12:
            t_stat = mean_diff / (sd_d / math.sqrt(n))
            p_val = t_two_tailed_p(t_stat, n - 1)
        else:
            t_stat = float("inf") if mean_diff > 0 else 0.0
            p_val = 0.0 if abs(mean_diff) > 1e-12 else 1.0
    else:
        t_stat = 0.0
        p_val = 1.0

    return {
        "n_paired_users": n,
        "pre_mean": round(pre_mean, 4),
        "post_mean": round(post_mean, 4),
        "increase_pct": round(increase_pct, 2),
        "t_stat": round(t_stat, 6) if math.isfinite(t_stat) else None,
        "p_value": round(p_val, 8),
        "kpi_passed": increase_pct >= target_increase_pct,
    }


def calculate_gvh(
    records: Sequence[Dict[str, Any]],
    target_increase_pct: float = 15.0,
) -> Dict[str, Any]:
    """Compute CUPT GVH Pre vs Post increase across all active communities with strict deduplication.

    Each record should provide: user_id, community_id, phase ('pre'|'post'), total_score (0..100).
    """
    user_phases: Dict[Any, Dict[str, Any]] = {}
    for rec in records:
        if rec.get("is_active", True) is False or rec.get("deleted_at") is not None:
            continue
        phase = str(rec.get("phase", "")).lower()
        if phase not in ("pre", "post"):
            continue
        uid = rec.get("user_id")
        score = float(rec.get("total_score", 0.0))
        entry = user_phases.setdefault(
            uid,
            {"community_id": str(rec.get("community_id", "UNASSIGNED")), "pre": None, "post": None},
        )
        entry[phase] = score

    paired_all: List[Dict[str, float]] = []
    paired_by_comm: Dict[str, List[Dict[str, float]]] = {}
    for entry in user_phases.values():
        if entry["pre"] is not None and entry["post"] is not None:
            pair = {"pre": float(entry["pre"]), "post": float(entry["post"])}
            paired_all.append(pair)
            paired_by_comm.setdefault(entry["community_id"], []).append(pair)

    return {
        "target_increase_pct": target_increase_pct,
        "n_active_communities": len(paired_by_comm),
        "overall": _gvh_block(paired_all, target_increase_pct),
        "by_community": {
            cid: _gvh_block(pairs, target_increase_pct)
            for cid, pairs in sorted(paired_by_comm.items())
        },
    }


# ---------------------------------------------------------------------------
# 4.2 Dynamic-Budget Conservative NPV SROI (>= 1.5x) & Audit Hash
# ---------------------------------------------------------------------------

def compute_evidence_hash(payload: Any) -> str:
    """Compute deterministic SHA-256 audit hash for fertilizer receipts / batch QC evidence."""
    if isinstance(payload, bytes):
        raw = payload
    elif isinstance(payload, str):
        raw = payload.encode("utf-8")
    else:
        raw = json.dumps(payload, sort_keys=True, ensure_ascii=False).encode("utf-8")
    return hashlib.sha256(raw).hexdigest()


def calculate_sroi(
    budget_rows: Sequence[Dict[str, Any]],
    fert_savings_rows: Sequence[Dict[str, Any]],
    bio_batch_rows: Sequence[Dict[str, Any]],
    deadweight_pct: float = 10.0,
    attribution_pct: float = 15.0,
    displacement_pct: float = 0.0,
    dropoff_pct: float = 20.0,
    discount_rate_pct: float = 3.5,
    horizon_years: int = 1,
    in_kind_thb: float = 0.0,
    target_sroi: float = 1.50,
) -> Dict[str, Any]:
    """Compute Conservative NPV SROI reading the live budget denominator dynamically from DB rows.

    - Excludes soft-deleted budget rows (is_active=False or deleted_at != None).
    - Excludes Bio-NPlus batches that did not pass QC (qc_status != 'passed').
    - Never includes durian yield or fruit sales revenue.
    """
    active_budget = [
        r for r in budget_rows
        if r.get("is_active", True) is not False and r.get("deleted_at") is None
    ]
    i_planned = sum(float(r.get("planned_amount", 0.0)) for r in active_budget)
    i_actual = sum(float(r.get("disbursed_amount", r.get("actual_amount", 0.0))) for r in active_budget)
    if i_planned <= 0.0:
        raise ValueError("Active planned budget denominator (SUM(budget_tracking.planned_amount)) must be > 0.")

    # 1) Verified chemical fertilizer cost savings (V_fert)
    v_fert = 0.0
    verified_receipts = 0
    for row in fert_savings_rows:
        if row.get("is_active", True) is False or row.get("deleted_at") is not None:
            continue
        area = max(0.0, float(row.get("area_rai", 0.0)))
        c_base = float(row.get("baseline_cost_per_rai", 0.0))
        c_act = float(row.get("actual_cost_per_rai", 0.0))
        v_fert += area * max(0.0, c_base - c_act)
        if row.get("evidence_hash"):
            verified_receipts += 1

    # 2) Community-propagated Bio-NPlus starter culture value replacing commercial purchases (V_bio)
    v_bio = 0.0
    passed_batches = 0
    for b in bio_batch_rows:
        if b.get("is_active", True) is False or b.get("deleted_at") is not None:
            continue
        if str(b.get("qc_status", "")).lower() != "passed":
            continue
        qty_liters = max(0.0, float(b.get("volume_liters", 0.0)))
        p_market = float(b.get("market_price_per_liter", 0.0))
        c_prod = float(b.get("production_cost_per_liter", 0.0))
        v_bio += qty_liters * max(0.0, p_market - c_prod)
        passed_batches += 1

    v_gross = v_fert + v_bio

    dw = max(0.0, min(1.0, deadweight_pct / 100.0))
    at = max(0.0, min(1.0, attribution_pct / 100.0))
    di = max(0.0, min(1.0, displacement_pct / 100.0))
    do = max(0.0, min(1.0, dropoff_pct / 100.0))
    r_d = max(0.0, discount_rate_pct / 100.0)
    t_years = max(1, int(horizon_years))

    pv_impact = 0.0
    yearly_breakdown = []
    for t in range(1, t_years + 1):
        v_net_t = v_gross * (1.0 - dw) * (1.0 - at) * (1.0 - di) * ((1.0 - do) ** (t - 1))
        pv_t = v_net_t / ((1.0 + r_d) ** t)
        pv_impact += pv_t
        yearly_breakdown.append({
            "year": t,
            "v_net_thb": round(v_net_t, 2),
            "pv_thb": round(pv_t, 2),
        })

    sroi_planned = pv_impact / i_planned
    sroi_actual = (pv_impact / i_actual) if i_actual > 0.0 else None
    sroi_full_input = pv_impact / (i_planned + max(0.0, float(in_kind_thb)))

    audit_hash = compute_evidence_hash({
        "i_planned": round(i_planned, 2),
        "v_fert": round(v_fert, 2),
        "v_bio": round(v_bio, 2),
        "dw": dw,
        "at": at,
        "di": di,
        "do": do,
        "r_d": r_d,
        "horizon_years": t_years,
    })

    return {
        "budget_denominator": {
            "planned_budget_thb": round(i_planned, 2),
            "disbursed_budget_thb": round(i_actual, 2),
            "in_kind_thb": round(float(in_kind_thb), 2),
            "active_budget_line_count": len(active_budget),
        },
        "outcomes_thb": {
            "v_fert_savings": round(v_fert, 2),
            "v_bio_replacement": round(v_bio, 2),
            "v_gross_total": round(v_gross, 2),
            "verified_receipt_count": verified_receipts,
            "passed_bio_batch_count": passed_batches,
        },
        "adjustments_pct": {
            "deadweight_pct": deadweight_pct,
            "attribution_pct": attribution_pct,
            "displacement_pct": displacement_pct,
            "dropoff_pct": dropoff_pct,
            "discount_rate_pct": discount_rate_pct,
            "horizon_years": t_years,
        },
        "yearly_breakdown": yearly_breakdown,
        "pv_impact_thb": round(pv_impact, 2),
        "sroi_ratio": round(sroi_planned, 4),
        "sroi_actual_spend_ratio": round(sroi_actual, 4) if sroi_actual is not None else None,
        "sroi_full_input_ratio": round(sroi_full_input, 4),
        "target_sroi": target_sroi,
        "kpi_passed": sroi_planned >= target_sroi,
        "calculation_audit_hash": audit_hash,
    }


# ---------------------------------------------------------------------------
# 4.3 Supplementary IPCC Tier 1 N2O & Carbon Footprint Estimator (SDG 13.3.1)
# ---------------------------------------------------------------------------

def calculate_carbon_reduction(
    saved_n_kg: float,
    ef1: float = 0.01,
    frac_gasf: float = 0.11,
    ef4: float = 0.010,
    frac_leach: float = 0.24,
    ef5: float = 0.011,
    gwp100_n2o: float = 273.0,
    ef_upstream_n: float = 3.30,
) -> Dict[str, Any]:
    """Supplementary IPCC 2019 Tier 1 N2O + Upstream Chemical N Carbon Footprint avoidance.

    Owned by LEQs Climate & Atmosphere specialists (atthakorn, niphat).
    Excluded from conservative SROI numerator per FY2570 proposal.
    """
    n_saved = max(0.0, float(saved_n_kg))
    n2o_factor = (44.0 / 28.0) * gwp100_n2o

    e_direct = n_saved * ef1 * n2o_factor
    e_indirect = n_saved * (frac_gasf * ef4 + frac_leach * ef5) * n2o_factor
    e_upstream = n_saved * ef_upstream_n
    e_total = e_direct + e_indirect + e_upstream

    return {
        "saved_chemical_n_kg": round(n_saved, 4),
        "direct_n2o_co2e_kg": round(e_direct, 4),
        "indirect_n2o_co2e_kg": round(e_indirect, 4),
        "upstream_fert_co2e_kg": round(e_upstream, 4),
        "total_avoided_co2e_kg": round(e_total, 4),
        "total_avoided_tco2e": round(e_total / 1000.0, 6),
        "effective_factor_kg_co2e_per_kg_n": round((e_total / n_saved) if n_saved > 0 else 0.0, 4),
        "standard": "IPCC 2019 Refinement Tier 1 + IPCC AR6 GWP100(N2O)=273",
        "sdg_alignment": "SDG 13.3.1 / LESS / T-VER (Supplementary Co-Benefit, excluded from conservative SROI)",
    }


def calculate_vpd(temp_c: float, rh_pct: float) -> Dict[str, float]:
    """Compute Vapor Pressure Deficit (kPa) via Tetens equation for orchard microclimate."""
    t = float(temp_c)
    rh = max(0.0, min(100.0, float(rh_pct)))
    es = 0.61078 * math.exp((17.27 * t) / (t + 237.3))
    ea = es * (rh / 100.0)
    vpd = max(0.0, es - ea)
    return {
        "temp_c": round(t, 2),
        "rh_pct": round(rh, 2),
        "svp_kpa": round(es, 4),
        "avp_kpa": round(ea, 4),
        "vpd_kpa": round(vpd, 4),
    }


# ---------------------------------------------------------------------------
# Sprint 5 — Unified Executive Impact Overview (GVH + Live-Budget SROI + Carbon)
# ---------------------------------------------------------------------------

def evaluate_impact_overview(
    budget_items: Sequence[Dict[str, Any]],
    gvh_records: Sequence[Dict[str, Any]],
    sroi_records: Sequence[Dict[str, Any]],
    n_saved_kg: float = 0.0,
    target_gvh_increase_pct: float = 15.0,
    target_sroi: float = 1.50,
) -> Dict[str, Any]:
    """Compute unified Sprint 5 Executive Impact payload (GVH + Live-Budget SROI + Carbon).

    Reads live total_investment_thb from active non-soft-deleted budget_items (never hardcoded).
    Supports both `respondent_code` and `user_id` for strict Pre/Post GVH pairing.
    """
    # 1) Dynamic Budget Denominator (never hardcoded)
    active_budget = [
        b for b in budget_items
        if b.get("is_active", True) is not False and b.get("deleted_at") is None
    ]
    total_investment_thb = sum(float(b.get("planned_amount", 0.0)) for b in active_budget)
    if total_investment_thb <= 0.0:
        raise ValueError("Active planned budget denominator (SUM(budget_tracking.planned_amount)) must be > 0.")

    # 2) Paired GVH across active communities (strictly PII-free: respondent_code / user_id only)
    user_phases: Dict[Any, Dict[str, Any]] = {}
    for rec in gvh_records:
        if rec.get("is_active", True) is False or rec.get("deleted_at") is not None:
            continue
        phase = str(rec.get("phase", "")).lower()
        if phase not in ("pre", "post"):
            continue
        rid = rec.get("respondent_code") or rec.get("user_id")
        if rid is None:
            continue
        cid = str(rec.get("community_id", "UNASSIGNED"))
        cname = str(rec.get("community_name", cid))
        entry = user_phases.setdefault(
            rid,
            {"community_id": cid, "community_name": cname, "pre": None, "post": None},
        )
        entry[phase] = float(rec.get("total_score", 0.0))

    paired_all: List[Dict[str, float]] = []
    paired_by_comm: Dict[str, List[Dict[str, float]]] = {}
    comm_names: Dict[str, str] = {}
    for entry in user_phases.values():
        if entry["pre"] is not None and entry["post"] is not None:
            pair = {"pre": float(entry["pre"]), "post": float(entry["post"])}
            paired_all.append(pair)
            cid = entry["community_id"]
            comm_names[cid] = entry["community_name"]
            paired_by_comm.setdefault(cid, []).append(pair)

    gvh_overall = _gvh_block(paired_all, target_gvh_increase_pct)
    gvh_by_comm = []
    for cid, pairs in sorted(paired_by_comm.items()):
        blk = _gvh_block(pairs, target_gvh_increase_pct)
        gvh_by_comm.append({
            "community_id": cid,
            "community_name": comm_names.get(cid, cid),
            "pre_mean": round(blk["pre_mean"], 2),
            "post_mean": round(blk["post_mean"], 2),
            "pct_increase": round(blk["increase_pct"], 2),
            "n_paired": blk["n_paired_users"],
        })

    gvh_out = {
        "n_paired": gvh_overall["n_paired_users"],
        "pre_mean": round(gvh_overall["pre_mean"], 2),
        "post_mean": round(gvh_overall["post_mean"], 2),
        "pct_increase": round(gvh_overall["increase_pct"], 2),
        "p_value": gvh_overall["p_value"],
        "meets_15_kpi": gvh_overall["kpi_passed"],
        "by_community": gvh_by_comm,
    }

    # 3) Conservative NPV SROI from sroi_records against live budget denominator
    chem_fert_saving_thb = 0.0
    enterprise_starter_value_thb = 0.0
    gross_benefit_thb = 0.0
    npv_total = 0.0
    hash_inputs: List[Dict[str, Any]] = []

    for rec in sroi_records:
        if rec.get("is_active", True) is False or rec.get("deleted_at") is not None:
            continue
        cat = str(rec.get("benefit_category", "chem_fert_saving")).lower()
        gross = max(0.0, float(rec.get("gross_amount_thb", 0.0)))
        dw = max(0.0, min(1.0, float(rec.get("deadweight_pct", 10.0)) / 100.0))
        at = max(0.0, min(1.0, float(rec.get("attribution_pct", 15.0)) / 100.0))
        di = max(0.0, min(1.0, float(rec.get("displacement_pct", 0.0)) / 100.0))
        do = max(0.0, min(1.0, float(rec.get("dropoff_pct", 20.0)) / 100.0))
        r_d = max(0.0, float(rec.get("discount_rate_pct", 3.5)) / 100.0)
        horizon = max(1, int(rec.get("horizon_years", 1)))

        if "starter" in cat or "bio" in cat:
            enterprise_starter_value_thb += gross
        else:
            chem_fert_saving_thb += gross
        gross_benefit_thb += gross

        rec_pv = 0.0
        for t in range(1, horizon + 1):
            v_net_t = gross * (1.0 - dw) * (1.0 - at) * (1.0 - di) * ((1.0 - do) ** (t - 1))
            rec_pv += v_net_t / ((1.0 + r_d) ** t)
        npv_total += rec_pv

        hash_inputs.append({
            "cat": cat,
            "gross": round(gross, 2),
            "ev": str(rec.get("evidence_hash") or rec.get("evidence_ref") or ""),
        })

    sroi_ratio = npv_total / total_investment_thb
    evidence_hash = compute_evidence_hash({
        "total_investment_thb": round(total_investment_thb, 2),
        "records": hash_inputs,
    })

    sroi_out = {
        "total_investment_thb": round(total_investment_thb, 2),
        "gross_benefit_thb": round(gross_benefit_thb, 2),
        "net_present_value_thb": round(npv_total, 2),
        "sroi_ratio": round(sroi_ratio, 4),
        "meets_15x_kpi": sroi_ratio >= target_sroi,
        "evidence_hash": evidence_hash,
        "breakdown": {
            "chem_fert_saving_thb": round(chem_fert_saving_thb, 2),
            "enterprise_starter_value_thb": round(enterprise_starter_value_thb, 2),
        },
    }

    # 4) Supplementary IPCC Tier 1 N2O & Carbon Footprint (excluded from conservative SROI)
    carbon_raw = calculate_carbon_reduction(n_saved_kg)
    carbon_out = {
        "n_saved_kg": carbon_raw["saved_chemical_n_kg"],
        "co2e_saved_kg": round(carbon_raw["total_avoided_co2e_kg"], 2),
        "co2e_saved_tons": round(carbon_raw["total_avoided_tco2e"], 4),
        "note_th": "ผลประโยชน์ร่วมด้านสิ่งแวดล้อมเสริมตาม IPCC 2019 Tier 1 + AR6 (SDG 13.3.1 / LESS / T-VER) — ไม่รวมในตัวเศษของ SROI หลัก",
    }

    return {
        "gvh": gvh_out,
        "sroi": sroi_out,
        "carbon_supplementary": carbon_out,
    }
