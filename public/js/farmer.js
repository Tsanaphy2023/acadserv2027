(function () {
  'use strict';
  const {
    apiRequest,
    Auth,
    OfflineQueue,
    compressImageToDataUrl,
    escapeHtml,
    formatTHB,
    showToast,
    updateOnlineBadge
  } = window.AcadAPI;

  let compressedReceipt = null;
  document.getElementById('log_date').value = new Date().toISOString().slice(0, 10);

  function refreshAuthUI() {
    const user = Auth.getUser();
    const loginCard = document.getElementById('login-card');
    const userBar = document.getElementById('user-bar');
    const syncBtn = document.getElementById('sync-btn');
    const pending = OfflineQueue.list().length;

    updateOnlineBadge('online-status');

    if (user && Auth.getToken()) {
      loginCard.classList.add('hidden');
      userBar.classList.remove('hidden');
      document.getElementById('logged-user-name').textContent = `${user.full_name || user.username} (${user.role})`;
      syncBtn.classList.toggle('hidden', pending === 0);
      loadFertLogs();
    } else {
      loginCard.classList.remove('hidden');
      userBar.classList.add('hidden');
    }
  }

  document.getElementById('farmer-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const id = document.getElementById('login-id').value;
      const pin = document.getElementById('login-pin').value;
      await Auth.pinLogin(id, pin);
      showToast('เข้าสู่ระบบเกษตรกรเรียบร้อย', 'success');
      refreshAuthUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    showToast('ออกจากระบบแล้ว', 'warn');
    refreshAuthUI();
  });

  document.getElementById('sync-btn').addEventListener('click', async () => {
    const res = await OfflineQueue.flush();
    showToast(`ซิงค์สำเร็จ ${res.synced} รายการ (คงค้าง ${res.remaining})`, res.synced > 0 ? 'success' : 'warn');
    refreshAuthUI();
  });

  // AI Nutrient Calculator
  document.getElementById('ai-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      soil_avail_n: Number(document.getElementById('soil_avail_n').value),
      soil_ext_p: Number(document.getElementById('soil_ext_p').value),
      soil_exch_k: Number(document.getElementById('soil_exch_k').value),
      soil_om_pct: Number(document.getElementById('soil_om_pct').value),
      soil_ph: Number(document.getElementById('soil_ph').value),
      tree_age_years: Number(document.getElementById('tree_age_years').value),
      phenological_stage: document.getElementById('phenological_stage').value,
      area_rai: Number(document.getElementById('area_rai').value),
      use_bionplus: document.getElementById('use_bionplus').checked
    };

    const resultEl = document.getElementById('ai-result');
    resultEl.classList.remove('hidden');
    resultEl.innerHTML = '<p class="muted">กำลังประมวลผลคำแนะนำ AI...</p>';

    try {
      const res = await apiRequest('/v1/ai/recommend', { method: 'POST', body: payload, auth: true });
      const d = res.data || {};
      const nRed = d.n_reduction_pct ?? d.chemical_n_reduction_pct ?? 25;
      const costSave = d.cost_savings_per_rai_thb ?? d.cost_savings_thb ?? 0;
      const costPct = d.cost_reduction_pct ?? 20;
      const formula = d.recommended_formula || d.chemical_formula || '15-15-15';
      const kgTree = d.chemical_kg_per_tree ?? d.recommended_kg_per_tree ?? 1.1;
      const bioRate = d.bionplus_rate || d.bionplus_ml_per_tree || '500 มล. / น้ำ 20 ลิตร / ต้น';
      const advisories = d.advisories || d.guardrails || [];

      resultEl.innerHTML = `
        <div class="alert">
          <h3 style="margin-bottom:0.4rem;">ผลคำแนะนำสูตรปุ๋ยเฉพาะแปลง (AI)</h3>
          <div class="grid-2" style="margin:0.6rem 0;">
            <div>
              <div><strong>สูตรปุ๋ยเคมีแนะนำ:</strong> ${escapeHtml(formula)}</div>
              <div><strong>อัตราใส่ปุ๋ยเคมี:</strong> ${escapeHtml(kgTree)} กก./ต้น</div>
              <div><strong>อัตรา RBRU Bio-NPlus:</strong> ${escapeHtml(bioRate)}</div>
            </div>
            <div>
              <div><strong>ลดไนโตรเจนเคมี:</strong> <span class="badge badge-green">-${escapeHtml(nRed)}%</span></div>
              <div><strong>ลดต้นทุนค่าปุ๋ย:</strong> <span class="badge badge-green">-${escapeHtml(costPct)}% (ประหยัด ${formatTHB(costSave)} บ./ไร่)</span></div>
              <div><strong>ความมั่นใจโมเดล:</strong> ${escapeHtml(d.confidence_label || d.engine || 'AI Hybrid Rule+ML')}</div>
            </div>
          </div>
          ${Array.isArray(advisories) && advisories.length
            ? `<div class="alert alert-amber" style="margin:0.6rem 0 0;"><strong>คำแนะนำเพิ่มเติม / Guardrails:</strong><ul style="margin:0.3rem 0 0 1.2rem;">${advisories.map((a) => `<li>${escapeHtml(typeof a === 'string' ? a : (a.message || JSON.stringify(a)))}</li>`).join('')}</ul></div>`
            : ''}
        </div>
      `;
      showToast('คำนวณสูตรปุ๋ย AI สำเร็จ', 'success');
    } catch (err) {
      resultEl.innerHTML = `<div class="alert alert-danger">คำนวณไม่สำเร็จ: ${escapeHtml(err.message)}</div>`;
    }
  });

  // Receipt Photo Compression <= 350 KB
  document.getElementById('receipt_photo').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    const infoEl = document.getElementById('receipt-info');
    if (!file) {
      compressedReceipt = null;
      infoEl.textContent = '';
      return;
    }
    try {
      const result = await compressImageToDataUrl(file, 350);
      compressedReceipt = result.dataUrl;
      infoEl.textContent = `บีบอัดภาพใบเสร็จแล้ว: ${result.sizeKb} KB (ผ่านเกณฑ์ ≤ 350 KB)`;
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  // Fertilizer Log Submission (Online + Offline Queue)
  document.getElementById('fert-log-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) {
      showToast('กรุณาเข้าสู่ระบบด้วย PIN 6 หลักก่อนบันทึกข้อมูล', 'warn');
      return;
    }
    const fertType = document.getElementById('fertilizer_type').value;
    const payload = {
      log_date: document.getElementById('log_date').value,
      action_date: document.getElementById('log_date').value,
      fertilizer_type: fertType,
      is_biofertilizer: fertType === 'bionplus' ? 1 : 0,
      formula_name: document.getElementById('formula_name').value.trim(),
      fertilizer_name: document.getElementById('formula_name').value.trim(),
      quantity_kg: Number(document.getElementById('quantity_kg').value),
      quantity_kg_or_l: Number(document.getElementById('quantity_kg').value),
      total_cost_thb: Number(document.getElementById('total_cost_thb').value),
      receipt_image_base64: compressedReceipt
    };

    if (!navigator.onLine) {
      OfflineQueue.enqueue('/v1/farmer/fertilizer-logs', payload, payload.formula_name);
      showToast('บันทึกในโหมดออฟไลน์แล้ว จะซิงค์เมื่อมีสัญญาณเน็ต', 'warn');
      refreshAuthUI();
      return;
    }

    try {
      await apiRequest('/v1/farmer/fertilizer-logs', { method: 'POST', body: payload, auth: true });
      showToast('บันทึกสมุดปุ๋ยเรียบร้อยแล้ว', 'success');
      document.getElementById('formula_name').value = '';
      document.getElementById('receipt_photo').value = '';
      document.getElementById('receipt-info').textContent = '';
      compressedReceipt = null;
      loadFertLogs();
    } catch (err) {
      OfflineQueue.enqueue('/v1/farmer/fertilizer-logs', payload, payload.formula_name);
      showToast('เชื่อมต่อไม่ได้ — เก็บไว้ในคิวออฟไลน์แล้ว: ' + err.message, 'warn');
      refreshAuthUI();
    }
  });

  async function loadFertLogs() {
    const tbody = document.getElementById('fert-logs-tbody');
    try {
      const res = await apiRequest('/v1/farmer/fertilizer-logs', { auth: true });
      const rows = res.data || [];
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="muted">ยังไม่มีประวัติบันทึกปุ๋ย</td></tr>';
        return;
      }
      tbody.innerHTML = rows.map((r) => {
        const dt = r.action_date || r.log_date || r.applied_date || '';
        const isBio = Number(r.is_biofertilizer) === 1 || r.fertilizer_type === 'bionplus' || r.fertilizer_type === 'bio';
        const typeLabel = isBio ? 'RBRU Bio-NPlus' : (r.fertilizer_type || (r.log_type === 'application' ? 'ใส่ปุ๋ยเคมี' : 'ซื้อปุ๋ยเคมี'));
        const name = r.fertilizer_name || r.formula_name || r.product_name || '-';
        const qty = r.quantity_kg_or_l ?? r.quantity_kg ?? r.quantity ?? '-';
        return `
        <tr>
          <td>${escapeHtml(dt)}</td>
          <td><span class="badge ${isBio ? 'badge-green' : 'badge-blue'}">${escapeHtml(typeLabel)}</span></td>
          <td>${escapeHtml(name)}</td>
          <td class="text-right">${escapeHtml(qty)}</td>
          <td class="text-right">${formatTHB(r.total_cost_thb ?? r.cost_thb ?? 0)}</td>
        </tr>
      `;
      }).join('');
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="5" class="muted">โหลดข้อมูลไม่สำเร็จ: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  window.addEventListener('online', refreshAuthUI);
  window.addEventListener('offline', refreshAuthUI);
  refreshAuthUI();
})();
