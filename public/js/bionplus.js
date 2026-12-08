(function () {
  'use strict';
  const { apiRequest, apiUrl, Auth, renderQrSvg, escapeHtml, showToast } = window.AcadAPI;

  let batchesCache = [];
  const today = new Date().toISOString().slice(0, 10);
  const exp90 = new Date(Date.now() + 90 * 86400000).toISOString().slice(0, 10);
  document.getElementById('produced_date').value = today;
  document.getElementById('expiry_date').value = exp90;
  document.getElementById('distributed_date').value = today;
  document.getElementById('qc_tested_date').value = today;
  document.getElementById('export-bionplus-csv').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'bionplus' });

  function statusBadge(st) {
    const s = String(st || 'pending').toLowerCase();
    if (s === 'passed') return '<span class="badge badge-green">passed (ผ่าน QC)</span>';
    if (s === 'quarantined') return '<span class="badge badge-amber">quarantined (กักกัน)</span>';
    if (s === 'failed') return '<span class="badge badge-red">failed (ไม่ผ่าน)</span>';
    return '<span class="badge badge-blue">pending (รอตรวจ QC)</span>';
  }

  function refreshAuthUI() {
    const user = Auth.getUser();
    const loggedIn = Boolean(user && Auth.getToken());
    document.getElementById('bp-login-card').classList.toggle('hidden', loggedIn);
    document.getElementById('bp-user-badge').classList.toggle('hidden', !loggedIn);
    document.getElementById('bp-logout-btn').classList.toggle('hidden', !loggedIn);
    if (loggedIn) {
      document.getElementById('bp-user-badge').textContent = `${user.full_name || user.username} (${user.role})`;
    }
  }

  document.getElementById('bp-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('bp-id').value, document.getElementById('bp-pin').value);
      showToast('เข้าสู่ระบบห้องปฏิบัติการเรียบร้อย', 'success');
      refreshAuthUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('bp-logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    showToast('ออกจากระบบแล้ว', 'warn');
    refreshAuthUI();
  });

  async function loadCommunities() {
    try {
      const res = await apiRequest('/v1/public/overview');
      const comms = res.data?.communities || [];
      if (comms.length) {
        const html = comms.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name_th || c.name)} (${escapeHtml(c.province || '')})</option>`).join('');
        document.getElementById('batch_community_id').innerHTML = html;
        document.getElementById('dist_community_id').innerHTML = html;
      }
    } catch {}
  }

  async function loadBatches() {
    const tbody = document.getElementById('batches-tbody');
    try {
      const res = await apiRequest('/v1/bionplus/batches', { auth: true });
      const d = res.data || {};
      const sum = d.summary || {};
      batchesCache = d.batches || [];

      const labProduced = Number(sum.lab_sets_produced || 0);
      const labTarget = Number(sum.lab_sets_target || 300);
      const entPassed = Number(sum.enterprise_batches_passed || 0);
      const entTarget = Number(sum.enterprise_batches_target || 3);
      const qcCount = Number(sum.qc_tests_count || 0);
      const qcTarget = Number(sum.qc_tests_target || 20);

      document.getElementById('kpi-lab-sets').textContent = `${labProduced} / ${labTarget}`;
      document.getElementById('bar-lab-sets').style.width = `${Math.min(100, Math.round((labProduced / labTarget) * 100))}%`;
      document.getElementById('kpi-ent-batches').textContent = `${entPassed} / ${entTarget}`;
      document.getElementById('bar-ent-batches').style.width = `${Math.min(100, Math.round((entPassed / entTarget) * 100))}%`;
      document.getElementById('kpi-qc-tests').textContent = `${qcCount} / ${qcTarget}`;
      document.getElementById('bar-qc-tests').style.width = `${Math.min(100, Math.round((qcCount / qcTarget) * 100))}%`;

      if (!batchesCache.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="muted">ยังไม่มีข้อมูลรุ่นผลิต</td></tr>';
      } else {
        tbody.innerHTML = batchesCache.map((b) => {
          const isPassed = String(b.qc_status || '').toLowerCase() === 'passed';
          return `
            <tr>
              <td><strong>${escapeHtml(b.batch_code)}</strong></td>
              <td>${escapeHtml(b.producer_type === 'community_enterprise' ? 'วิสาหกิจชุมชน' : 'ห้องแล็บ มรภ.')}<div class="muted">${escapeHtml(b.strain_formula || 'PND2-3+SND3-3')}</div></td>
              <td class="text-right">${escapeHtml(b.volume_liters || 0)} ล. / ${escapeHtml(b.sets_count || 0)} ชุด</td>
              <td class="muted">${escapeHtml(b.produced_date || '-')} → ${escapeHtml(b.expiry_date || '-')}</td>
              <td>${statusBadge(b.qc_status)}</td>
              <td>
                <div class="btn-group">
                  <button type="button" class="btn btn-outline btn-sm" data-open-qc="${b.id}">ตรวจ QC</button>
                  ${isPassed
                    ? `<button type="button" class="btn btn-emerald btn-sm" data-open-qr="${b.id}">ป้าย QR</button>`
                    : `<button type="button" class="btn btn-outline btn-sm" disabled title="ต้องผ่าน QC ก่อน">ล็อก QR</button>`}
                </div>
              </td>
            </tr>
          `;
        }).join('');
      }

      document.getElementById('dist_batch_id').innerHTML = batchesCache.map((b) =>
        `<option value="${escapeHtml(b.id)}">${escapeHtml(b.batch_code)} [${escapeHtml(b.qc_status || 'pending')}] (${escapeHtml(b.sets_count || 0)} ชุด)</option>`
      ).join('');

      document.querySelectorAll('[data-open-qc]').forEach((btn) => {
        btn.addEventListener('click', () => openQcModal(Number(btn.dataset.openQc)));
      });
      document.querySelectorAll('[data-open-qr]').forEach((btn) => {
        btn.addEventListener('click', () => openQrModal(Number(btn.dataset.openQr)));
      });
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="6" class="muted">โหลดข้อมูลไม่สำเร็จ: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  async function loadDistributions() {
    const tbody = document.getElementById('dist-tbody');
    try {
      const res = await apiRequest('/v1/bionplus/distributions', { auth: true });
      const rows = res.data || [];
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีประวัติการแจกจ่าย</td></tr>';
        return;
      }
      tbody.innerHTML = rows.map((r) => `
        <tr>
          <td>${escapeHtml(r.distributed_date || '')}</td>
          <td><code>${escapeHtml(r.batch_code || '#' + r.batch_id)}</code></td>
          <td>${escapeHtml(r.recipient_name || '')}</td>
          <td class="text-right">${escapeHtml(r.sets_distributed ?? r.sets_issued ?? 0)}</td>
        </tr>
      `).join('');
    } catch {
      tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีข้อมูลการแจกจ่าย</td></tr>';
    }
  }

  document.getElementById('create-batch-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) {
      showToast('กรุณาเข้าสู่ระบบด้วย PIN 6 หลักก่อนสร้างรุ่นผลิต', 'warn');
      return;
    }
    const payload = {
      batch_code: document.getElementById('batch_code').value.trim(),
      producer_type: document.getElementById('producer_type').value,
      strain_formula: document.getElementById('strain_formula').value,
      community_id: Number(document.getElementById('batch_community_id').value),
      volume_liters: Number(document.getElementById('volume_liters').value),
      sets_count: Number(document.getElementById('sets_count').value),
      produced_date: document.getElementById('produced_date').value,
      expiry_date: document.getElementById('expiry_date').value,
      notes: document.getElementById('batch_notes').value.trim()
    };
    try {
      await apiRequest('/v1/bionplus/batches', { method: 'POST', body: payload, auth: true });
      showToast('สร้างรุ่นผลิต Bio-NPlus เรียบร้อยแล้ว', 'success');
      document.getElementById('batch_code').value = '';
      loadBatches();
    } catch (err) {
      showToast('สร้างรุ่นผลิตไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  function openQcModal(batchId) {
    const b = batchesCache.find((x) => Number(x.id) === batchId);
    if (!b) return;
    document.getElementById('qc_batch_id').value = b.id;
    document.getElementById('qc-batch-label').textContent = `รุ่นผลิต: ${b.batch_code} (${b.strain_formula || 'PND2-3+SND3-3'})`;
    document.getElementById('qc-result-box').classList.add('hidden');
    document.getElementById('qc-modal').classList.add('open');
  }

  document.getElementById('qc-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) {
      showToast('กรุณาเข้าสู่ระบบ PI/Researcher ก่อนบันทึกผล QC', 'warn');
      return;
    }
    const payload = {
      batch_id: Number(document.getElementById('qc_batch_id').value),
      tested_date: document.getElementById('qc_tested_date').value,
      cfu_per_ml: Number(document.getElementById('qc_cfu').value),
      ammonium_mg_l: Number(document.getElementById('qc_nh4').value),
      is_contamination_free: document.getElementById('qc_clean').checked,
      ph_value: Number(document.getElementById('qc_ph').value),
      shelf_life_days: Number(document.getElementById('qc_shelf').value),
      notes: document.getElementById('qc_notes').value.trim()
    };
    try {
      const res = await apiRequest('/v1/bionplus/qc-tests', { method: 'POST', body: payload, auth: true });
      const d = res.data || {};
      const box = document.getElementById('qc-result-box');
      const st = d.batch_qc_status || 'pending';
      const cls = st === 'passed' ? 'alert' : (st === 'quarantined' ? 'alert alert-amber' : 'alert alert-danger');
      const reasons = Array.isArray(d.reasons) ? d.reasons : [];
      box.className = cls;
      box.innerHTML = `
        <strong>ผลการประเมิน F4 QC Gate: ${escapeHtml(st.toUpperCase())}</strong><br/>
        สถานะป้าย QR: <strong>${d.qr_unlocked ? 'ปลดล็อกพร้อมพิมพ์และแจกจ่าย' : 'ล็อกห้ามแจกจ่าย'}</strong>
        ${reasons.length ? `<ul style="margin:0.35rem 0 0 1.2rem;">${reasons.map((r) => `<li>${escapeHtml(r)}</li>`).join('')}</ul>` : ''}
      `;
      box.classList.remove('hidden');
      showToast(`บันทึกผล QC สำเร็จ (${st})`, st === 'passed' ? 'success' : 'warn');
      loadBatches();
    } catch (err) {
      showToast('บันทึกผล QC ไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  function openQrModal(batchId) {
    const b = batchesCache.find((x) => Number(x.id) === batchId);
    if (!b || String(b.qc_status).toLowerCase() !== 'passed') {
      showToast('ไม่สามารถเปิดป้าย QR ได้: รุ่นผลิตยังไม่ผ่าน QC', 'error');
      return;
    }
    const qrToken = `RBRU-BIONPLUS:${b.batch_code}:QC-PASSED`;
    document.getElementById('qr-batch-code').textContent = b.batch_code;
    document.getElementById('qr-batch-meta').textContent = `สายพันธุ์: ${b.strain_formula || 'PND2-3+SND3-3'} • ผลิต: ${b.produced_date || '-'} • หมดอายุ: ${b.expiry_date || '-'}`;
    document.getElementById('qr-batch-svg').innerHTML = renderQrSvg(qrToken, 190);
    document.getElementById('qr-batch-url').textContent = qrToken;
    document.getElementById('qr-modal').classList.add('open');
  }

  document.getElementById('dist-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) {
      showToast('กรุณาเข้าสู่ระบบก่อนบันทึกการแจกจ่าย', 'warn');
      return;
    }
    const payload = {
      batch_id: Number(document.getElementById('dist_batch_id').value),
      recipient_name: document.getElementById('recipient_name').value.trim(),
      community_id: Number(document.getElementById('dist_community_id').value),
      sets_distributed: Number(document.getElementById('sets_distributed').value),
      distributed_date: document.getElementById('distributed_date').value,
      notes: document.getElementById('dist_notes').value.trim()
    };
    try {
      await apiRequest('/v1/bionplus/distributions', { method: 'POST', body: payload, auth: true });
      showToast('บันทึกการแจกจ่ายปุ๋ยชีวภาพเรียบร้อย', 'success');
      document.getElementById('recipient_name').value = '';
      loadDistributions();
    } catch (err) {
      showToast('ไม่สามารถแจกจ่ายได้ (F4 QC Gate): ' + err.message, 'error');
    }
  });

  document.getElementById('qc-modal-close').addEventListener('click', () => document.getElementById('qc-modal').classList.remove('open'));
  document.getElementById('qr-modal-close').addEventListener('click', () => document.getElementById('qr-modal').classList.remove('open'));
  document.getElementById('refresh-batches-btn').addEventListener('click', () => { loadBatches(); loadDistributions(); });

  refreshAuthUI();
  loadCommunities();
  loadBatches();
  loadDistributions();
})();
