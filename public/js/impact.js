(function () {
  'use strict';
  const { apiRequest, apiUrl, Auth, escapeHtml, formatTHB, showToast } = window.AcadAPI;

  document.getElementById('gvh_date').value = new Date().toISOString().slice(0, 10);

  const EXPORT_DATASETS = [
    { key: 'budget', label: '1. งบประมาณ (Budget 280k)' },
    { key: 'registrations', label: '2. ผู้สมัครออนไลน์' },
    { key: 'fertilizer_logs', label: '3. สมุดบันทึกปุ๋ยเกษตรกร' },
    { key: 'bionplus', label: '4. รุ่นผลิต Bio-NPlus & QC' },
    { key: 'checkins', label: '5. เช็กชื่อภาคสนาม GPS/QR' },
    { key: 'form_submissions', label: '6. คำตอบแบบสำรวจไดนามิก' },
    { key: 'rcbd', label: '7. ข้อมูลแปลงทดสอบ RCBD' },
    { key: 'training', label: '8. ผลอบรม BCG Pre/Post' },
    { key: 'gvh', label: '9. แบบประเมิน GVH (ทปอ.)' },
    { key: 'sroi', label: '10. บัญชีผลตอบแทน SROI' }
  ];

  function renderExportCenter() {
    document.getElementById('export-center-grid').innerHTML = EXPORT_DATASETS.map((ds) => `
      <a class="btn btn-outline btn-sm" style="justify-content:flex-start;" href="${escapeHtml(apiUrl('/v1/analytics/summary', { format: 'csv', dataset: ds.key }))}" target="_blank">
        CSV • ${escapeHtml(ds.label)}
      </a>
    `).join('');
  }

  function refreshAuthUI() {
    const user = Auth.getUser();
    const token = Auth.getToken();
    const loggedIn = Boolean(user && token);

    document.getElementById('imp-login-card').classList.toggle('hidden', loggedIn);
    document.getElementById('imp-user-badge').classList.toggle('hidden', !loggedIn);
    document.getElementById('imp-logout-btn').classList.toggle('hidden', !loggedIn);

    const canGvh = Boolean(loggedIn && ['pi_admin', 'researcher', 'social_engineer'].includes(user.role));
    const canSroi = Boolean(loggedIn && ['pi_admin', 'researcher'].includes(user.role));

    document.getElementById('impact-entry-section').classList.toggle('hidden', !canGvh);
    document.getElementById('gvh-form-card').classList.toggle('hidden', !canGvh);
    document.getElementById('sroi-form-card').classList.toggle('hidden', !canSroi);

    if (loggedIn) {
      const modeTag = user.role === 'executive_mou' ? ' (Read-Only MOU)' : '';
      document.getElementById('imp-user-badge').textContent = `${user.full_name || user.username} • ${user.role}${modeTag}`;
    }
  }

  document.getElementById('imp-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('imp-id').value, document.getElementById('imp-pin').value);
      showToast('เข้าสู่ระบบผู้บริหาร/นักวิจัยเรียบร้อย', 'success');
      refreshAuthUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('imp-logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    refreshAuthUI();
  });

  async function loadOverview() {
    try {
      const res = await apiRequest('/v1/impact/overview');
      const d = res.data || {};
      const gvh = d.gvh || {};
      const sroi = d.sroi || {};
      const carbon = d.carbon_supplementary || {};
      const sc = d.scorecard || {};
      const quarters = d.quarters || { Q1: 65000, Q2: 90000, Q3: 97000, Q4: 28000 };
      const liveBudget = Number(d.live_budget_thb ?? sroi.total_investment_thb ?? 280000);

      // Hero KPIs
      const gvhPct = Number(gvh.pct_increase || 0);
      document.getElementById('hero-gvh').textContent = `+${gvhPct.toFixed(1)}%`;
      document.getElementById('hero-gvh-sub').textContent = `Pre ${Number(gvh.pre_mean || 0).toFixed(1)} → Post ${Number(gvh.post_mean || 0).toFixed(1)} (n=${gvh.n_paired || 0})`;

      const sroiRatio = Number(sroi.sroi_ratio || 0);
      document.getElementById('hero-sroi').textContent = `${sroiRatio.toFixed(2)}x`;
      document.getElementById('hero-sroi-sub').textContent = `NPV ${formatTHB(sroi.net_present_value_thb || 0)} บ. / งบสด ${formatTHB(liveBudget)} บ.`;

      document.getElementById('hero-budget').textContent = `${formatTHB(liveBudget)} บ.`;
      document.getElementById('hero-co2').textContent = `${Number(carbon.co2e_saved_tons || 0).toFixed(2)} ตัน`;
      document.getElementById('hero-co2-sub').textContent = `ลด N เคมี ${formatTHB(carbon.n_saved_kg || 0)} กก. (${formatTHB(carbon.co2e_saved_kg || 0)} kg CO₂e)`;

      // SROI Breakdown & Audit Trail
      const sroiBadge = document.getElementById('sroi-kpi-badge');
      sroiBadge.className = sroi.meets_15x_kpi ? 'badge badge-green' : 'badge badge-amber';
      sroiBadge.textContent = sroi.meets_15x_kpi ? 'ผ่านเกณฑ์ SROI ≥ 1.5x' : 'ต่ำกว่าเกณฑ์ 1.5x';

      const gvhBadge = document.getElementById('gvh-kpi-badge');
      gvhBadge.className = gvh.meets_15_kpi ? 'badge badge-green' : 'badge badge-amber';
      gvhBadge.textContent = gvh.meets_15_kpi ? `ผ่านเกณฑ์ GVH (+${gvhPct.toFixed(1)}% ≥ 15%)` : 'รอเก็บข้อมูลเพิ่ม';

      const bd = sroi.breakdown || {};
      document.getElementById('sroi-breakdown-grid').innerHTML = `
        <div class="kpi-card"><div class="kpi-label">ประหยัดค่าปุ๋ยเคมี (ใบเสร็จจริง)</div><div class="kpi-value" style="font-size:1.3rem;">${formatTHB(bd.chem_fert_saving_thb || 0)} บ.</div></div>
        <div class="kpi-card" style="border-left-color:#f97316;"><div class="kpi-label">มูลค่าหัวเชื้อขยายเองวิสาหกิจฯ</div><div class="kpi-value" style="font-size:1.3rem; color:#c2410c;">${formatTHB(bd.enterprise_starter_value_thb || 0)} บ.</div></div>
        <div class="kpi-card" style="border-left-color:#10b981;"><div class="kpi-label">ผลประโยชน์สุทธิ NPV / งบลงทุนสด</div><div class="kpi-value" style="font-size:1.3rem; color:#047857;">${formatTHB(sroi.net_present_value_thb || 0)} บ.</div></div>
      `;
      document.getElementById('sroi-hash').textContent = sroi.evidence_hash || '-';
      document.getElementById('carbon-note').textContent = carbon.note_th || 'ผลประโยชน์ร่วมลดก๊าซเรือนกระจก (IPCC Tier 1) แยกจากตัวเศษ SROI หลักเพื่อคงหลัก Conservative Valuation';

      // Charts
      renderGvhChart(gvh.by_community || []);
      renderBudgetChart(quarters, liveBudget);

      // Scorecard
      document.getElementById('scorecard-grid').innerHTML = `
        <div class="kpi-card"><div class="kpi-label">เกษตรกรเป้าหมาย (ไม่นับซ้ำ)</div><div class="kpi-value">${escapeHtml(sc.unique_farmers ?? 60)} ราย</div><div class="kpi-sub">ทักษะ BCG ผ่าน ${Number(sc.bcg_competency_pct || 0).toFixed(1)}%</div></div>
        <div class="kpi-card" style="border-left-color:#10b981;"><div class="kpi-label">ลดปุ๋ยเคมี N / ลดต้นทุน</div><div class="kpi-value">-${escapeHtml(sc.n_reduction_pct ?? 25)}% / -${escapeHtml(sc.cost_reduction_pct ?? 20)}%</div><div class="kpi-sub">RCBD แล็บ ${escapeHtml(sc.rcbd_lab_samples ?? 48)} / 48 ตัวอย่าง</div></div>
        <div class="kpi-card" style="border-left-color:#f97316;"><div class="kpi-label">ปุ๋ยชีวภาพ Bio-NPlus</div><div class="kpi-value">${escapeHtml(sc.bio_sets_produced ?? 0)} ชุด</div><div class="kpi-sub">รุ่นวิสาหกิจผ่าน QC ${escapeHtml(sc.enterprise_batches_passed ?? 0)} รุ่น</div></div>
        <div class="kpi-card" style="border-left-color:#0369a1;"><div class="kpi-label">บูรณาการ &amp; ภาคี MOU</div><div class="kpi-value">${escapeHtml(sc.mou_partners ?? 2)} MOU / ${escapeHtml(sc.integrated_courses ?? 3)} วิชา</div><div class="kpi-sub">นศ.วิศวกรสังคม ${escapeHtml(sc.social_engineers ?? 12)} คน</div></div>
      `;
    } catch (err) {
      showToast('โหลดข้อมูลผู้บริหารไม่สำเร็จ: ' + err.message, 'warn');
    }
  }

  function renderGvhChart(byComm) {
    const el = document.getElementById('gvh-svg-chart');
    if (!byComm.length) {
      el.innerHTML = '<p class="muted">ยังไม่มีข้อมูล GVH รายชุมชน</p>';
      return;
    }
    const W = 480;
    const H = 220;
    const ml = 42;
    const mb = 44;
    const mt = 28;
    const ph = H - mt - mb;
    const groupW = (W - ml - 20) / byComm.length;

    let bars = '';
    byComm.forEach((c, i) => {
      const gx = ml + i * groupW + 16;
      const preH = Math.max(2, (Number(c.pre_mean || 0) / 100) * ph);
      const postH = Math.max(2, (Number(c.post_mean || 0) / 100) * ph);
      const bw = Math.min(42, (groupW - 36) / 2);

      bars += `<rect x="${gx}" y="${mt + ph - preH}" width="${bw}" height="${preH}" rx="4" fill="#94a3b8"/>`;
      bars += `<text x="${gx + bw / 2}" y="${mt + ph - preH - 4}" text-anchor="middle" font-size="10.5" fill="#475569">${Number(c.pre_mean || 0).toFixed(1)}</text>`;

      bars += `<rect x="${gx + bw + 8}" y="${mt + ph - postH}" width="${bw}" height="${postH}" rx="4" fill="#10b981"/>`;
      bars += `<text x="${gx + bw + 8 + bw / 2}" y="${mt + ph - postH - 4}" text-anchor="middle" font-size="10.5" font-weight="700" fill="#047857">${Number(c.post_mean || 0).toFixed(1)}</text>`;

      const shortName = String(c.community_name || `ชุมชน #${c.community_id}`).slice(0, 18);
      bars += `<text x="${gx + bw + 4}" y="${H - 22}" text-anchor="middle" font-size="11" font-weight="600" fill="#142218">${escapeHtml(shortName)}</text>`;
      bars += `<text x="${gx + bw + 4}" y="${H - 8}" text-anchor="middle" font-size="10" fill="#047857">+${Number(c.pct_increase || 0).toFixed(1)}% (n=${c.n_paired || 0})</text>`;
    });

    el.innerHTML = `
      <svg viewBox="0 0 ${W} ${H}" style="width:100%; max-width:${W}px; height:auto; display:block; margin:0 auto;">
        <rect x="${ml}" y="6" width="10" height="10" rx="2" fill="#94a3b8"/><text x="${ml + 14}" y="15" font-size="11" fill="#475569">Pre-Project</text>
        <rect x="${ml + 92}" y="6" width="10" height="10" rx="2" fill="#10b981"/><text x="${ml + 106}" y="15" font-size="11" fill="#047857">Post-Project</text>
        <line x1="${ml}" y1="${mt + ph}" x2="${W - 10}" y2="${mt + ph}" stroke="#94a3b8"/>
        ${bars}
      </svg>
    `;
  }

  function renderBudgetChart(quarters, total) {
    const el = document.getElementById('budget-svg-chart');
    const qs = ['Q1', 'Q2', 'Q3', 'Q4'];
    const vals = qs.map((q) => Number(quarters[q] || 0));
    const maxV = Math.max(...vals, 1);
    const W = 480;
    const H = 220;
    const ml = 36;
    const mb = 42;
    const mt = 28;
    const ph = H - mt - mb;
    const step = (W - ml - 20) / 4;
    const colors = ['#1b5e20', '#10b981', '#0369a1', '#f97316'];

    const bars = qs.map((q, i) => {
      const v = vals[i];
      const bh = Math.max(4, (v / maxV) * ph);
      const x = ml + i * step + 18;
      const bw = Math.min(64, step - 28);
      const pct = total > 0 ? Math.round((v / total) * 100) : 0;
      return `
        <rect x="${x}" y="${mt + ph - bh}" width="${bw}" height="${bh}" rx="6" fill="${colors[i]}"/>
        <text x="${x + bw / 2}" y="${mt + ph - bh - 6}" text-anchor="middle" font-size="11" font-weight="700" fill="#142218">${formatTHB(v)}</text>
        <text x="${x + bw / 2}" y="${H - 22}" text-anchor="middle" font-size="12" font-weight="700" fill="#142218">${q}</text>
        <text x="${x + bw / 2}" y="${H - 8}" text-anchor="middle" font-size="10" fill="#465a4c">${pct}%</text>
      `;
    }).join('');

    el.innerHTML = `
      <svg viewBox="0 0 ${W} ${H}" style="width:100%; max-width:${W}px; height:auto; display:block; margin:0 auto;">
        <line x1="${ml}" y1="${mt + ph}" x2="${W - 10}" y2="${mt + ph}" stroke="#94a3b8"/>
        ${bars}
      </svg>
    `;
  }

  document.getElementById('gvh-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/impact/gvh', {
        method: 'POST',
        auth: true,
        body: {
          respondent_code: document.getElementById('gvh_code').value.trim(),
          community_id: Number(document.getElementById('gvh_comm').value),
          phase: document.getElementById('gvh_phase').value,
          total_score: Number(document.getElementById('gvh_score').value),
          surveyed_date: document.getElementById('gvh_date').value
        }
      });
      document.getElementById('gvh_code').value = '';
      showToast('บันทึกข้อมูล GVH เรียบร้อย', 'success');
      loadOverview();
    } catch (err) {
      showToast('บันทึก GVH ไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('sroi-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/impact/sroi', {
        method: 'POST',
        auth: true,
        body: {
          community_id: Number(document.getElementById('sr_comm').value),
          benefit_category: document.getElementById('sr_cat').value,
          gross_amount_thb: Number(document.getElementById('sr_gross').value),
          deadweight_pct: Number(document.getElementById('sr_dw').value),
          attribution_pct: Number(document.getElementById('sr_at').value),
          displacement_pct: Number(document.getElementById('sr_di').value),
          dropoff_pct: Number(document.getElementById('sr_do').value),
          discount_rate_pct: Number(document.getElementById('sr_dr').value),
          evidence_ref: document.getElementById('sr_ref').value.trim()
        }
      });
      document.getElementById('sr_ref').value = '';
      showToast('บันทึกรายการ SROI พร้อมสร้าง SHA-256 Hash แล้ว', 'success');
      loadOverview();
    } catch (err) {
      showToast('บันทึก SROI ไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  renderExportCenter();
  refreshAuthUI();
  loadOverview();
})();
