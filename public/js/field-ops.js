(function () {
  'use strict';
  const {
    apiRequest,
    apiUrl,
    Auth,
    OfflineQueue,
    compressImageToDataUrl,
    escapeHtml,
    showToast,
    updateOnlineBadge
  } = window.AcadAPI;

  let templatesCache = [];
  let builderFields = [
    { id: 'q1', label: 'ระดับความพึงพอใจต่อการใช้ RBRU Bio-NPlus (1-5)', type: 'rating', required: true, options: '' },
    { id: 'q2', label: 'ปัญหาที่พบในสวนทุเรียนช่วงนี้', type: 'textarea', required: false, options: '' }
  ];
  let subPhotoBase64 = null;

  document.getElementById('ev_date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('export-checkins-csv').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'checkins' });
  document.getElementById('export-subs-csv').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'form_submissions' });

  function makeUuid() {
    return 'u_' + Date.now() + '_' + Math.random().toString(36).slice(2, 9);
  }

  function initTabs() {
    document.querySelectorAll('#fo-tabs .tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });
  }

  function switchTab(name) {
    document.querySelectorAll('#fo-tabs .tab-btn').forEach((b) => b.classList.toggle('active', b.dataset.tab === name));
    document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('active', p.id === `tab-${name}`));
  }

  function refreshAuthUI() {
    const user = Auth.getUser();
    const loggedIn = Boolean(user && Auth.getToken());
    const pending = OfflineQueue.list().length;
    updateOnlineBadge('fo-online-status');
    document.getElementById('fo-sync-btn').classList.toggle('hidden', pending === 0);
    document.getElementById('fo-login-card').classList.toggle('hidden', loggedIn);
    document.getElementById('fo-user-badge').classList.toggle('hidden', !loggedIn);
    document.getElementById('fo-logout-btn').classList.toggle('hidden', !loggedIn);
    if (loggedIn) {
      document.getElementById('fo-user-badge').textContent = `${user.full_name || user.username} (${user.role})`;
    }
  }

  document.getElementById('fo-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('fo-id').value, document.getElementById('fo-pin').value);
      showToast('เข้าสู่ระบบภาคสนามเรียบร้อย', 'success');
      refreshAuthUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('fo-logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    refreshAuthUI();
  });

  document.getElementById('fo-sync-btn').addEventListener('click', async () => {
    const res = await OfflineQueue.flush();
    showToast(`ซิงค์สำเร็จ ${res.synced} รายการ (คงค้าง ${res.remaining})`, res.synced > 0 ? 'success' : 'warn');
    refreshAuthUI();
    loadCheckins();
    loadSubmissions();
  });

  function captureGps(latId, lngId) {
    if (!navigator.geolocation) return showToast('อุปกรณ์ไม่รองรับ GPS', 'warn');
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        document.getElementById(latId).value = pos.coords.latitude.toFixed(6);
        document.getElementById(lngId).value = pos.coords.longitude.toFixed(6);
        showToast('ดึงพิกัด GPS สำเร็จ', 'success');
      },
      (err) => showToast('ดึง GPS ไม่สำเร็จ: ' + err.message, 'warn'),
      { enableHighAccuracy: true, timeout: 10000 }
    );
  }
  document.getElementById('ci-gps-btn').addEventListener('click', () => captureGps('ci_lat', 'ci_lng'));
  document.getElementById('sub-gps-btn').addEventListener('click', () => captureGps('sub_lat', 'sub_lng'));

  // --- TAB 1: Field Events & Check-ins ---
  async function loadEvents() {
    try {
      const res = await apiRequest('/v1/field/events', { auth: true });
      const evs = res.data || [];
      const sel = document.getElementById('ci_event_id');
      sel.innerHTML = evs.length
        ? evs.map((e) => `<option value="${escapeHtml(e.id)}">${escapeHtml(e.title)} (${escapeHtml(e.event_date || '')})</option>`).join('')
        : '<option value="1">กิจกรรมลงพื้นที่สวนทุเรียน</option>';
      loadCheckins();
    } catch {}
  }

  async function loadCheckins() {
    const tbody = document.getElementById('checkins-tbody');
    const eventId = document.getElementById('ci_event_id').value;
    try {
      const res = await apiRequest('/v1/field/checkins', { auth: true, query: eventId ? { event_id: eventId } : null });
      const rows = res.data || [];
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="muted">ยังไม่มีรายชื่อเช็กชื่อในกิจกรรมนี้</td></tr>';
        return;
      }
      tbody.innerHTML = rows.map((r) => `
        <tr>
          <td class="muted">${escapeHtml(r.checked_in_at || r.created_at || '')}</td>
          <td><strong>${escapeHtml(r.full_name || '-')}</strong><div class="muted">${escapeHtml(r.phone || '')}</div></td>
          <td><span class="badge badge-blue">${escapeHtml(r.checkin_method || 'qr')}</span></td>
          <td><code>${escapeHtml(r.qr_ticket_token || '-')}</code></td>
          <td class="muted">${r.gps_lat && r.gps_lng ? `${escapeHtml(r.gps_lat)}, ${escapeHtml(r.gps_lng)}` : '-'}</td>
        </tr>
      `).join('');
    } catch {
      tbody.innerHTML = '<tr><td colspan="5" class="muted">ยังไม่มีข้อมูลเช็กชื่อ</td></tr>';
    }
  }

  document.getElementById('ci_event_id').addEventListener('change', loadCheckins);

  document.getElementById('event-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) return showToast('กรุณาเข้าสู่ระบบก่อนสร้างกิจกรรม', 'warn');
    try {
      await apiRequest('/v1/field/events', {
        method: 'POST',
        auth: true,
        body: {
          title: document.getElementById('ev_title').value.trim(),
          activity_id: 1,
          community_id: Number(document.getElementById('ev_comm').value),
          event_date: document.getElementById('ev_date').value,
          location_name: document.getElementById('ev_loc').value.trim()
        }
      });
      e.target.reset();
      document.getElementById('ev_date').value = new Date().toISOString().slice(0, 10);
      showToast('สร้างกิจกรรมภาคสนามเรียบร้อย', 'success');
      loadEvents();
    } catch (err) {
      showToast('สร้างกิจกรรมไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('checkin-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      field_event_id: Number(document.getElementById('ci_event_id').value),
      checkin_method: document.getElementById('ci_method').value,
      qr_ticket_token: document.getElementById('ci_token').value.trim() || null,
      full_name: document.getElementById('ci_name').value.trim() || null,
      phone: document.getElementById('ci_phone').value.trim() || null,
      gps_lat: document.getElementById('ci_lat').value ? Number(document.getElementById('ci_lat').value) : null,
      gps_lng: document.getElementById('ci_lng').value ? Number(document.getElementById('ci_lng').value) : null,
      client_uuid: makeUuid()
    };

    if (!navigator.onLine) {
      OfflineQueue.enqueue('/v1/field/checkins', payload, payload.qr_ticket_token || payload.full_name || 'Check-in');
      showToast('เก็บข้อมูลเช็กชื่อในคิวออฟไลน์แล้ว', 'warn');
      refreshAuthUI();
      return;
    }

    try {
      await apiRequest('/v1/field/checkins', { method: 'POST', body: payload, auth: true });
      showToast('บันทึกการเช็กชื่อเรียบร้อย', 'success');
      document.getElementById('ci_token').value = '';
      document.getElementById('ci_name').value = '';
      document.getElementById('ci_phone').value = '';
      loadCheckins();
    } catch (err) {
      showToast('เช็กชื่อไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  // --- TAB 2: Dynamic Survey Builder ---
  function renderBuilderFields() {
    const wrap = document.getElementById('builder-fields-list');
    wrap.innerHTML = builderFields.map((f, idx) => `
      <div class="form-row" style="align-items:end; padding:0.55rem; background:#fff; border:1px solid var(--border); border-radius:8px; margin-bottom:0.5rem;">
        <div class="form-group" style="margin:0;">
          <label>หัวข้อคำถาม #${idx + 1}</label>
          <input class="form-control" data-bf-label="${idx}" value="${escapeHtml(f.label)}">
        </div>
        <div class="form-group" style="margin:0;">
          <label>ชนิดคำตอบ</label>
          <select class="form-control" data-bf-type="${idx}">
            <option value="text" ${f.type === 'text' ? 'selected' : ''}>ข้อความสั้น (text)</option>
            <option value="number" ${f.type === 'number' ? 'selected' : ''}>ตัวเลข (number)</option>
            <option value="select" ${f.type === 'select' ? 'selected' : ''}>ตัวเลือก (select)</option>
            <option value="rating" ${f.type === 'rating' ? 'selected' : ''}>คะแนน 1-5 (rating)</option>
            <option value="textarea" ${f.type === 'textarea' ? 'selected' : ''}>ข้อความยาว (textarea)</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label>ตัวเลือก (คั่นด้วย , สำหรับ select)</label>
          <input class="form-control" data-bf-opts="${idx}" value="${escapeHtml(f.options || '')}" placeholder="ดีมาก,ดี,ปานกลาง">
        </div>
        <div>
          <button type="button" class="btn btn-danger btn-sm" data-bf-del="${idx}">ลบข้อ</button>
        </div>
      </div>
    `).join('');

    wrap.querySelectorAll('[data-bf-label]').forEach((el) => el.addEventListener('input', () => { builderFields[el.dataset.bfLabel].label = el.value; }));
    wrap.querySelectorAll('[data-bf-type]').forEach((el) => el.addEventListener('change', () => { builderFields[el.dataset.bfType].type = el.value; }));
    wrap.querySelectorAll('[data-bf-opts]').forEach((el) => el.addEventListener('input', () => { builderFields[el.dataset.bfOpts].options = el.value; }));
    wrap.querySelectorAll('[data-bf-del]').forEach((el) => el.addEventListener('click', () => {
      builderFields.splice(Number(el.dataset.bfDel), 1);
      renderBuilderFields();
    }));
  }

  document.getElementById('add-field-btn').addEventListener('click', () => {
    builderFields.push({ id: `q${builderFields.length + 1}`, label: `คำถามข้อที่ ${builderFields.length + 1}`, type: 'text', required: false, options: '' });
    renderBuilderFields();
  });

  document.getElementById('template-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!Auth.getToken()) return showToast('กรุณาเข้าสู่ระบบก่อนสร้างแบบฟอร์ม', 'warn');
    const schema = builderFields.map((f, i) => ({
      id: f.id || `q${i + 1}`,
      label: f.label.trim() || `คำถาม #${i + 1}`,
      type: f.type,
      required: Boolean(f.required),
      options: f.type === 'select' ? String(f.options || '').split(',').map((s) => s.trim()).filter(Boolean) : undefined
    }));
    try {
      await apiRequest('/v1/forms/templates', {
        method: 'POST',
        auth: true,
        body: {
          title: document.getElementById('tpl_title').value.trim(),
          description: document.getElementById('tpl_desc').value.trim(),
          form_type: document.getElementById('tpl_type').value,
          schema_json: schema,
          is_published: 1
        }
      });
      e.target.reset();
      showToast('บันทึกและเผยแพร่แบบฟอร์มไดนามิกแล้ว', 'success');
      loadTemplates();
    } catch (err) {
      showToast('บันทึกแบบฟอร์มไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  async function loadTemplates() {
    try {
      const res = await apiRequest('/v1/forms/templates', { auth: true });
      templatesCache = res.data || [];

      document.getElementById('templates-tbody').innerHTML = templatesCache.length
        ? templatesCache.map((t) => {
            const fields = parseSchema(t.schema_json, t);
            return `
              <tr>
                <td><strong>${escapeHtml(t.title_th || t.title || '')}</strong><div class="muted">${escapeHtml(t.description_th || t.description || '')}</div></td>
                <td><span class="badge badge-blue">${escapeHtml(t.form_type || '')}</span></td>
                <td>${fields.length} ข้อ</td>
                <td>
                  <div class="btn-group">
                    <button type="button" class="btn btn-emerald btn-sm" data-use-tpl="${t.id}">เก็บข้อมูล</button>
                    <button type="button" class="btn btn-danger btn-sm" data-del-tpl="${t.id}">ปิด</button>
                  </div>
                </td>
              </tr>
            `;
          }).join('')
        : '<tr><td colspan="4" class="muted">ยังไม่มีแบบฟอร์ม</td></tr>';

      document.querySelectorAll('[data-use-tpl]').forEach((b) => b.addEventListener('click', () => {
        document.getElementById('col_template_id').value = b.dataset.useTpl;
        renderCollectorForm();
        loadSubmissions();
        switchTab('collector');
      }));

      document.querySelectorAll('[data-del-tpl]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/forms/templates/${b.dataset.delTpl}`, { method: 'DELETE', auth: true });
        showToast('ปิดแบบฟอร์มแล้ว', 'warn');
        loadTemplates();
      }));

      const colSel = document.getElementById('col_template_id');
      colSel.innerHTML = templatesCache.map((t) => `<option value="${escapeHtml(t.id)}">${escapeHtml(t.title_th || t.title || '')}</option>`).join('');
      renderCollectorForm();
      loadSubmissions();
    } catch {}
  }

  function parseSchema(raw, tpl) {
    if (Array.isArray(raw)) return raw;
    if (raw && typeof raw === 'object' && Array.isArray(raw.fields)) return raw.fields;
    try {
      const parsed = typeof raw === 'string' ? JSON.parse(raw || '[]') : raw;
      if (Array.isArray(parsed)) return parsed;
      if (parsed && Array.isArray(parsed.fields)) return parsed.fields;
    } catch {}
    if (tpl && Array.isArray(tpl.fields)) return tpl.fields;
    if (tpl && tpl.schema && Array.isArray(tpl.schema.fields)) return tpl.schema.fields;
    return [];
  }

  // --- TAB 3: Dynamic Form Collector ---
  function renderCollectorForm() {
    const id = Number(document.getElementById('col_template_id').value);
    const tpl = templatesCache.find((t) => Number(t.id) === id);
    const container = document.getElementById('dynamic-fields-container');
    if (!tpl) {
      container.innerHTML = '<p class="muted">กรุณาสร้างหรือเลือกแบบฟอร์มก่อน</p>';
      return;
    }
    const fields = parseSchema(tpl.schema_json, tpl);
    container.innerHTML = fields.map((f) => {
      const req = f.required ? 'required' : '';
      let inputHtml = `<input type="text" class="form-control" data-ans-id="${escapeHtml(f.id)}" ${req}>`;
      if (f.type === 'number') {
        inputHtml = `<input type="number" step="any" class="form-control" data-ans-id="${escapeHtml(f.id)}" ${req}>`;
      } else if (f.type === 'textarea') {
        inputHtml = `<textarea rows="2" class="form-control" data-ans-id="${escapeHtml(f.id)}" ${req}></textarea>`;
      } else if (f.type === 'rating') {
        inputHtml = `<select class="form-control" data-ans-id="${escapeHtml(f.id)}" ${req}><option value="5">5 - มากที่สุด</option><option value="4">4 - มาก</option><option value="3">3 - ปานกลาง</option><option value="2">2 - น้อย</option><option value="1">1 - น้อยที่สุด</option></select>`;
      } else if (f.type === 'select') {
        const opts = Array.isArray(f.options) ? f.options : [];
        inputHtml = `<select class="form-control" data-ans-id="${escapeHtml(f.id)}" ${req}>${opts.map((o) => `<option value="${escapeHtml(o)}">${escapeHtml(o)}</option>`).join('')}</select>`;
      }
      return `<div class="form-group"><label>${escapeHtml(f.label)} ${f.required ? '*' : ''}</label>${inputHtml}</div>`;
    }).join('');
  }

  document.getElementById('col_template_id').addEventListener('change', () => {
    renderCollectorForm();
    loadSubmissions();
  });

  document.getElementById('sub_photo').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    const info = document.getElementById('sub-photo-info');
    if (!file) { subPhotoBase64 = null; info.textContent = ''; return; }
    try {
      const res = await compressImageToDataUrl(file, 350);
      subPhotoBase64 = res.dataUrl;
      info.textContent = `บีบอัดภาพแล้ว: ${res.sizeKb} KB (≤ 350 KB)`;
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  document.getElementById('submission-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const templateId = Number(document.getElementById('col_template_id').value);
    if (!templateId) return showToast('ไม่พบแบบฟอร์มที่เลือก', 'warn');

    const answers = {};
    document.querySelectorAll('#dynamic-fields-container [data-ans-id]').forEach((el) => {
      answers[el.dataset.ansId] = el.value;
    });

    const payload = {
      template_id: templateId,
      respondent_name: document.getElementById('col_respondent').value.trim() || 'ผู้ตอบภาคสนาม',
      answers_json: answers,
      gps_lat: document.getElementById('sub_lat').value ? Number(document.getElementById('sub_lat').value) : null,
      gps_lng: document.getElementById('sub_lng').value ? Number(document.getElementById('sub_lng').value) : null,
      photo_base64: subPhotoBase64,
      client_uuid: makeUuid()
    };

    if (!navigator.onLine) {
      OfflineQueue.enqueue('/v1/forms/submissions', payload, payload.respondent_name);
      showToast('เก็บคำตอบในคิวออฟไลน์แล้ว', 'warn');
      refreshAuthUI();
      return;
    }

    try {
      await apiRequest('/v1/forms/submissions', { method: 'POST', body: payload, auth: true });
      showToast('บันทึกคำตอบแบบสำรวจเรียบร้อย', 'success');
      document.getElementById('col_respondent').value = '';
      document.getElementById('sub_photo').value = '';
      document.getElementById('sub-photo-info').textContent = '';
      subPhotoBase64 = null;
      loadSubmissions();
    } catch (err) {
      showToast('ส่งคำตอบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  async function loadSubmissions() {
    const tbody = document.getElementById('submissions-tbody');
    const tplId = document.getElementById('col_template_id').value;
    try {
      const res = await apiRequest('/v1/forms/submissions', { auth: true, query: tplId ? { template_id: tplId } : null });
      const rows = res.data || [];
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีข้อมูลคำตอบสำหรับแบบฟอร์มนี้</td></tr>';
        return;
      }
      tbody.innerHTML = rows.map((r) => {
        const rawAns = r.answers_json ?? r.payload_json ?? {};
        const ansStr = typeof rawAns === 'string' ? rawAns : JSON.stringify(rawAns);
        return `
          <tr>
            <td class="muted">${escapeHtml(r.submitted_at || r.created_at || '')}</td>
            <td><strong>${escapeHtml(r.respondent_name || '-')}</strong></td>
            <td class="muted">${escapeHtml(ansStr.slice(0, 120))}</td>
            <td class="muted">${r.gps_lat && r.gps_lng ? `${escapeHtml(r.gps_lat)}, ${escapeHtml(r.gps_lng)}` : '-'}</td>
          </tr>
        `;
      }).join('');
    } catch {
      tbody.innerHTML = '<tr><td colspan="4" class="muted">ยังไม่มีข้อมูลคำตอบ</td></tr>';
    }
  }

  initTabs();
  renderBuilderFields();
  refreshAuthUI();
  loadEvents();
  loadTemplates();
  window.addEventListener('online', refreshAuthUI);
  window.addEventListener('offline', refreshAuthUI);
})();
