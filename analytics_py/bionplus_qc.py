"""Bio-NPlus Lab & Community Enterprise Quality Control (F4 QC Gate) Evaluator.

Implements Section 2.3 and Falsifier F4 of docs/02-ai-engine-and-scientific-specs.md
for RBRU Bio-NPlus (Pseudomonas vlassakiae PND2-3 + Alcaligenes nematophilus SND3-3).
Pure Python stdlib only.
"""

from __future__ import annotations

import math
from typing import Any, Dict, List


# F4 Bio-NPlus Pass/Fail Thresholds
MIN_CFU_PER_ML = 1.0e8
MIN_AMMONIUM_MG_L = 15.0
OPTIMAL_CONSORTIUM_AMMONIUM_MG_L = 20.0
MIN_PH = 5.5
MAX_PH = 7.8
MIN_SHELF_LIFE_DAYS = 90


def evaluate_bionplus_qc(payload: Dict[str, Any]) -> Dict[str, Any]:
    """Evaluate a Bio-NPlus QC test against F4 scientific thresholds.

    Decision rules:
      - If is_contamination_free is False -> 'failed' (must reject/destroy batch)
      - Else if all 5 checks pass (CFU >= 1e8, NH4+ >= 15.0, contamination-free,
        5.5 <= pH <= 7.8, shelf_life_days >= 90) -> 'passed' (unlocks QR & distribution)
      - Else -> 'quarantined' (hold batch, CAPA investigation required)
    """
    cfu = float(payload.get("cfu_per_ml", 0.0))
    ammonium = float(payload.get("ammonium_mg_l", 0.0))
    raw_clean = payload.get("is_contamination_free", False)
    if isinstance(raw_clean, str):
        is_clean = raw_clean.strip().lower() in ("1", "true", "yes", "pass", "passed")
    else:
        is_clean = bool(raw_clean)
    ph = float(payload.get("ph_value", 0.0))
    shelf_days = int(float(payload.get("shelf_life_days", 0)))
    strain_formula = str(payload.get("strain_formula", "PND2-3+SND3-3")).strip()

    cfu_ok = cfu >= MIN_CFU_PER_ML
    ammonium_ok = ammonium >= MIN_AMMONIUM_MG_L
    clean_ok = is_clean is True
    ph_ok = MIN_PH <= ph <= MAX_PH
    shelf_ok = shelf_days >= MIN_SHELF_LIFE_DAYS

    reasons: List[str] = []
    if not clean_ok:
        reasons.append(
            "พบการปนเปื้อนเชื้อราหรือแบคทีเรียแปลกปลอม (Contamination detected) — ต้องทำลายล็อตและล้างฆ่าเชื้อถังหมักใหม่"
        )
    if not cfu_ok:
        reasons.append(
            f"ปริมาณเซลล์มีชีวิตต่ำกว่าเกณฑ์ ({cfu:.2e} < 1.00e+08 CFU/mL)"
        )
    if not ammonium_ok:
        reasons.append(
            f"ความสามารถสร้างแอมโมเนียมต่ำกว่าเกณฑ์ ({ammonium:.2f} < {MIN_AMMONIUM_MG_L:.1f} mg/L)"
        )
    if not ph_ok:
        reasons.append(
            f"ค่า pH อยู่นอกช่วงมาตรฐาน ({ph:.2f} ไม่อยู่ในช่วง {MIN_PH:.1f}–{MAX_PH:.1f})"
        )
    if not shelf_ok:
        reasons.append(
            f"อายุการเก็บรักษาต่ำกว่าเกณฑ์มาตรฐาน ({shelf_days} < {MIN_SHELF_LIFE_DAYS} วัน)"
        )

    advisories: List[str] = []
    if (
        clean_ok
        and ammonium_ok
        and "SND3-3" in strain_formula.upper()
        and ammonium < OPTIMAL_CONSORTIUM_AMMONIUM_MG_L
    ):
        advisories.append(
            f"สูตรผสม PND2-3+SND3-3 ผ่านเกณฑ์ขั้นต่ำ ({ammonium:.2f} mg/L) แต่ต่ำกว่าค่าศักยภาพสูงสุด 20.0 mg/L แนะนำตรวจความแข็งแรงหัวเชื้อตั้งต้นรอบถัดไป"
        )

    if not clean_ok:
        status = "failed"
        capa_th = "ทำลายล็อต (REJECTED/FAILED) ห้ามแจกจ่ายเด็ดขาด และดำเนินการล้างฆ่าเชื้อถังหมักและตรวจสอบแหล่งกากน้ำตาลใหม่ทั้งหมด"
    elif cfu_ok and ammonium_ok and ph_ok and shelf_ok:
        status = "passed"
        capa_th = "ผ่านเกณฑ์มาตรฐาน RBRU Bio-NPlus ครบทุกข้อ ปลดล็อกรหัส QR Traceability และอนุญาตให้แจกจ่ายใช้งานได้"
    else:
        status = "quarantined"
        capa_th = "กักกันล็อต (QUARANTINED) ห้ามแจกจ่ายออกนอกห้องปฏิบัติการ/วิสาหกิจ ตรวจสอบอุณหภูมิ เวลาหมัก และความบริสุทธิ์หัวเชื้อตั้งต้น"

    log10_cfu = math.log10(cfu) if cfu > 0.0 else 0.0
    qr_unlocked = status == "passed"

    return {
        "qc_status": status,
        "batch_qc_status": status,
        "qr_unlocked": qr_unlocked,
        "passed_all_checks": qr_unlocked,
        "checks": {
            "cfu_ok": cfu_ok,
            "ammonium_ok": ammonium_ok,
            "contamination_free_ok": clean_ok,
            "ph_ok": ph_ok,
            "shelf_life_ok": shelf_ok,
        },
        "metrics": {
            "cfu_per_ml": cfu,
            "log10_cfu": round(log10_cfu, 4),
            "ammonium_mg_l": round(ammonium, 4),
            "is_contamination_free": clean_ok,
            "ph_value": round(ph, 2),
            "shelf_life_days": shelf_days,
            "strain_formula": strain_formula,
        },
        "reasons": reasons,
        "advisories": advisories,
        "capa_action_th": capa_th,
    }
