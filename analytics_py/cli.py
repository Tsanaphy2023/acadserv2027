#!/usr/bin/env python3
"""JSON stdin -> stdout CLI for AcadServ2027 AI & Scientific Analytics Engine.

Subcommands:
  - recommend : AI Site-Specific Nutrient Recommendation + Guardrails + Cost Savings
  - qc        : Bio-NPlus Lab & Community Enterprise F4 QC Pass/Quarantine/Fail Evaluator
  - anova     : Single-site or Combined Multi-Community RCBD ANOVA + DMRT
  - prepost   : Stratified Pre/Post-Test Paired t-test + Hake's Normalized Gain <g>
  - impact    : CUPT GVH (>=15%) and/or Dynamic-Budget Conservative NPV SROI (>=1.5x)
  - carbon    : Supplementary IPCC Tier 1 N2O / Carbon Footprint + VPD Estimator
"""

from __future__ import annotations

import json
import os
import sys
from typing import Any, Dict

# Allow direct execution: `python3 analytics_py/cli.py <cmd>`
_THIS_DIR = os.path.dirname(os.path.abspath(__file__))
_ROOT_DIR = os.path.dirname(_THIS_DIR)
if _ROOT_DIR not in sys.path:
    sys.path.insert(0, _ROOT_DIR)

from analytics_py.bionplus_qc import evaluate_bionplus_qc  # noqa: E402
from analytics_py.impact_engine import (  # noqa: E402
    calculate_carbon_reduction,
    calculate_gvh,
    calculate_sroi,
    calculate_vpd,
    evaluate_impact_overview,
)
from analytics_py.nutrient_engine import recommend_nutrients  # noqa: E402
from analytics_py.stats_engine import (  # noqa: E402
    analyze_rcbd_observations,
    combined_rcbd_anova,
    pre_post_analysis,
    rcbd_anova,
)


def _read_json_stdin() -> Dict[str, Any]:
    raw = sys.stdin.read().strip()
    if not raw:
        return {}
    return json.loads(raw)


def _handle_command(cmd: str, payload: Dict[str, Any]) -> Dict[str, Any]:
    if cmd == "recommend":
        return recommend_nutrients(payload)

    if cmd == "qc":
        return evaluate_bionplus_qc(payload)

    if cmd == "anova":
        labels = payload.get("treatment_labels")
        alpha = float(payload.get("alpha", 0.05))
        if "observations" in payload:
            return analyze_rcbd_observations(
                observations=payload["observations"],
                mode=str(payload.get("mode", "combined")),
                metric=str(payload.get("metric", "soil_avail_n")),
                week_no=int(payload.get("week_no", 16)),
                alpha=alpha,
            )
        if "sites" in payload:
            return combined_rcbd_anova(payload["sites"], treatment_labels=labels, alpha=alpha)
        if "matrix" in payload:
            return rcbd_anova(payload["matrix"], treatment_labels=labels, alpha=alpha)
        raise ValueError("anova payload must provide 'observations', 'matrix', or 'sites'.")

    if cmd == "prepost":
        records = payload.get("records", [])
        threshold = float(payload.get("pass_threshold_pct", payload.get("pass_threshold", 80.0)))
        kpi_target = float(payload.get("kpi_target_pct", 85.0))
        max_score = float(payload.get("max_score", 100.0))
        return pre_post_analysis(
            records,
            pass_threshold=threshold,
            kpi_target_pct=kpi_target,
            max_score=max_score,
        )

    if cmd == "impact":
        if "budget_items" in payload or "sroi_records" in payload:
            return evaluate_impact_overview(
                budget_items=payload.get("budget_items", payload.get("budget_rows", [])),
                gvh_records=payload.get("gvh_records", []),
                sroi_records=payload.get("sroi_records", []),
                n_saved_kg=float(payload.get("n_saved_kg", 0.0)),
                target_gvh_increase_pct=float(payload.get("target_gvh_increase_pct", 15.0)),
                target_sroi=float(payload.get("target_sroi", 1.50)),
            )
        result: Dict[str, Any] = {}
        if "gvh_records" in payload:
            result["gvh"] = calculate_gvh(
                payload["gvh_records"],
                target_increase_pct=float(payload.get("target_gvh_increase_pct", 15.0)),
            )
        if "budget_rows" in payload:
            result["sroi"] = calculate_sroi(
                budget_rows=payload["budget_rows"],
                fert_savings_rows=payload.get("fert_savings_rows", []),
                bio_batch_rows=payload.get("bio_batch_rows", []),
                deadweight_pct=float(payload.get("deadweight_pct", 10.0)),
                attribution_pct=float(payload.get("attribution_pct", 15.0)),
                displacement_pct=float(payload.get("displacement_pct", 0.0)),
                dropoff_pct=float(payload.get("dropoff_pct", 20.0)),
                discount_rate_pct=float(payload.get("discount_rate_pct", 3.5)),
                horizon_years=int(payload.get("horizon_years", 1)),
                in_kind_thb=float(payload.get("in_kind_thb", 0.0)),
                target_sroi=float(payload.get("target_sroi", 1.50)),
            )
        if not result:
            raise ValueError("impact payload must provide 'budget_items'/'sroi_records', 'gvh_records', or 'budget_rows'.")
        return result

    if cmd == "carbon":
        out = calculate_carbon_reduction(float(payload.get("saved_n_kg", 0.0)))
        if "temp_c" in payload and "rh_pct" in payload:
            out["microclimate_vpd"] = calculate_vpd(float(payload["temp_c"]), float(payload["rh_pct"]))
        return out

    raise ValueError(f"Unknown command '{cmd}'. Expected one of: recommend, qc, anova, prepost, impact, carbon.")


def main(argv: list[str] | None = None) -> int:
    args = argv if argv is not None else sys.argv[1:]
    if not args:
        sys.stdout.write(
            json.dumps(
                {"ok": False, "error": "Missing command. Usage: cli.py <recommend|qc|anova|prepost|impact|carbon>"},
                ensure_ascii=False,
            )
            + "\n"
        )
        return 1

    cmd = args[0].strip().lower()
    try:
        payload = _read_json_stdin()
        data = _handle_command(cmd, payload)
        sys.stdout.write(json.dumps({"ok": True, "data": data}, ensure_ascii=False) + "\n")
        return 0
    except Exception as exc:  # noqa: BLE001
        sys.stdout.write(json.dumps({"ok": False, "error": str(exc)}, ensure_ascii=False) + "\n")
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
