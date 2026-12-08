(function () {
  'use strict';
  const { apiRequest, apiUrl, Auth, escapeHtml, formatTHB, showToast } = window.AcadAPI;

  const COLORS = {
    T1: '#64748b',
    T2: '#10b981',
    T3: '#f97316',
    T4: '#0369a1'
  };

  let allMeasurements = [];
  document.getElementById('m_date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('export-rcbd-csv').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'rcbd' });

  function refreshAuthUI() {
    const user = Auth.getUser();
    const loggedIn = Boolean(user && Auth.getToken());
    document.getElementById('rcbd-login-card').classList.toggle('hidden', loggedIn);
    document.getElementById('rcbd-user-badge').classList.toggle('hidden', !loggedIn);
    document.getElementById('rcbd-logout-btn').classList.toggle('hidden', !loggedIn);
    if (loggedIn) {
      document.getElementById('rcbd-user-badge').textContent = `${user.full_name || user.username} (${user.role})`;
    }
  }

  document.getElementById('rcbd-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('rcbd-id').value, document.getElementById('rcbd-pin').value);
      showToast('เข้าสู่ระบบนักวิจัยเรียบร้อย', 'success');
      refreshAuthUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('rcbd-logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    refreshAuthUI();
  });

  async function loadTrials() {
    try {
      const res = await apiRequest('/v1/rcbd/trials', { auth: true });
      const d = res.data || {};
      const sum = d.summary || {};
      const trials = d.trials || [];

      document.getElementById('kpi-trials').textContent = `${sum.active_trials ?? trials.length} พื้นที่`;
      document.getElementById('kpi-units').textContent = `${sum.total_plot_units ?? 0} หน่วย`;
      document.getElementById('kpi-meas').textContent = String(sum.measurements_count ?? 0);

      const labCnt = Number(sum.lab_samples_count ?? 0);
      const labTarget = Number(sum.lab_samples_target ?? 48);
      document.getElementById('kpi-lab').textContent = `${labCnt} / ${labTarget}`;
      document.getElementById('bar-lab').style.width = `${Math.min(100, Math.round((labCnt / labTarget) * 100))}%`;

      const ndef = Number(sum.n_deficiency_cases ?? 0);
      const ndefEl = document.getElementById('kpi-ndef');
      ndefEl.textContent = `${ndef} ราย`;
      ndefEl.style.color = ndef === 0 ? '#1b5e20' : '#b91c1c';

      const sel = document.getElementById('filter-trial');
      const prev = sel.value;
      sel.innerHTML = '<option value="">รวมทุกพื้นที่ (Combined Multi-Community)</option>' +
        trials.map((t) => `<option value="${escapeHtml(t.id)}">${escapeHtml(t.trial_code || '')} — ${escapeHtml(t.community_name || t.site_name || t.title_th || '')}</option>`).join('');
      if (prev) sel.value = prev;
    } catch (err) {
      showToast('โหลดข้อมูลแปลง RCBD ไม่สำเร็จ: ' + err.message, 'warn');
    }
  }

  async function loadMeasurements() {
    const trialId = document.getElementById('filter-trial').value;
    try {
      const res = await apiRequest('/v1/rcbd/measurements', {
        auth: true,
        query: trialId ? { trial_id: trialId } : null
      });
      allMeasurements = res.data || [];
      populateUnitSelector(allMeasurements);
      renderSvgChart();
      renderMeasurementsTable();
    } catch (err) {
      document.getElementById('meas-tbody').innerHTML = `<tr><td colspan="8" class="muted">โหลดข้อมูลไม่สำเร็จ: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function populateUnitSelector(rows) {
    const unitSel = document.getElementById('m_unit');
    const seen = new Map();
    rows.forEach((r) => {
      if (r.plot_unit_id && !seen.has(r.plot_unit_id)) {
        seen.set(r.plot_unit_id, `${r.trial_code || ''} | ${r.treatment_code} Rep ${r.replicate_no} (${r.tree_tag || '#' + r.plot_unit_id})`);
      }
    });
    if (seen.size) {
      unitSel.innerHTML = Array.from(seen.entries())
        .sort((a, b) => a[0] - b[0])
        .map(([id, label]) => `<option value="${escapeHtml(id)}">${escapeHtml(label)}</option>`)
        .join('');
    } else if (!unitSel.options.length) {
      unitSel.innerHTML = '<option value="1">Unit #1 (T1 Rep 1)</option>';
    }
  }

  function renderSvgChart() {
    const container = document.getElementById('rcbd-svg-chart');
    const metric = document.getElementById('filter-metric').value;
    const metricLabel = document.getElementById('filter-metric').selectedOptions[0]?.textContent || metric;
    const weeks = [0, 4, 8, 12, 16];
    const treatments = ['T1', 'T2', 'T3', 'T4'];

    // Compute mean per (treatment, week)
    const series = {};
    let minVal = Infinity;
    let maxVal = -Infinity;

    treatments.forEach((tr) => {
      series[tr] = weeks.map((w) => {
        const vals = allMeasurements
          .filter((r) => r.treatment_code === tr && Number(r.week_no) === w && r[metric] !== null && r[metric] !== undefined && r[metric] !== '')
          .map((r) => Number(r[metric]));
        if (!vals.length) return null;
        const mean = vals.reduce((a, b) => a + b, 0) / vals.length;
        if (mean < minVal) minVal = mean;
        if (mean > maxVal) maxVal = mean;
        return mean;
      });
    });

    if (!isFinite(minVal) || !isFinite(maxVal)) {
      container.innerHTML = '<p class="muted" style="text-align:center; padding:1.5rem;">ยังไม่มีข้อมูลสำหรับตัวแปรที่เลือก</p>';
      return;
    }

    const pad = (maxVal - minVal) * 0.15 || 1;
    const yMin = Math.max(0, minVal - pad);
    const yMax = maxVal + pad;

    const W = 760;
    const H = 280;
    const ml = 62;
    const mr = 24;
    const mt = 32;
    const mb = 44;
    const pw = W - ml - mr;
    const ph = H - mt - mb;

    const xAt = (i) => ml + (i / (weeks.length - 1)) * pw;
    const yAt = (v) => mt + ph - ((v - yMin) / (yMax - yMin || 1)) * ph;

    let gridSvg = '';
    for (let g = 0; g <= 4; g++) {
      const val = yMin + (g / 4) * (yMax - yMin);
      const y = yAt(val);
      gridSvg += `<line x1="${ml}" y1="${y.toFixed(1)}" x2="${W - mr}" y2="${y.toFixed(1)}" stroke="#e5ece6" stroke-dasharray="4 4"/>`;
      gridSvg += `<text x="${ml - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end" font-size="11" fill="#465a4c">${val.toFixed(1)}</text>`;
    }

    let xLabels = weeks.map((w, i) =>
      `<text x="${xAt(i).toFixed(1)}" y="${H - 14}" text-anchor="middle" font-size="12" font-weight="600" fill="#142218">W${w}</text>`
    ).join('');

    let linesSvg = '';
    treatments.forEach((tr) => {
      const color = COLORS[tr];
      const pts = [];
      let dots = '';
      series[tr].forEach((v, i) => {
        if (v === null) return;
        const x = xAt(i).toFixed(1);
        const y = yAt(v).toFixed(1);
        pts.push(`${x},${y}`);
        dots += `<circle cx="${x}" cy="${y}" r="4.5" fill="${color}" stroke="#fff" stroke-width="1.5"><title>${tr} W${weeks[i]}: ${v.toFixed(2)}</title></circle>`;
      });
      if (pts.length > 1) {
        linesSvg += `<polyline fill="none" stroke="${color}" stroke-width="2.8" points="${pts.join(' ')}"/>`;
      }
      linesSvg += dots;
    });

    const legend = treatments.map((tr, i) => {
      const lx = ml + i * 165;
      return `<rect x="${lx}" y="8" width="12" height="12" rx="3" fill="${COLORS[tr]}"/><text x="${lx + 17}" y="18" font-size="11.5" font-weight="600" fill="#142218">${tr}</text>`;
    }).join('');

    container.innerHTML = `
      <div style="font-weight:700; margin-bottom:0.35rem;">แนวโน้ม 16 สัปดาห์: ${escapeHtml(metricLabel)}</div>
      <svg viewBox="0 0 ${W} ${H}" style="width:100%; max-width:${W}px; height:auto; display:block; margin:0 auto;">
        ${legend}
        ${gridSvg}
        <line x1="${ml}" y1="${mt}" x2="${ml}" y2="${H - mb}" stroke="#94a3b8"/>
        <line x1="${ml}" y1="${H - mb}" x2="${W - mr}" y2="${H - mb}" stroke="#94a3b8"/>
        ${xLabels}
        ${linesSvg}
      </svg>
    `;
  }

  function renderMeasurementsTable() {
    const tbody = document.getElementById('meas-tbody');
    if (!allMeasurements.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="muted">ยังไม่มีข้อมูลวัดผล</td></tr>';
      return;
    }
    tbody.innerHTML = allMeasurements.slice(0, 40).map((r) => `
      <tr>
        <td><strong>${escapeHtml(r.trial_code || '')}</strong><div class="muted">${escapeHtml(r.community_name || '')} • ${escapeHtml(r.tree_tag || 'Rep ' + r.replicate_no)}</div></td>
        <td><span class="badge" style="background:${COLORS[r.treatment_code] || '#1b5e20'}; color:#fff;">${escapeHtml(r.treatment_code)}</span></td>
        <td>W${escapeHtml(r.week_no)}</td>
        <td class="text-right">${r.soil_avail_n ?? '-'}</td>
        <td class="text-right">${r.rhizosphere_cfu_log10 ?? '-'}</td>
        <td class="text-right">${r.leaf_n_pct ?? '-'}</td>
        <td class="text-right">${r.spad_value ?? '-'}</td>
        <td class="text-right">${r.chem_fert_cost_per_rai !== null && r.chem_fert_cost_per_rai !== undefined ? formatTHB(r.chem_fert_cost_per_rai) : '-'}</td>
      </tr>
    `).join('');
  }

  // Run ANOVA + DMRT
  document.getElementById('run-anova-btn').addEventListener('click', async () => {
    if (!Auth.getToken()) {
      showToast('กรุณาเข้าสู่ระบบนักวิจัย (PIN 6 หลัก) ก่อนรัน ANOVA', 'warn');
      return;
    }
    const trialVal = document.getElementById('filter-trial').value;
    const payload = {
      trial_id: trialVal ? Number(trialVal) : null,
      week_no: Number(document.getElementById('filter-week').value),
      metric: document.getElementById('filter-metric').value
    };
    const box = document.getElementById('anova-result-box');
    box.classList.remove('hidden');
    box.innerHTML = '<p class="muted">กำลังคำนวณ RCBD ANOVA + DMRT ด้วย Python Scientific Engine...</p>';

    try {
      const res = await apiRequest('/v1/rcbd/analyze', { method: 'POST', body: payload, auth: true });
      const d = res.data || {};
      const means = d.treatment_means || [];
      box.innerHTML = `
        <div class="alert">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <strong>ผลวิเคราะห์ RCBD ANOVA + DMRT (${escapeHtml(d.analysis_mode)} • ${escapeHtml(d.metric)} • W${escapeHtml(d.week_no)})</strong>
            <span class="badge ${d.significant_005 ? 'badge-green' : 'badge-amber'}">${d.significant_005 ? 'มีนัยสำคัญทางสถิติ (p < 0.05)' : 'ไม่แตกต่างทางสถิติ (p ≥ 0.05)'}</span>
          </div>
          <div class="grid-4" style="margin:0.75rem 0;">
            <div><strong>F-statistic:</strong> ${escapeHtml(d.f_stat)}</div>
            <div><strong>p-value:</strong> ${escapeHtml(d.p_value)}</div>
            <div><strong>%CV:</strong> ${escapeHtml(d.cv_pct)}%</div>
            <div><strong>T2 > T1:</strong> <span class="badge ${d.hypothesis_t2_gt_t1 ? 'badge-green' : 'badge-amber'}">${d.hypothesis_t2_gt_t1 ? 'ผ่านสมมติฐาน' : 'รอข้อมูลเพิ่ม'}</span></div>
          </div>
          <p style="margin:0.35rem 0 0.7rem;">${escapeHtml(d.summary_th || '')}</p>
          <div class="table-wrap" style="background:#fff; border-radius:8px;">
            <table>
              <thead><tr><th>กรรมวิธี (Treatment)</th><th class="text-right">ค่าเฉลี่ย ± SD</th><th class="text-right">จำนวนซ้ำ (n)</th><th>กลุ่ม DMRT</th></tr></thead>
              <tbody>
                ${means.map((m) => `
                  <tr>
                    <td><strong>${escapeHtml(m.treatment)}</strong></td>
                    <td class="text-right">${Number(m.mean || 0).toFixed(2)} ± ${Number(m.sd || 0).toFixed(2)}</td>
                    <td class="text-right">${escapeHtml(m.n)}</td>
                    <td><span class="badge badge-blue">${escapeHtml(m.dmrt_group || '-')}</span></td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        </div>
      `;
      showToast('วิเคราะห์ RCBD ANOVA + DMRT สำเร็จ', 'success');
      loadAnovaHistory();
    } catch (err) {
      box.innerHTML = `<div class="alert alert-danger">วิเคราะห์ไม่สำเร็จ: ${escapeHtml(err.message)}</div>`;
    }
  });

  async function loadAnovaHistory() {
    const tbody = document.getElementById('anova-history-tbody');
    try {
      const res = await apiRequest('/v1/rcbd/anova-history', { auth: true });
      const rows = res.data || [];
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีประวัติการรัน ANOVA</td></tr>';
        return;
      }
      tbody.innerHTML = rows.slice(0, 10).map((r) => `
        <tr>
          <td><strong>${escapeHtml(r.metric_name || r.metric || '')}</strong><div class="muted">${escapeHtml(r.analysis_mode || '')}</div></td>
          <td>W${escapeHtml(r.week_no)}</td>
          <td>F=${escapeHtml(r.f_stat)}<div class="muted">p=${escapeHtml(r.p_value)}</div></td>
          <td><span class="badge ${Number(r.significant_005 ?? r.is_significant) ? 'badge-green' : 'badge-amber'}">${Number(r.significant_005 ?? r.is_significant) ? 'p < 0.05' : 'ns'}</span></td>
        </tr>
      `).join('');
    } catch {
      tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีประวัติการรัน ANOVA</td></tr>';
    }
  }

  document.getElementById('meas-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) return showToast('กรุณาเข้าสู่ระบบก่อนบันทึกข้อมูล', 'warn');
    const payload = {
      plot_unit_id: Number(document.getElementById('m_unit').value),
      week_no: Number(document.getElementById('m_week').value),
      measured_date: document.getElementById('m_date').value,
      soil_avail_n: Number(document.getElementById('m_n').value),
      soil_ext_p: Number(document.getElementById('m_p').value),
      soil_exch_k: Number(document.getElementById('m_k').value),
      soil_om_pct: Number(document.getElementById('m_om').value),
      soil_ph: Number(document.getElementById('m_ph').value),
      leaf_n_pct: Number(document.getElementById('m_leaf_n').value),
      rhizosphere_cfu_log10: Number(document.getElementById('m_cfu').value),
      leaf_flush_score: Number(document.getElementById('m_flush').value),
      spad_value: Number(document.getElementById('m_spad').value),
      chem_fert_cost_per_rai: Number(document.getElementById('m_cost').value),
      n_deficiency_symptom: Number(document.getElementById('m_ndef').value),
      is_lab_sample: Number(document.getElementById('m_lab').value)
    };
    try {
      await apiRequest('/v1/rcbd/measurements', { method: 'POST', body: payload, auth: true });
      showToast('บันทึกข้อมูลวัดผล RCBD เรียบร้อย', 'success');
      loadTrials();
      loadMeasurements();
    } catch (err) {
      showToast('บันทึกไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('filter-trial').addEventListener('change', loadMeasurements);
  document.getElementById('filter-metric').addEventListener('change', renderSvgChart);
  document.getElementById('refresh-rcbd-btn').addEventListener('click', () => { loadTrials(); loadMeasurements(); loadAnovaHistory(); });

  refreshAuthUI();
  loadTrials();
  loadMeasurements();
  loadAnovaHistory();
})();
