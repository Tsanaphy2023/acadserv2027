"""Pure-Python RCBD ANOVA, Combined Multi-Community ANOVA, DMRT & Pre/Post Statistics Engine.

Implements Section 3.3 and Section 3.4 of docs/02-ai-engine-and-scientific-specs.md
with zero third-party dependencies (accurate regularized incomplete beta for F and t p-values).
"""

from __future__ import annotations

import math
from typing import Any, Dict, List, Optional, Sequence, Tuple


# ---------------------------------------------------------------------------
# Exact Pure-Python Special Functions (F-distribution & Student-t p-values)
# ---------------------------------------------------------------------------

def _betacf(a: float, b: float, x: float) -> float:
    """Continued fraction for incomplete beta function (Modified Lentz algorithm)."""
    max_iter = 200
    eps = 3.0e-12
    fpmin = 1.0e-30

    qab = a + b
    qap = a + 1.0
    qam = a - 1.0
    c = 1.0
    d = 1.0 - qab * x / qap
    if abs(d) < fpmin:
        d = fpmin
    d = 1.0 / d
    h = d

    for m in range(1, max_iter + 1):
        m2 = 2 * m
        # Even step
        aa = m * (b - m) * x / ((qam + m2) * (a + m2))
        d = 1.0 + aa * d
        if abs(d) < fpmin:
            d = fpmin
        c = 1.0 + aa / c
        if abs(c) < fpmin:
            c = fpmin
        d = 1.0 / d
        h *= d * c

        # Odd step
        aa = -(a + m) * (qab + m) * x / ((a + m2) * (qap + m2))
        d = 1.0 + aa * d
        if abs(d) < fpmin:
            d = fpmin
        c = 1.0 + aa / c
        if abs(c) < fpmin:
            c = fpmin
        d = 1.0 / d
        delta = d * c
        h *= delta
        if abs(delta - 1.0) < eps:
            break
    return h


def betainc(a: float, b: float, x: float) -> float:
    """Regularized incomplete beta function I_x(a, b)."""
    if x <= 0.0:
        return 0.0
    if x >= 1.0:
        return 1.0
    bt = math.exp(
        math.lgamma(a + b)
        - math.lgamma(a)
        - math.lgamma(b)
        + a * math.log(x)
        + b * math.log(1.0 - x)
    )
    if x < (a + 1.0) / (a + b + 2.0):
        return bt * _betacf(a, b, x) / a
    return 1.0 - bt * _betacf(b, a, 1.0 - x) / b


def f_survival_p(f_stat: float, df1: int, df2: int) -> float:
    """Upper-tail p-value P(F_{df1, df2} >= f_stat)."""
    if f_stat <= 0.0 or df1 <= 0 or df2 <= 0:
        return 1.0
    x = df2 / (df2 + df1 * f_stat)
    return max(0.0, min(1.0, betainc(df2 / 2.0, df1 / 2.0, x)))


def t_two_tailed_p(t_stat: float, df: int) -> float:
    """Two-tailed p-value for Student's t distribution."""
    if df <= 0:
        return 1.0
    if t_stat == 0.0:
        return 1.0
    x = df / (df + t_stat * t_stat)
    return max(0.0, min(1.0, betainc(df / 2.0, 0.5, x)))


# ---------------------------------------------------------------------------
# Duncan's Multiple Range Test (DMRT) Critical Values Table (alpha = 0.05)
# Exact Duncan studentized range q_{alpha_p}(p, df_err) for p = 2..6
# ---------------------------------------------------------------------------
_DUNCAN_Q_005: Dict[int, Dict[int, float]] = {
    1:   {2: 17.97, 3: 17.97, 4: 17.97, 5: 17.97, 6: 17.97},
    2:   {2: 6.085, 3: 6.085, 4: 6.085, 5: 6.085, 6: 6.085},
    3:   {2: 4.501, 3: 4.516, 4: 4.516, 5: 4.516, 6: 4.516},
    4:   {2: 3.927, 3: 4.013, 4: 4.033, 5: 4.033, 6: 4.033},
    5:   {2: 3.635, 3: 3.749, 4: 3.797, 5: 3.814, 6: 3.814},
    6:   {2: 3.461, 3: 3.587, 4: 3.649, 5: 3.680, 6: 3.694},
    7:   {2: 3.344, 3: 3.477, 4: 3.548, 5: 3.588, 6: 3.611},
    8:   {2: 3.261, 3: 3.399, 4: 3.475, 5: 3.521, 6: 3.549},
    9:   {2: 3.199, 3: 3.339, 4: 3.420, 5: 3.470, 6: 3.502},
    10:  {2: 3.151, 3: 3.293, 4: 3.376, 5: 3.430, 6: 3.465},
    12:  {2: 3.082, 3: 3.225, 4: 3.313, 5: 3.370, 6: 3.410},
    15:  {2: 3.014, 3: 3.160, 4: 3.250, 5: 3.312, 6: 3.356},
    18:  {2: 2.971, 3: 3.118, 4: 3.210, 5: 3.274, 6: 3.321},
    20:  {2: 2.950, 3: 3.097, 4: 3.190, 5: 3.255, 6: 3.303},
    24:  {2: 2.919, 3: 3.066, 4: 3.160, 5: 3.226, 6: 3.276},
    30:  {2: 2.888, 3: 3.035, 4: 3.131, 5: 3.199, 6: 3.250},
    40:  {2: 2.858, 3: 3.006, 4: 3.102, 5: 3.171, 6: 3.224},
    60:  {2: 2.829, 3: 2.976, 4: 3.073, 5: 3.143, 6: 3.198},
    120: {2: 2.800, 3: 2.947, 4: 3.045, 5: 3.116, 6: 3.172},
    999: {2: 2.772, 3: 2.918, 4: 3.017, 5: 3.089, 6: 3.146},
}


def duncan_critical_q(p: int, df_err: int) -> float:
    """Interpolate Duncan's critical q_{alpha_p}(p, df_err) at alpha = 0.05."""
    p_clamped = max(2, min(6, int(p)))
    dfs = sorted(_DUNCAN_Q_005.keys())
    if df_err <= dfs[0]:
        return _DUNCAN_Q_005[dfs[0]][p_clamped]
    if df_err >= dfs[-1]:
        return _DUNCAN_Q_005[dfs[-1]][p_clamped]
    if df_err in _DUNCAN_Q_005:
        return _DUNCAN_Q_005[df_err][p_clamped]
    for i in range(len(dfs) - 1):
        d0, d1 = dfs[i], dfs[i + 1]
        if d0 < df_err < d1:
            q0 = _DUNCAN_Q_005[d0][p_clamped]
            q1 = _DUNCAN_Q_005[d1][p_clamped]
            w = (df_err - d0) / (d1 - d0)
            return q0 + w * (q1 - q0)
    return _DUNCAN_Q_005[999][p_clamped]


def dmrt_test(
    treatment_means: Dict[str, float],
    ms_err: float,
    df_err: int,
    reps: int,
    alpha: float = 0.05,
) -> Dict[str, Any]:
    """Perform Duncan's Multiple Range Test and generate Compact Letter Display (a, ab, b, ...)."""
    if reps <= 0 or df_err <= 0:
        raise ValueError("reps and df_err must be positive integers.")
    ordered = sorted(treatment_means.items(), key=lambda kv: kv[1], reverse=True)
    n_t = len(ordered)
    se_mean = math.sqrt(max(0.0, ms_err) / reps)

    lsr: Dict[int, float] = {}
    for p in range(2, n_t + 1):
        lsr[p] = duncan_critical_q(p, df_err) * se_mean

    # Build non-significant spans [i, j] (inclusive) from largest to smallest
    spans: List[Tuple[int, int]] = []
    for i in range(n_t):
        furthest = i
        for j in range(n_t - 1, i, -1):
            p = j - i + 1
            diff = ordered[i][1] - ordered[j][1]
            if diff <= lsr[p] + 1e-12:
                furthest = j
                break
        # Keep only maximal spans not strictly contained inside an earlier span
        if not any(s0 <= i and furthest <= s1 for s0, s1 in spans):
            spans.append((i, furthest))

    letters_by_idx: List[str] = ["" for _ in range(n_t)]
    alphabet = "abcdefghijklmnopqrstuvwxyz"
    for span_idx, (s0, s1) in enumerate(spans):
        ch = alphabet[span_idx % len(alphabet)]
        for k in range(s0, s1 + 1):
            letters_by_idx[k] += ch

    results = []
    for idx, (label, mean_val) in enumerate(ordered):
        results.append({
            "treatment": label,
            "mean": round(mean_val, 4),
            "dmrt_group": letters_by_idx[idx],
        })

    return {
        "alpha": alpha,
        "se_mean": round(se_mean, 6),
        "lsr": {str(k): round(v, 6) for k, v in lsr.items()},
        "groups": results,
    }


# ---------------------------------------------------------------------------
# Single-Site RCBD ANOVA & Combined Multi-Community RCBD ANOVA
# ---------------------------------------------------------------------------

def rcbd_anova(
    matrix: Sequence[Sequence[float]],
    treatment_labels: Optional[Sequence[str]] = None,
    alpha: float = 0.05,
) -> Dict[str, Any]:
    """Single-site RCBD ANOVA (rows = treatments T1..Tt, cols = blocks B1..Br) + DMRT."""
    t = len(matrix)
    if t < 2:
        raise ValueError("RCBD ANOVA requires at least 2 treatments.")
    r = len(matrix[0])
    if r < 2 or any(len(row) != r for row in matrix):
        raise ValueError("All treatments must have the same number of blocks (r >= 2).")

    labels = list(treatment_labels) if treatment_labels else [f"T{i + 1}" for i in range(t)]
    if len(labels) != t:
        raise ValueError("treatment_labels length must match number of rows.")

    flat = [float(v) for row in matrix for v in row]
    grand_mean = sum(flat) / (t * r)

    trt_means = [sum(float(v) for v in row) / r for row in matrix]
    blk_means = [sum(float(matrix[i][j]) for i in range(t)) / t for j in range(r)]

    ss_total = sum((v - grand_mean) ** 2 for v in flat)
    ss_trt = r * sum((m - grand_mean) ** 2 for m in trt_means)
    ss_blk = t * sum((m - grand_mean) ** 2 for m in blk_means)
    ss_err = max(0.0, ss_total - ss_trt - ss_blk)

    df_trt = t - 1
    df_blk = r - 1
    df_err = (t - 1) * (r - 1)
    df_total = t * r - 1

    ms_trt = ss_trt / df_trt
    ms_blk = ss_blk / df_blk
    ms_err = ss_err / df_err

    f_trt = (ms_trt / ms_err) if ms_err > 1e-15 else float("inf")
    f_blk = (ms_blk / ms_err) if ms_err > 1e-15 else 0.0
    p_trt = 0.0 if math.isinf(f_trt) else f_survival_p(f_trt, df_trt, df_err)
    p_blk = f_survival_p(f_blk, df_blk, df_err)

    cv_pct = (math.sqrt(ms_err) / abs(grand_mean) * 100.0) if abs(grand_mean) > 1e-12 else 0.0

    means_map = {labels[i]: trt_means[i] for i in range(t)}
    dmrt = dmrt_test(means_map, ms_err, df_err, r, alpha=alpha)

    return {
        "design": "RCBD",
        "n_treatments": t,
        "n_blocks": r,
        "grand_mean": round(grand_mean, 6),
        "cv_pct": round(cv_pct, 4),
        "anova_table": {
            "treatment": {"ss": ss_trt, "df": df_trt, "ms": ms_trt, "f": f_trt, "p_value": p_trt},
            "block": {"ss": ss_blk, "df": df_blk, "ms": ms_blk, "f": f_blk, "p_value": p_blk},
            "error": {"ss": ss_err, "df": df_err, "ms": ms_err},
            "total": {"ss": ss_total, "df": df_total},
        },
        "significant": p_trt < alpha,
        "treatment_means": {k: round(v, 4) for k, v in means_map.items()},
        "dmrt": dmrt,
    }


def combined_rcbd_anova(
    sites: Dict[str, Sequence[Sequence[float]]],
    treatment_labels: Optional[Sequence[str]] = None,
    alpha: float = 0.05,
) -> Dict[str, Any]:
    """Combined RCBD ANOVA over K >= 1 active communities/locations.

    Model: Y_{ijk} = mu + L_k + B_{j(k)} + tau_i + (L*tau)_{ik} + e_{ijk}
    Automatically degrades cleanly to single-site RCBD when K == 1.
    """
    active_site_ids = list(sites.keys())
    k_sites = len(active_site_ids)
    if k_sites == 0:
        raise ValueError("At least one active community site is required.")

    per_site = {
        sid: rcbd_anova(sites[sid], treatment_labels=treatment_labels, alpha=alpha)
        for sid in active_site_ids
    }
    if k_sites == 1:
        only_id = active_site_ids[0]
        return {
            "design": "COMBINED_RCBD",
            "n_communities": 1,
            "communities": active_site_ids,
            "combined": per_site[only_id],
            "per_community": per_site,
            "interaction_significant": False,
        }

    first_mat = sites[active_site_ids[0]]
    t = len(first_mat)
    r = len(first_mat[0])
    labels = list(treatment_labels) if treatment_labels else [f"T{i + 1}" for i in range(t)]

    # Verify balanced dimensions across active communities
    for sid in active_site_ids:
        mat = sites[sid]
        if len(mat) != t or any(len(row) != r for row in mat):
            raise ValueError(f"Site '{sid}' dimensions must match ({t}x{r}) for combined RCBD.")

    n_total = k_sites * t * r
    all_vals = [float(v) for sid in active_site_ids for row in sites[sid] for v in row]
    grand_mean = sum(all_vals) / n_total

    # Location means L_k
    loc_means = {
        sid: sum(float(v) for row in sites[sid] for v in row) / (t * r)
        for sid in active_site_ids
    }
    # Treatment means tau_i across all K sites
    trt_means = [
        sum(float(sites[sid][i][j]) for sid in active_site_ids for j in range(r)) / (k_sites * r)
        for i in range(t)
    ]

    ss_total = sum((v - grand_mean) ** 2 for v in all_vals)
    ss_loc = t * r * sum((loc_means[sid] - grand_mean) ** 2 for sid in active_site_ids)
    ss_blk_within_loc = sum(per_site[sid]["anova_table"]["block"]["ss"] for sid in active_site_ids)
    ss_trt = k_sites * r * sum((m - grand_mean) ** 2 for m in trt_means)

    # Location x Treatment interaction
    ss_loc_trt = 0.0
    for sid in active_site_ids:
        for i in range(t):
            cell_mean = sum(float(v) for v in sites[sid][i]) / r
            ss_loc_trt += r * ((cell_mean - loc_means[sid] - trt_means[i] + grand_mean) ** 2)

    ss_err = max(0.0, ss_total - ss_loc - ss_blk_within_loc - ss_trt - ss_loc_trt)

    df_loc = k_sites - 1
    df_blk_loc = k_sites * (r - 1)
    df_trt = t - 1
    df_loc_trt = (k_sites - 1) * (t - 1)
    df_err = k_sites * (t - 1) * (r - 1)
    df_total = n_total - 1

    ms_loc = ss_loc / df_loc
    ms_trt = ss_trt / df_trt
    ms_loc_trt = ss_loc_trt / df_loc_trt
    ms_err = ss_err / df_err

    f_trt = (ms_trt / ms_err) if ms_err > 1e-15 else float("inf")
    f_loc_trt = (ms_loc_trt / ms_err) if ms_err > 1e-15 else 0.0
    p_trt = 0.0 if math.isinf(f_trt) else f_survival_p(f_trt, df_trt, df_err)
    p_loc_trt = f_survival_p(f_loc_trt, df_loc_trt, df_err)

    means_map = {labels[i]: trt_means[i] for i in range(t)}
    dmrt = dmrt_test(means_map, ms_err, df_err, k_sites * r, alpha=alpha)

    return {
        "design": "COMBINED_RCBD",
        "n_communities": k_sites,
        "communities": active_site_ids,
        "grand_mean": round(grand_mean, 6),
        "cv_pct": round((math.sqrt(ms_err) / abs(grand_mean) * 100.0) if abs(grand_mean) > 1e-12 else 0.0, 4),
        "anova_table": {
            "location": {"ss": ss_loc, "df": df_loc, "ms": ms_loc},
            "block_within_location": {"ss": ss_blk_within_loc, "df": df_blk_loc},
            "treatment": {"ss": ss_trt, "df": df_trt, "ms": ms_trt, "f": f_trt, "p_value": p_trt},
            "location_x_treatment": {
                "ss": ss_loc_trt,
                "df": df_loc_trt,
                "ms": ms_loc_trt,
                "f": f_loc_trt,
                "p_value": p_loc_trt,
            },
            "error": {"ss": ss_err, "df": df_err, "ms": ms_err},
            "total": {"ss": ss_total, "df": df_total},
        },
        "significant": p_trt < alpha,
        "interaction_significant": p_loc_trt < alpha,
        "treatment_means": {k: round(v, 4) for k, v in means_map.items()},
        "dmrt": dmrt,
        "per_community": per_site,
    }


def analyze_rcbd_observations(
    observations: Sequence[Dict[str, Any]],
    mode: str = "combined",
    metric: str = "soil_avail_n",
    week_no: int = 16,
    alpha: float = 0.05,
) -> Dict[str, Any]:
    """Run single-site or combined multi-community RCBD ANOVA + DMRT from flat DB observation rows.

    Each observation dict: {site, block, treatment, value, n_deficiency_symptom?}.
    """
    valid_obs = [
        o for o in observations
        if o.get("value") is not None and str(o.get("treatment", "")).strip() != ""
    ]
    if len(valid_obs) < 4:
        raise ValueError("Insufficient observations for RCBD ANOVA (need at least 4 valid records).")

    # Group observations by site -> treatment -> block
    by_site: Dict[str, Dict[str, Dict[Any, List[float]]]] = {}
    by_trt_vals: Dict[str, List[float]] = {}
    n_deficiency_count = 0

    for obs in valid_obs:
        site = str(obs.get("site", "SITE_1"))
        trt = str(obs.get("treatment")).strip()
        blk = obs.get("block", 1)
        val = float(obs["value"])
        if int(obs.get("n_deficiency_symptom", 0) or 0) > 0:
            n_deficiency_count += 1
        by_site.setdefault(site, {}).setdefault(trt, {}).setdefault(blk, []).append(val)
        by_trt_vals.setdefault(trt, []).append(val)

    treatments = sorted(by_trt_vals.keys())
    if len(treatments) < 2:
        raise ValueError("RCBD ANOVA requires at least 2 distinct treatments.")

    # Build balanced site matrices (averaging if multiple readings exist in same site/trt/block)
    site_matrices: Dict[str, List[List[float]]] = {}
    for site, trt_map in sorted(by_site.items()):
        # Intersect blocks present across all treatments in this site
        block_sets = [set(trt_map.get(t, {}).keys()) for t in treatments]
        common_blocks = sorted(set.intersection(*block_sets)) if block_sets else []
        if len(common_blocks) < 2:
            continue
        mat = []
        for t in treatments:
            row = [sum(trt_map[t][b]) / len(trt_map[t][b]) for b in common_blocks]
            mat.append(row)
        site_matrices[site] = mat

    if not site_matrices:
        raise ValueError("No site has balanced blocks (>=2 replicates across all treatments) for RCBD ANOVA.")

    req_mode = str(mode or "combined").lower()
    if req_mode == "single_site" or len(site_matrices) == 1:
        analysis_mode = "single_site"
        only_site = next(iter(site_matrices.keys()))
        core = rcbd_anova(site_matrices[only_site], treatment_labels=treatments, alpha=alpha)
        n_communities = 1
        interaction_sig = False
    else:
        analysis_mode = "combined"
        # Ensure equal replicate count across sites for combined RCBD
        min_reps = min(len(m[0]) for m in site_matrices.values())
        balanced_sites = {
            sid: [row[:min_reps] for row in mat]
            for sid, mat in site_matrices.items()
        }
        core = combined_rcbd_anova(balanced_sites, treatment_labels=treatments, alpha=alpha)
        n_communities = core["n_communities"]
        interaction_sig = core["interaction_significant"]

    trt_row = core["anova_table"]["treatment"]
    f_stat = float(trt_row["f"]) if math.isfinite(float(trt_row["f"])) else 9999.99
    p_value = float(trt_row["p_value"])
    significant_005 = p_value < alpha
    cv_pct = float(core.get("cv_pct", 0.0))

    dmrt_lookup = {g["treatment"]: g["dmrt_group"] for g in core["dmrt"]["groups"]}
    treatment_means_list: List[Dict[str, Any]] = []
    for t in treatments:
        vals = by_trt_vals[t]
        n_t = len(vals)
        mean_t = sum(vals) / n_t
        sd_t = math.sqrt(sum((v - mean_t) ** 2 for v in vals) / (n_t - 1)) if n_t >= 2 else 0.0
        treatment_means_list.append({
            "treatment": t,
            "mean": round(mean_t, 4),
            "sd": round(sd_t, 4),
            "n": n_t,
            "dmrt_group": dmrt_lookup.get(t, "a"),
        })

    # Verify primary hypothesis: T2 significantly higher than T1 (disjoint DMRT letter groups)
    t1_info = next((x for x in treatment_means_list if x["treatment"].upper() == "T1"), None)
    t2_info = next((x for x in treatment_means_list if x["treatment"].upper() == "T2"), None)
    hypothesis_t2_gt_t1 = False
    if t1_info and t2_info and significant_005:
        disjoint = set(t2_info["dmrt_group"]).isdisjoint(set(t1_info["dmrt_group"]))
        if metric == "chem_fert_cost_per_rai":
            hypothesis_t2_gt_t1 = (t2_info["mean"] < t1_info["mean"]) and disjoint
        else:
            hypothesis_t2_gt_t1 = (t2_info["mean"] > t1_info["mean"]) and disjoint

    sig_th = "มีความแตกต่างอย่างมีนัยสำคัญทางสถิติ (p < 0.05)" if significant_005 else "ไม่พบความแตกต่างอย่างมีนัยสำคัญทางสถิติ (p >= 0.05)"
    hyp_th = (
        "ยืนยันสมมติฐาน: T2 (Bio-NPlus) ดีกว่า T1 (Control) อย่างมีนัยสำคัญตามเกณฑ์ DMRT"
        if hypothesis_t2_gt_t1
        else "ยังไม่ยืนยันความแตกต่าง T2 เทียบ T1 ตามเกณฑ์ DMRT"
    )
    def_th = (
        "ไม่พบอาการขาดไนโตรเจน (0 ต้น)"
        if n_deficiency_count == 0
        else f"พบอาการขาดไนโตรเจน {n_deficiency_count} รายการ (ต้องตรวจสอบ)"
    )
    summary_th = (
        f"ผลวิเคราะห์ RCBD ANOVA ({'รวม ' + str(n_communities) + ' พื้นที่' if analysis_mode == 'combined' else 'รายพื้นที่'}) "
        f"ตัวแปร {metric} สัปดาห์ W{week_no}: F = {f_stat:.2f}, p = {p_value:.4g}, CV = {cv_pct:.2f}% — {sig_th}; {hyp_th}; {def_th}"
    )

    return {
        "analysis_mode": analysis_mode,
        "n_communities": n_communities,
        "metric": metric,
        "week_no": int(week_no),
        "f_stat": round(f_stat, 4),
        "p_value": p_value,
        "significant_005": significant_005,
        "interaction_significant": interaction_sig,
        "cv_pct": round(cv_pct, 2),
        "treatment_means": treatment_means_list,
        "hypothesis_t2_gt_t1": hypothesis_t2_gt_t1,
        "n_deficiency_count": n_deficiency_count,
        "summary_th": summary_th,
        "anova_table": core["anova_table"],
        "dmrt": core["dmrt"],
    }


# ---------------------------------------------------------------------------
# Pre/Post-Test Stratified Analytics (Paired t-test + Hake's Normalized Gain)
# ---------------------------------------------------------------------------

def _paired_stats_block(rows: List[Dict[str, Any]], pass_threshold: float, max_score: float) -> Dict[str, Any]:
    n = len(rows)
    if n == 0:
        return {
            "n_unique_users": 0,
            "pre_mean": 0.0,
            "post_mean": 0.0,
            "mean_diff": 0.0,
            "t_stat": 0.0,
            "df": 0,
            "p_value": 1.0,
            "hake_normalized_gain": 0.0,
            "pass_rate_pct": 0.0,
            "kpi_passed": False,
        }

    pre_vals = [float(r["pre_score"]) for r in rows]
    post_vals = [float(r["post_score"]) for r in rows]
    diffs = [post_vals[i] - pre_vals[i] for i in range(n)]

    pre_mean = sum(pre_vals) / n
    post_mean = sum(post_vals) / n
    mean_diff = sum(diffs) / n

    if n >= 2:
        var_d = sum((d - mean_diff) ** 2 for d in diffs) / (n - 1)
        sd_d = math.sqrt(var_d)
        if sd_d > 1e-12:
            t_stat = mean_diff / (sd_d / math.sqrt(n))
            p_val = t_two_tailed_p(t_stat, n - 1)
        else:
            t_stat = float("inf") if mean_diff > 0 else (float("-inf") if mean_diff < 0 else 0.0)
            p_val = 0.0 if abs(mean_diff) > 1e-12 else 1.0
    else:
        t_stat = 0.0
        p_val = 1.0

    denom_g = max_score - pre_mean
    hake_g = ((post_mean - pre_mean) / denom_g) if denom_g > 1e-12 else 0.0
    pass_count = sum(1 for v in post_vals if v >= pass_threshold)
    pass_rate_pct = (pass_count / n) * 100.0

    return {
        "n_unique_users": n,
        "pre_mean": round(pre_mean, 4),
        "post_mean": round(post_mean, 4),
        "mean_diff": round(mean_diff, 4),
        "t_stat": round(t_stat, 6) if math.isfinite(t_stat) else None,
        "df": max(0, n - 1),
        "p_value": round(p_val, 8),
        "hake_normalized_gain": round(hake_g, 6),
        "hake_gain_level": "high" if hake_g >= 0.70 else ("medium" if hake_g >= 0.30 else "low"),
        "pass_count": pass_count,
        "pass_rate_pct": round(pass_rate_pct, 2),
        "kpi_passed": pass_rate_pct >= pass_threshold,
    }


def pre_post_analysis(
    records: Sequence[Dict[str, Any]],
    pass_threshold: float = 80.0,
    kpi_target_pct: float = 85.0,
    max_score: float = 100.0,
) -> Dict[str, Any]:
    """Compute paired Pre/Post-test statistics stratified dynamically by community & target group.

    Supports both `{user_id, pre, post}` and `{user_id, pre_score, post_score}`.
    Deduplicates strictly by user_id to prevent double-counting enterprise households.
    """
    dedup_map: Dict[Any, Dict[str, Any]] = {}
    duplicates_removed = 0
    for rec in records:
        if rec.get("is_active", True) is False or rec.get("deleted_at") is not None:
            continue
        pre_val = rec.get("pre_score", rec.get("pre"))
        post_val = rec.get("post_score", rec.get("post"))
        if pre_val is None or post_val is None:
            continue
        normalized = dict(rec)
        normalized["pre_score"] = float(pre_val)
        normalized["post_score"] = float(post_val)
        uid = normalized.get("user_id")
        if uid in dedup_map:
            duplicates_removed += 1
        dedup_map[uid] = normalized

    active_rows = list(dedup_map.values())
    overall = _paired_stats_block(active_rows, pass_threshold, max_score)

    by_community: Dict[str, List[Dict[str, Any]]] = {}
    by_group: Dict[str, List[Dict[str, Any]]] = {}
    for r in active_rows:
        cid = str(r.get("community_id", "UNASSIGNED"))
        gid = str(r.get("target_group_id", "DEFAULT"))
        by_community.setdefault(cid, []).append(r)
        by_group.setdefault(gid, []).append(r)

    n_paired = overall["n_unique_users"]
    mean_pre = overall["pre_mean"]
    mean_post = overall["post_mean"]
    mean_gain = overall["mean_diff"]
    hake_g = overall["hake_normalized_gain"]
    t_stat = overall["t_stat"] if overall["t_stat"] is not None else 0.0
    p_value = overall["p_value"]
    significant_005 = (p_value < 0.05) and (mean_gain > 0)
    bcg_pass_count = overall.get("pass_count", 0)
    bcg_pass_rate_pct = overall["pass_rate_pct"]
    meets_85_kpi = bcg_pass_rate_pct >= kpi_target_pct

    sig_th = "คะแนนหลังอบรมเพิ่มขึ้นอย่างมีนัยสำคัญทางสถิติ (p < 0.05)" if significant_005 else "ยังไม่พบความแตกต่างอย่างมีนัยสำคัญ (p >= 0.05)"
    kpi_th = f"ผ่านเกณฑ์เป้าหมายทักษะ BCG (>={kpi_target_pct:.0f}%)" if meets_85_kpi else f"ยังไม่ถึงเกณฑ์เป้าหมาย BCG ({kpi_target_pct:.0f}%)"
    summary_th = (
        f"ผลวิเคราะห์ Pre/Post-Test (n = {n_paired} ราย ไม่นับซ้ำ): "
        f"Pre = {mean_pre:.2f}%, Post = {mean_post:.2f}% (เพิ่มขึ้น +{mean_gain:.2f}%, Hake's <g> = {hake_g:.3f}, "
        f"t = {t_stat:.2f}, p = {p_value:.4g}) — {sig_th}; "
        f"ผ่านเกณฑ์ BCG {bcg_pass_count}/{n_paired} ราย ({bcg_pass_rate_pct:.1f}%) — {kpi_th}"
    )

    return {
        "n_paired": n_paired,
        "mean_pre": round(mean_pre, 2),
        "mean_post": round(mean_post, 2),
        "mean_gain": round(mean_gain, 2),
        "hake_g": round(hake_g, 4),
        "t_stat": round(t_stat, 4),
        "p_value": p_value,
        "significant_005": significant_005,
        "bcg_pass_count": bcg_pass_count,
        "bcg_pass_rate_pct": round(bcg_pass_rate_pct, 2),
        "meets_85_kpi": meets_85_kpi,
        "summary_th": summary_th,
        "pass_threshold_pct": pass_threshold,
        "kpi_target_pct": kpi_target_pct,
        "duplicates_removed": duplicates_removed,
        "n_active_communities": len(by_community),
        "overall": overall,
        "by_community": {
            cid: _paired_stats_block(rows, pass_threshold, max_score)
            for cid, rows in sorted(by_community.items())
        },
        "by_target_group": {
            gid: _paired_stats_block(rows, pass_threshold, max_score)
            for gid, rows in sorted(by_group.items())
        },
    }
