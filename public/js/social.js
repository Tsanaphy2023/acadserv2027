(function () {
  'use strict';
  const {
    apiRequest,
    Auth,
    OfflineQueue,
    compressImageToDataUrl,
    escapeHtml,
    showToast,
    updateOnlineBadge
  } = window.AcadAPI;

  const TOOL_LABELS = {
    fa_prathan: 'ฟ้าประทาน',
    nalika_chiwit: 'นาฬิกาชีวิต',
    timeline_phattana: 'ไทม์ไลน์พัฒนาการ',
    phaenthi_khon: 'แผนที่คน/ภาคี'
  };

  let compressedPhoto = null;

  async function loadCommunities() {
    try {
      const res = await apiRequest('/v1/public/overview');
      const comms = res.data?.communities || [];
      if (comms.length) {
        document.getElementById('community_id').innerHTML = comms
          .map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name_th || c.name)} (${escapeHtml(c.province || '')})</option>`)
          .join('');
      }
    } catch {}
  }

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
      loadRecords();
    } else {
      loginCard.classList.remove('hidden');
      userBar.classList.add('hidden');
    }
  }

  document.getElementById('se-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('se-id').value, document.getElementById('se-pin').value);
      showToast('เข้าสู่ระบบภาคสนามเรียบร้อย', 'success');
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

  document.getElementById('gps-btn').addEventListener('click', () => {
    if (!navigator.geolocation) {
      showToast('อุปกรณ์นี้ไม่รองรับ GPS', 'warn');
      return;
    }
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        document.getElementById('gps_lat').value = pos.coords.latitude.toFixed(6);
        document.getElementById('gps_lng').value = pos.coords.longitude.toFixed(6);
        showToast('ดึงพิกัด GPS สำเร็จ', 'success');
      },
      (err) => showToast('ไม่สามารถดึงพิกัด GPS: ' + err.message, 'warn'),
      { enableHighAccuracy: true, timeout: 10000 }
    );
  });

  document.getElementById('field_photo').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    const infoEl = document.getElementById('photo-info');
    if (!file) {
      compressedPhoto = null;
      infoEl.textContent = '';
      return;
    }
    try {
      const result = await compressImageToDataUrl(file, 350);
      compressedPhoto = result.dataUrl;
      infoEl.textContent = `บีบอัดภาพถ่ายภาคสนามแล้ว: ${result.sizeKb} KB (ผ่านเกณฑ์ ≤ 350 KB)`;
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  document.getElementById('se-record-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) {
      showToast('กรุณาเข้าสู่ระบบด้วย PIN 6 หลักก่อนบันทึกข้อมูล', 'warn');
      return;
    }
    const payload = {
      tool_type: document.getElementById('tool_type').value,
      course_code: document.getElementById('course_code').value,
      community_id: Number(document.getElementById('community_id').value),
      title: document.getElementById('title').value.trim(),
      summary: document.getElementById('summary').value.trim(),
      gps_lat: document.getElementById('gps_lat').value ? Number(document.getElementById('gps_lat').value) : null,
      gps_lng: document.getElementById('gps_lng').value ? Number(document.getElementById('gps_lng').value) : null,
      photo_base64: compressedPhoto
    };

    if (!navigator.onLine) {
      OfflineQueue.enqueue('/v1/social-engineer/records', payload, payload.title);
      showToast('บันทึกในคิวออฟไลน์แล้ว จะซิงค์เมื่อออนไลน์', 'warn');
      refreshAuthUI();
      return;
    }

    try {
      await apiRequest('/v1/social-engineer/records', { method: 'POST', body: payload, auth: true });
      showToast('บันทึกข้อมูลเครื่องมือวิศวกรสังคมสำเร็จ', 'success');
      document.getElementById('title').value = '';
      document.getElementById('summary').value = '';
      document.getElementById('field_photo').value = '';
      document.getElementById('photo-info').textContent = '';
      compressedPhoto = null;
      loadRecords();
    } catch (err) {
      OfflineQueue.enqueue('/v1/social-engineer/records', payload, payload.title);
      showToast('บันทึกในคิวออฟไลน์เนื่องจากเชื่อมต่อไม่ได้: ' + err.message, 'warn');
      refreshAuthUI();
    }
  });

  async function loadRecords() {
    const tbody = document.getElementById('se-records-tbody');
    try {
      const res = await apiRequest('/v1/social-engineer/records', { auth: true });
      const rows = res.data || [];
      const counts = { '4103701': 0, '4104601': 0, '4014973': 0 };
      rows.forEach((r) => {
        if (counts[r.course_code] !== undefined) counts[r.course_code]++;
      });
      Object.entries(counts).forEach(([code, cnt]) => {
        const el = document.getElementById(`cnt-${code}`);
        if (el) el.textContent = String(cnt);
      });

      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีบันทึกภาคสนาม</td></tr>';
        return;
      }
      tbody.innerHTML = rows.map((r) => `
        <tr>
          <td><span class="badge badge-blue">${escapeHtml(TOOL_LABELS[r.tool_type] || r.tool_type)}</span></td>
          <td><strong>${escapeHtml(r.course_code || '')}</strong></td>
          <td><strong>${escapeHtml(r.title || '')}</strong><div class="muted">${escapeHtml((r.summary || '').slice(0, 100))}</div></td>
          <td class="muted">${r.gps_lat && r.gps_lng ? `${escapeHtml(r.gps_lat)}, ${escapeHtml(r.gps_lng)}` : '-'}</td>
        </tr>
      `).join('');
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="4" class="muted">โหลดข้อมูลไม่สำเร็จ: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  document.getElementById('refresh-btn').addEventListener('click', loadRecords);
  window.addEventListener('online', refreshAuthUI);
  window.addEventListener('offline', refreshAuthUI);
  loadCommunities();
  refreshAuthUI();
})();
