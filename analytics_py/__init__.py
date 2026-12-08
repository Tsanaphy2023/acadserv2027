"""AcadServ2027 Pure-Python Scientific & AI Analytics Engine (Zero external dependencies)."""

from .bionplus_qc import evaluate_bionplus_qc
from .nutrient_engine import recommend_nutrients
from .stats_engine import (
    combined_rcbd_anova,
    dmrt_test,
    pre_post_analysis,
    rcbd_anova,
)
from .impact_engine import (
    calculate_carbon_reduction,
    calculate_gvh,
    calculate_sroi,
    calculate_vpd,
    compute_evidence_hash,
)

__all__ = [
    "evaluate_bionplus_qc",
    "recommend_nutrients",
    "rcbd_anova",
    "combined_rcbd_anova",
    "dmrt_test",
    "pre_post_analysis",
    "calculate_gvh",
    "calculate_sroi",
    "calculate_carbon_reduction",
    "calculate_vpd",
    "compute_evidence_hash",
]
