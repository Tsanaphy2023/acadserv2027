(function () {
  'use strict';
  const { apiRequest, apiUrl, Auth, renderQrSvg, escapeHtml, showToast } = window.AcadAPI;

  let cohortsCache = [];
  let enrollmentsCache = [];
  let quizQuestions = [];

  document.getElementById('export-training-csv').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'training' });

  function switchTab(name) {
    document.querySelectorAll('#tr-tabs .tab-btn').forEach((b) => b.classList.toggle('active', b.dataset.tab === name));
    document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('active', p.id === `tab-${name}`));
  }

  document.querySelectorAll('#tr-tabs .tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  });

  function refreshAuthUI() {
    const user = Auth.getUser();
    const loggedIn = Boolean(user && Auth.getToken());
    document.getElementById('tr-login-card').classList.toggle('hidden', loggedIn);
    document.getElementById('tr-user-badge').classList.toggle('hidden', !loggedIn);
    document.getElementById('tr-logout-btn').classList.toggle('hidden', !loggedIn);
    if (loggedIn) {
      document.getElementById('tr-user-badge').textContent = `${user.full_name || user.username} (${user.role})`;
    }
  }

  document.getElementById('tr-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('tr-id').value, document.getElementById('tr-pin').value);
      showToast('เข้าสู่ระบบอบรม LMS เรียบร้อย', 'success');
      refreshAuthUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('tr-logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    refreshAuthUI();
  });

  async function loadCohorts() {
    try {
      const res = await apiRequest('/v1/training/cohorts', { auth: true });
      const d = res.data || {};
      const sum = d.summary || {};
      cohortsCache = d.cohorts || [];

      const enrolled = Number(sum.unique_farmers_enrolled || 0);
      const targetFarmers = Number(sum.target_farmers || 60);
      const bcgRate = Number(sum.bcg_pass_rate_pct || 0);
      const kits = Number(sum.starter_kits_issued || 0);
      const kitsTarget = Number(sum.starter_kits_target || 60);
      const manuals = Number(sum.manuals_distributed || 0);
      const manualsTarget = Number(sum.manuals_target || 100);

      document.getElementById('kpi-enrolled').textContent = `${enrolled} / ${targetFarmers}`;
      document.getElementById('kpi-ent').textContent = String(sum.enterprise_households_included || 0);
      document.getElementById('kpi-bcg').textContent = `${bcgRate.toFixed(1)}%`;
      document.getElementById('bar-bcg').style.width = `${Math.min(100, Math.round(bcgRate))}%`;
      document.getElementById('kpi-kits').textContent = `${kits} / ${kitsTarget}`;
      document.getElementById('bar-kits').style.width = `${Math.min(100, Math.round((kits / kitsTarget) * 100))}%`;
      document.getElementById('kpi-manuals').textContent = `${manuals} / ${manualsTarget}`;
      document.getElementById('bar-manuals').style.width = `${Math.min(100, Math.round((manuals / manualsTarget) * 100))}%`;

      const opts = cohortsCache.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.title_th || c.cohort_name || c.title || ('รุ่น #' + c.id))}</option>`).join('');
      document.getElementById('filter-cohort').innerHTML = '<option value="">รวมทั้ง 2 รุ่นอบรม</option>' + opts;
      document.getElementById('en_cohort').innerHTML = opts || '<option value="1">รุ่นที่ 1 ต.บ่อพลอย</option>';
    } catch (err) {
      showToast('โหลดข้อมูลรุ่นอบรมไม่สำเร็จ: ' + err.message, 'warn');
    }
  }

  async function loadEnrollments() {
    const tbody = document.getElementById('enrollments-tbody');
    const cohortId = document.getElementById('filter-cohort').value;
    try {
      const res = await apiRequest('/v1/training/enrollments', {
        auth: true,
        query: cohortId ? { cohort_id: cohortId } : null
      });
      enrollmentsCache = res.data || [];

      if (!enrollmentsCache.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="muted">ยังไม่มีรายชื่อผู้เข้าอบรม</td></tr>';
      } else {
        tbody.innerHTML = enrollmentsCache.map((e, idx) => {
          const pre = e.pre_score_pct !== null && e.pre_score_pct !== undefined ? `${Number(e.pre_score_pct).toFixed(0)}%` : '-';
          const post = e.post_score_pct !== null && e.post_score_pct !== undefined ? `${Number(e.post_score_pct).toFixed(0)}%` : '-';
          const gain = e.gain_pct !== null && e.gain_pct !== undefined ? `+${Number(e.gain_pct).toFixed(0)}%` : '-';
          const passed = Boolean(Number(e.passed_bcg));
          const entBadge = Number(e.is_enterprise_member) === 1 ? ' <span class="badge badge-amber">วิสาหกิจฯ</span>' : '';
          return `
            <tr>
              <td><strong>${escapeHtml(e.full_name || e.farmer_name || '')}</strong>${entBadge}<div class="muted">${escapeHtml(e.phone || '')}</div></td>
              <td class="muted">${escapeHtml(e.cohort_title || e.cohort_name || '')}<br/>${escapeHtml(e.community_name || '')}</td>
              <td class="text-right">${pre}</td>
              <td class="text-right"><strong>${post}</strong></td>
              <td class="text-right">${gain}</td>
              <td><span class="badge ${passed ? 'badge-green' : 'badge-amber'}">${passed ? 'ผ่าน BCG' : 'รอสอบ Post'}</span></td>
              <td>
                ${e.certificate_code
                  ? `<button type="button" class="btn btn-emerald btn-sm" data-open-cert="${idx}">ดู e-Cert</button>`
                  : '<span class="muted">-</span>'}
              </td>
            </tr>
          `;
        }).join('');

        tbody.querySelectorAll('[data-open-cert]').forEach((btn) => {
          btn.addEventListener('click', () => {
            showCertificate(enrollmentsCache[Number(btn.dataset.openCert)]);
            switchTab('cert');
          });
        });
      }

      const qSel = document.getElementById('q_enrollment');
      qSel.innerHTML = enrollmentsCache.map((e) =>
        `<option value="${escapeHtml(e.id)}">${escapeHtml(e.full_name || e.farmer_name || ('#' + e.id))} (${escapeHtml(e.phone || '')})</option>`
      ).join('');

      // Pre-fill first available certificate
      const firstCert = enrollmentsCache.find((e) => e.certificate_code);
      if (firstCert) showCertificate(firstCert);
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="7" class="muted">โหลดรายชื่อไม่สำเร็จ: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function showCertificate(e) {
    if (!e || !e.certificate_code) return;
    document.getElementById('cert-name').textContent = e.full_name || e.farmer_name || '';
    document.getElementById('cert-meta').textContent = `${e.cohort_title || e.cohort_name || 'รุ่นอบรม FY2570'} • คะแนน Post-Test BCG: ${Number(e.post_score_pct || 0).toFixed(1)}%`;
    document.getElementById('cert-qr').innerHTML = renderQrSvg(e.certificate_code, 156);
    document.getElementById('cert-code').textContent = `รหัสยืนยัน: ${e.certificate_code}`;
  }

  // Paired t-test & Hake's <g>
  document.getElementById('run-prepost-btn').addEventListener('click', async () => {
    const cohortVal = document.getElementById('filter-cohort').value;
    const box = document.getElementById('prepost-result-box');
    box.classList.remove('hidden');
    box.innerHTML = '<p class="muted">กำลังคำนวณ Paired t-test และ Hake\'s Normalized Gain ⟨g⟩...</p>';
    try {
      const res = await apiRequest('/v1/training/analyze', {
        method: 'POST',
        auth: true,
        body: { cohort_id: cohortVal ? Number(cohortVal) : null }
      });
      const d = res.data || {};
      box.innerHTML = `
        <div class="alert">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <strong>ผลวิเคราะห์การเรียนรู้ Paired t-test &amp; Hake's ⟨g⟩ (n = ${escapeHtml(d.n_paired)} ราย)</strong>
            <span class="badge ${d.meets_85_kpi ? 'badge-green' : 'badge-amber'}">${d.meets_85_kpi ? 'ผ่านเกณฑ์ KPI ≥ 85%' : 'ต่ำกว่าเกณฑ์ 85%'}</span>
          </div>
          <div class="grid-4" style="margin:0.75rem 0;">
            <div><strong>Pre-Test เฉลี่ย:</strong> ${Number(d.mean_pre || 0).toFixed(1)}%</div>
            <div><strong>Post-Test เฉลี่ย:</strong> ${Number(d.mean_post || 0).toFixed(1)}% (+${Number(d.mean_gain || 0).toFixed(1)}%)</div>
            <div><strong>Hake's Gain ⟨g⟩:</strong> ${Number(d.hake_g || 0).toFixed(3)}</div>
            <div><strong>t-stat / p-value:</strong> t=${Number(d.t_stat || 0).toFixed(2)}, p=${escapeHtml(d.p_value)}</div>
          </div>
          <p style="margin:0;">${escapeHtml(d.summary_th || '')}</p>
        </div>
      `;
      showToast('วิเคราะห์ Paired t-test & Hake\'s ⟨g⟩ สำเร็จ', 'success');
    } catch (err) {
      box.innerHTML = `<div class="alert alert-danger">วิเคราะห์ไม่สำเร็จ: ${escapeHtml(err.message)}</div>`;
    }
  });

  // Add Enrollment
  document.getElementById('enroll-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) return showToast('กรุณาเข้าสู่ระบบก่อนลงทะเบียนผู้เข้าอบรม', 'warn');
    try {
      await apiRequest('/v1/training/enrollments', {
        method: 'POST',
        auth: true,
        body: {
          cohort_id: Number(document.getElementById('en_cohort').value),
          full_name: document.getElementById('en_name').value.trim(),
          phone: document.getElementById('en_phone').value.trim(),
          community_id: Number(document.getElementById('en_comm').value),
          is_enterprise_member: document.getElementById('en_ent').checked ? 1 : 0,
          starter_kit_issued: document.getElementById('en_kit').checked ? 1 : 0,
          manual_issued: document.getElementById('en_manual').checked ? 1 : 0
        }
      });
      document.getElementById('en_name').value = '';
      document.getElementById('en_phone').value = '';
      showToast('ลงทะเบียนผู้เข้าอบรมเรียบร้อย (ตรวจสอบกันนับซ้ำแล้ว)', 'success');
      loadCohorts();
      loadEnrollments();
    } catch (err) {
      showToast('ลงทะเบียนไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  // Load 10-Question BCG Quiz
  async function loadQuiz() {
    const wrap = document.getElementById('quiz-questions-wrap');
    try {
      const res = await apiRequest('/v1/training/quiz');
      quizQuestions = res.data || [];
      wrap.innerHTML = quizQuestions.map((q, idx) => `
        <div style="padding:0.85rem; border:1px solid var(--border); border-radius:10px; background:#fff; margin-bottom:0.75rem;">
          <div style="font-weight:700; margin-bottom:0.45rem;">ข้อ ${idx + 1}. ${escapeHtml(q.question)} <span class="badge badge-blue">${escapeHtml(q.topic || 'BCG')}</span></div>
          <div style="display:grid; gap:0.35rem;">
            ${(q.choices || []).map((c) => `
              <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; padding:0.3rem 0.45rem; border-radius:6px; background:#f8faf8;">
                <input type="radio" name="ans_${escapeHtml(q.id)}" value="${escapeHtml(c.key)}" required>
                <span><strong>${escapeHtml(c.key)}.</strong> ${escapeHtml(c.text)}</span>
              </label>
            `).join('')}
          </div>
        </div>
      `).join('');
    } catch (err) {
      wrap.innerHTML = `<p class="muted">โหลดข้อสอบไม่สำเร็จ: ${escapeHtml(err.message)}</p>`;
    }
  }

  document.getElementById('quiz-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const enrollmentId = Number(document.getElementById('q_enrollment').value);
    const phase = document.getElementById('q_phase').value;
    const answers = {};
    quizQuestions.forEach((q) => {
      const checked = document.querySelector(`input[name="ans_${q.id}"]:checked`);
      if (checked) answers[q.id] = checked.value;
    });

    const box = document.getElementById('quiz-result-box');
    box.classList.remove('hidden');
    try {
      const res = await apiRequest('/v1/training/assess', {
        method: 'POST',
        auth: true,
        body: { enrollment_id: enrollmentId, phase, answers }
      });
      const d = res.data || {};
      box.className = d.passed_bcg ? 'alert' : 'alert alert-amber';
      box.innerHTML = `
        <strong>ผลการตรวจข้อสอบอัตโนมัติ (${phase.toUpperCase()}): ${escapeHtml(d.correct_count)} / ${escapeHtml(d.total_questions)} ข้อ (${Number(d.score_pct || 0).toFixed(1)}%)</strong><br/>
        สถานะ: <strong>${d.passed_bcg ? 'ผ่านเกณฑ์ทักษะ BCG (≥ 80%)' : 'ยังไม่ผ่านเกณฑ์ (แนะนำทบทวนคู่มือและสอบซ่อม)'}</strong>
        ${d.certificate_code ? `<div style="margin-top:0.5rem;">รหัสใบประกาศนียบัตร: <code>${escapeHtml(d.certificate_code)}</code></div>` : ''}
      `;
      showToast(`ตรวจคะแนนสำเร็จ: ${Number(d.score_pct || 0).toFixed(1)}%`, d.passed_bcg ? 'success' : 'warn');
      loadCohorts();
      loadEnrollments();
    } catch (err) {
      box.className = 'alert alert-danger';
      box.textContent = 'ตรวจคะแนนไม่สำเร็จ: ' + err.message;
    }
  });

  document.getElementById('filter-cohort').addEventListener('change', loadEnrollments);
  document.getElementById('refresh-enroll-btn').addEventListener('click', () => { loadCohorts(); loadEnrollments(); });

  refreshAuthUI();
  loadCohorts();
  loadEnrollments();
  loadQuiz();
})();
