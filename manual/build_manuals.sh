#!/usr/bin/env bash
set -euo pipefail

XELATEX="/Library/TeX/texbin/xelatex"
MAKEINDEX="/Library/TeX/texbin/makeindex"
BASE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

MANUALS=(
  "manual_01_farmer_bionplus"
  "manual_02_social_engineer_rcbd"
  "manual_03_admin_cms_ops"
)

echo "============================================================"
echo " AcadServ2027 Academic B5 XeLaTeX Manual Suite Builder"
echo "============================================================"

FAIL=0
for m in "${MANUALS[@]}"; do
  DIR="${BASE_DIR}/${m}"
  if [[ ! -f "${DIR}/main.tex" ]]; then
    echo "[SKIP] ${m}/main.tex not found"
    FAIL=1
    continue
  fi

  echo ""
  echo ">>> Compiling ${m} ..."
  pushd "${DIR}" >/dev/null

  "${XELATEX}" -interaction=nonstopmode -halt-on-error main.tex >/dev/null || { echo "[FAIL] Pass 1 failed for ${m}"; grep -n "^!" main.log | head -20; FAIL=1; popd >/dev/null; continue; }
  if [[ -f main.idx ]]; then
    "${MAKEINDEX}" main.idx >/dev/null || true
  fi
  "${XELATEX}" -interaction=nonstopmode -halt-on-error main.tex >/dev/null || { echo "[FAIL] Pass 2 failed for ${m}"; grep -n "^!" main.log | head -20; FAIL=1; popd >/dev/null; continue; }
  "${XELATEX}" -interaction=nonstopmode -halt-on-error main.tex >/dev/null || { echo "[FAIL] Pass 3 failed for ${m}"; grep -n "^!" main.log | head -20; FAIL=1; popd >/dev/null; continue; }

  ERR_CNT=$(grep -c "^!" main.log || true)
  MISS_CNT=$(grep -c "Missing character" main.log || true)
  PAGES=$(grep -oE "Output written on main\.pdf \([0-9]+ pages" main.log | grep -oE "[0-9]+" | tail -1 || echo "?")

  echo "[OK] ${m}/main.pdf -> ${PAGES} pages | Fatal Errors: ${ERR_CNT} | Missing Chars: ${MISS_CNT}"
  if [[ "${ERR_CNT}" -gt 0 || "${MISS_CNT}" -gt 0 ]]; then
    grep -n "Missing character" main.log | head -10 || true
    FAIL=1
  fi

  popd >/dev/null
done

echo ""
echo "============================================================"
if [[ "${FAIL}" -eq 0 ]]; then
  echo " ALL 3 ACADEMIC B5 MANUALS COMPILED CLEANLY (0 ERRORS)!"
else
  echo " BUILD COMPLETED WITH WARNINGS/ERRORS (exit 1)"
  exit 1
fi
