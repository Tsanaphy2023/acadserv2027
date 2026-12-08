(function () {
  'use strict';
  const { apiRequest, renderQrSvg, escapeHtml, showToast } = window.AcadAPI;

  const params = new URLSearchParams(window.location.search);
  const preselectAct = params.get('activity_id') || '';

  async function initForm() {
    try {
      const res = await apiRequest('/v1/public/overview');
      const d = res.data || {};

      const actSel = document.getElementById('activity_id');
      const acts = d.activities || [];
      actSel.innerHTML = acts.length
        ? acts.map((a) => {
            const t = a.title_th || a.title || a.name || '';
            const dt = a.start_datetime ? String(a.start_datetime).slice(0, 10) : (a.event_date || '');
            return `<option value="${escapeHtml(a.id)}">${escapeHtml(t)} ${dt ? '(' + escapeHtml(dt) + ')' : ''}</option>`;
          }).join('')
        : '<option value="1">อบรมเชิงปฏิบัติการ RBRU Bio-NPlus &amp; AI</option>';
      if (preselectAct) actSel.value = preselectAct;

      const comSel = document.getElementById('community_id');
      const comms = d.communities || [];
      comSel.innerHTML = comms.length
        ? comms.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name_th || c.name)} (${escapeHtml(c.province || '')})</option>`).join('')
        : '<option value="1">ต.บ่อพลอย อ.บ่อไร่ จ.ตราด</option><option value="2">ต.ช้างข้าม อ.นายายอาม จ.จันทบุรี</option>';

      const tgSel = document.getElementById('target_group_id');
      const tgs = d.target_groups || [];
      tgSel.innerHTML = tgs.length
        ? tgs.map((t) => `<option value="${escapeHtml(t.id)}">${escapeHtml(t.name_th || t.name)}</option>`).join('')
        : '<option value="1">เกษตรกรชาวสวนทุเรียน</option>';
    } catch (err) {
      showToast('โหลดตัวเลือกไม่สำเร็จ: ' + err.message, 'warn');
    }
  }

  document.getElementById('register-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      activity_id: Number(document.getElementById('activity_id').value),
      full_name: document.getElementById('full_name').value.trim(),
      phone: document.getElementById('phone').value.trim(),
      community_id: Number(document.getElementById('community_id').value),
      target_group_id: Number(document.getElementById('target_group_id').value),
      is_enterprise_member: document.getElementById('is_enterprise_member').checked ? 1 : 0,
      notes: document.getElementById('notes').value.trim()
    };

    try {
      const res = await apiRequest('/v1/public/register', { method: 'POST', body: payload });
      const data = res.data || {};
      const token = data.qr_ticket_token || `ACAD-${data.registration_id || Date.now()}`;
      const actText = document.getElementById('activity_id').selectedOptions[0]?.textContent || '';

      const dedupEl = document.getElementById('dedup-alert');
      if (data.dedup_warning) {
        dedupEl.textContent = `แจ้งเตือนระบบกันนับซ้ำ: ${data.dedup_warning}`;
        dedupEl.classList.remove('hidden');
      } else {
        dedupEl.classList.add('hidden');
      }

      document.getElementById('ticket-status').textContent = `สถานะ: ${data.status || 'registered'}`;
      document.getElementById('ticket-activity').textContent = actText;
      document.getElementById('ticket-qr').innerHTML = renderQrSvg(token, 180);
      document.getElementById('ticket-token').textContent = token;
      document.getElementById('ticket-person').textContent = `${payload.full_name} • ${payload.phone} (รหัสใบสมัคร #${data.registration_id || '-'})`;

      const sec = document.getElementById('ticket-section');
      sec.classList.remove('hidden');
      sec.scrollIntoView({ behavior: 'smooth' });
      showToast('ลงทะเบียนสำเร็จและออก QR e-Ticket แล้ว', 'success');
    } catch (err) {
      showToast('ลงทะเบียนไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  initForm();
})();
