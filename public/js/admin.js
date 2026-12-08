(function () {
  'use strict';
  const { apiRequest, apiUrl, Auth, escapeHtml, formatTHB, showToast } = window.AcadAPI;

  let budgetRows = [];
  let teamRows = [];

  function initTabs() {
    document.querySelectorAll('#cms-tabs .tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('#cms-tabs .tab-btn').forEach((b) => b.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach((p) => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(`tab-${btn.dataset.tab}`)?.classList.add('active');
      });
    });
  }

  function refreshUI() {
    const user = Auth.getUser();
    const token = Auth.getToken();
    const hasAdminRole = Boolean(user && ['pi_admin', 'researcher'].includes(user.role));
    const loggedIn = Boolean(user && token && hasAdminRole);

    const loginCard = document.getElementById('admin-login-card');
    loginCard.classList.toggle('hidden', loggedIn);
    document.getElementById('admin-workspace').classList.toggle('hidden', !loggedIn);

    let roleAlert = document.getElementById('admin-role-alert');
    if (user && token && !hasAdminRole) {
      if (!roleAlert) {
        roleAlert = document.createElement('div');
        roleAlert.id = 'admin-role-alert';
        roleAlert.className = 'alert alert-amber';
        loginCard.insertBefore(roleAlert, loginCard.querySelector('form'));
      }
      roleAlert.textContent = `บัญชีปัจจุบัน (${user.username || user.full_name} / ${user.role}) ไม่มีสิทธิ์เข้าถึงระบบหลังบ้าน กรุณาเข้าสู่ระบบด้วยบัญชีผู้ดูแลหรือนักวิจัย (pi_admin / researcher)`;
      roleAlert.classList.remove('hidden');
    } else if (roleAlert) {
      roleAlert.classList.add('hidden');
    }

    if (loggedIn) {
      document.getElementById('admin-user-label').textContent = `${user.full_name || user.username} (${user.role})`;
      document.getElementById('export-budget').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'budget' });
      document.getElementById('export-regs').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'registrations' });
      document.getElementById('export-logs').href = apiUrl('/v1/analytics/summary', { format: 'csv', dataset: 'fertilizer_logs' });
      loadAllAdminData();
    }
  }

  document.getElementById('admin-login-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await Auth.pinLogin(document.getElementById('admin-id').value, document.getElementById('admin-pin').value);
      showToast('เข้าสู่ระบบ Admin CMS เรียบร้อย', 'success');
      refreshUI();
    } catch (err) {
      showToast('เข้าสู่ระบบไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('admin-logout-btn').addEventListener('click', () => {
    Auth.clearSession();
    showToast('ออกจากระบบแล้ว', 'warn');
    refreshUI();
  });

  async function loadAllAdminData() {
    await Promise.allSettled([
      loadAnalytics(),
      loadBudget(),
      loadTeam(),
      loadMaster(),
      loadPR(),
      loadSettingsAndUsers()
    ]);
  }

  async function loadAnalytics() {
    try {
      const res = await apiRequest('/v1/analytics/summary', { auth: true });
      const d = res.data || {};
      const budget = d.budget || d.budget_summary || {};
      const quarters = budget.quarters || { Q1: 0, Q2: 0, Q3: 0, Q4: 0 };
      const total = Number(budget.total_planned ?? budget.total ?? 0);
      const regCount = d.registrations?.total ?? d.registrations_count ?? d.counts?.registrations ?? 0;
      const fertCount = d.field_activity?.fertilizer_logs ?? d.fertilizer_logs_count ?? d.counts?.fertilizer_logs ?? 0;
      const seTools = d.field_activity?.social_engineer_by_tool || [];
      const seCount = Array.isArray(seTools)
        ? seTools.reduce((acc, row) => acc + Number(row.cnt || 0), 0)
        : (d.social_records_count ?? d.counts?.social_records ?? 0);

      document.getElementById('analytics-kpis').innerHTML = `
        <div class="kpi-card"><div class="kpi-label">งบประมาณรวมสด (DB)</div><div class="kpi-value">${formatTHB(total)} บ.</div></div>
        <div class="kpi-card"><div class="kpi-label">ผู้สมัครออนไลน์ทั้งหมด</div><div class="kpi-value">${escapeHtml(regCount)} ราย</div></div>
        <div class="kpi-card"><div class="kpi-label">บันทึกสมุดปุ๋ยเกษตรกร</div><div class="kpi-value">${escapeHtml(fertCount)} รายการ</div></div>
        <div class="kpi-card"><div class="kpi-label">บันทึกวิศวกรสังคม</div><div class="kpi-value">${escapeHtml(seCount)} รายการ</div></div>
      `;

      document.getElementById('analytics-quarters').innerHTML = ['Q1', 'Q2', 'Q3', 'Q4'].map((q) => {
        const amt = Number(quarters[q] || 0);
        const pct = total > 0 ? Math.round((amt / total) * 100) : 0;
        return `
          <div class="kpi-card" style="border-left-color:#10b981;">
            <div class="kpi-label">${q}</div>
            <div class="kpi-value" style="font-size:1.25rem;">${formatTHB(amt)} บ.</div>
            <div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div>
          </div>
        `;
      }).join('');
    } catch {}
  }

  // --- Budget CRUD ---
  async function loadBudget() {
    try {
      const res = await apiRequest('/v1/admin/budget', { auth: true });
      budgetRows = res.data || [];
      const qSum = { Q1: 0, Q2: 0, Q3: 0, Q4: 0 };
      let total = 0;
      budgetRows.forEach((r) => {
        const amt = Number(r.planned_amount || 0);
        total += amt;
        if (qSum[r.quarter] !== undefined) qSum[r.quarter] += amt;
      });
      document.getElementById('budget-live-total').textContent = formatTHB(total);
      document.getElementById('b-q1').textContent = formatTHB(qSum.Q1);
      document.getElementById('b-q2').textContent = formatTHB(qSum.Q2);
      document.getElementById('b-q3').textContent = formatTHB(qSum.Q3);
      document.getElementById('b-q4').textContent = formatTHB(qSum.Q4);

      document.getElementById('budget-tbody').innerHTML = budgetRows.map((r) => `
        <tr>
          <td>Act ${escapeHtml(r.activity_no || r.activity_id || '')}</td>
          <td><span class="badge badge-blue">${escapeHtml(r.quarter || '')}</span></td>
          <td>${escapeHtml(r.item_name || r.description || '')}</td>
          <td class="text-right">${formatTHB(r.planned_amount)}</td>
          <td class="text-right">${formatTHB(r.disbursed_amount)}</td>
          <td>
            <button type="button" class="btn btn-outline btn-sm" data-edit-budget="${r.id}">แก้</button>
            <button type="button" class="btn btn-danger btn-sm" data-del-budget="${r.id}">ปิด</button>
          </td>
        </tr>
      `).join('');

      document.querySelectorAll('[data-edit-budget]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const r = budgetRows.find((x) => String(x.id) === btn.dataset.editBudget);
          if (!r) return;
          document.getElementById('b-id').value = r.id;
          document.getElementById('b-act').value = r.activity_no || r.activity_id || '1';
          document.getElementById('b-quarter').value = r.quarter || 'Q1';
          document.getElementById('b-name').value = r.item_name || r.description || '';
          document.getElementById('b-planned').value = r.planned_amount || 0;
          document.getElementById('b-disbursed').value = r.disbursed_amount || 0;
        });
      });

      document.querySelectorAll('[data-del-budget]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          await apiRequest(`/v1/admin/budget/${btn.dataset.delBudget}`, { method: 'DELETE', auth: true });
          showToast('ปิดรายการงบประมาณ (Soft-Delete) แล้ว', 'warn');
          loadBudget();
          loadAnalytics();
        });
      });
    } catch {}
  }

  document.getElementById('budget-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('b-id').value;
    const payload = {
      activity_no: Number(document.getElementById('b-act').value),
      quarter: document.getElementById('b-quarter').value,
      item_name: document.getElementById('b-name').value.trim(),
      planned_amount: Number(document.getElementById('b-planned').value),
      disbursed_amount: Number(document.getElementById('b-disbursed').value || 0)
    };
    try {
      if (id) {
        await apiRequest(`/v1/admin/budget/${id}`, { method: 'PUT', body: payload, auth: true });
      } else {
        await apiRequest('/v1/admin/budget', { method: 'POST', body: payload, auth: true });
      }
      document.getElementById('budget-form').reset();
      document.getElementById('b-id').value = '';
      showToast('บันทึกงบประมาณสำเร็จ (อัปเดตตัวหาร SROI แล้ว)', 'success');
      loadBudget();
      loadAnalytics();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
  document.getElementById('b-reset').addEventListener('click', () => {
    document.getElementById('budget-form').reset();
    document.getElementById('b-id').value = '';
  });

  // --- LEQs Team CRUD + 1-Click Sync ---
  async function loadTeam() {
    try {
      const res = await apiRequest('/v1/admin/team', { auth: true });
      teamRows = res.data || [];
      document.getElementById('team-tbody').innerHTML = teamRows.map((m) => `
        <tr>
          <td>${escapeHtml(m.display_order || '')}</td>
          <td><strong>${escapeHtml(m.name_th)}</strong><div class="muted">${escapeHtml(m.slug)}</div></td>
          <td>${escapeHtml(m.project_role || '')}</td>
          <td><span class="sphere-tag" style="background:${escapeHtml(m.accent_color || '#1b5e20')}">${escapeHtml(m.leqs_sphere || '')}</span></td>
          <td class="muted">${escapeHtml(m.photo_path || '')}</td>
          <td>
            <button type="button" class="btn btn-outline btn-sm" data-edit-team="${m.id}">แก้</button>
            <button type="button" class="btn btn-danger btn-sm" data-del-team="${m.id}">ปิด</button>
          </td>
        </tr>
      `).join('');

      document.querySelectorAll('[data-edit-team]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const m = teamRows.find((x) => String(x.id) === btn.dataset.editTeam);
          if (!m) return;
          document.getElementById('t-id').value = m.id;
          document.getElementById('t-slug').value = m.slug || '';
          document.getElementById('t-name-th').value = m.name_th || '';
          document.getElementById('t-role').value = m.project_role || '';
          document.getElementById('t-sphere').value = m.leqs_sphere || '';
          document.getElementById('t-color').value = m.accent_color || '#10b981';
          document.getElementById('t-photo').value = m.photo_path || '';
        });
      });

      document.querySelectorAll('[data-del-team]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          await apiRequest(`/v1/admin/team/${btn.dataset.delTeam}`, { method: 'DELETE', auth: true });
          showToast('ปิดการแสดงโปรไฟล์แล้ว', 'warn');
          loadTeam();
        });
      });
    } catch {}
  }

  document.getElementById('sync-leqs-btn').addEventListener('click', async () => {
    try {
      await apiRequest('/v1/admin/team/import-leqs', { method: 'POST', body: {}, auth: true });
      showToast('ซิงค์คณะทำงาน LEQs 6 ท่านจาก LOQs-xAI2027 เรียบร้อย', 'success');
      loadTeam();
    } catch (err) {
      showToast('ซิงค์ไม่สำเร็จ: ' + err.message, 'error');
    }
  });

  document.getElementById('team-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('t-id').value;
    const payload = {
      slug: document.getElementById('t-slug').value.trim(),
      name_th: document.getElementById('t-name-th').value.trim(),
      project_role: document.getElementById('t-role').value.trim(),
      leqs_sphere: document.getElementById('t-sphere').value.trim(),
      accent_color: document.getElementById('t-color').value.trim(),
      photo_path: document.getElementById('t-photo').value.trim()
    };
    try {
      if (id) {
        await apiRequest(`/v1/admin/team/${id}`, { method: 'PUT', body: payload, auth: true });
      } else {
        await apiRequest('/v1/admin/team', { method: 'POST', body: payload, auth: true });
      }
      document.getElementById('team-form').reset();
      document.getElementById('t-id').value = '';
      showToast('บันทึกข้อมูลคณะทำงานแล้ว', 'success');
      loadTeam();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
  document.getElementById('t-reset').addEventListener('click', () => {
    document.getElementById('team-form').reset();
    document.getElementById('t-id').value = '';
  });

  // --- Communities & Target Groups ---
  async function loadMaster() {
    try {
      const [cRes, tgRes] = await Promise.all([
        apiRequest('/v1/admin/communities', { auth: true }),
        apiRequest('/v1/admin/target-groups', { auth: true })
      ]);
      document.getElementById('comm-tbody').innerHTML = (cRes.data || []).map((c) => `
        <tr>
          <td>${escapeHtml(c.name_th || c.name)}</td>
          <td>${escapeHtml(c.province || '')}</td>
          <td>${escapeHtml(c.mou_partner || '')}</td>
          <td><button type="button" class="btn btn-danger btn-sm" data-del-comm="${c.id}">ปิด</button></td>
        </tr>
      `).join('');
      document.getElementById('tg-tbody').innerHTML = (tgRes.data || []).map((t) => `
        <tr>
          <td>${escapeHtml(t.name_th || t.name)}</td>
          <td>${escapeHtml(t.target_quota ?? t.quota ?? '')}</td>
          <td><button type="button" class="btn btn-danger btn-sm" data-del-tg="${t.id}">ปิด</button></td>
        </tr>
      `).join('');

      document.querySelectorAll('[data-del-comm]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/communities/${b.dataset.delComm}`, { method: 'DELETE', auth: true });
        loadMaster();
      }));
      document.querySelectorAll('[data-del-tg]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/target-groups/${b.dataset.delTg}`, { method: 'DELETE', auth: true });
        loadMaster();
      }));
    } catch {}
  }

  document.getElementById('comm-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/admin/communities', {
        method: 'POST',
        auth: true,
        body: {
          name_th: document.getElementById('c-name').value.trim(),
          province: document.getElementById('c-province').value.trim(),
          mou_partner: document.getElementById('c-mou').value.trim()
        }
      });
      e.target.reset();
      showToast('เพิ่มชุมชนใหม่เรียบร้อย', 'success');
      loadMaster();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  document.getElementById('tg-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/admin/target-groups', {
        method: 'POST',
        auth: true,
        body: {
          name_th: document.getElementById('tg-name').value.trim(),
          target_quota: Number(document.getElementById('tg-quota').value || 0)
        }
      });
      e.target.reset();
      showToast('เพิ่มกลุ่มเป้าหมายแล้ว', 'success');
      loadMaster();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  // --- PR, Activities & Registrations ---
  async function loadPR() {
    try {
      const [aRes, actRes, regRes] = await Promise.all([
        apiRequest('/v1/admin/announcements', { auth: true }),
        apiRequest('/v1/admin/activities', { auth: true }),
        apiRequest('/v1/admin/registrations', { auth: true })
      ]);
      document.getElementById('ann-tbody').innerHTML = (aRes.data || []).map((a) => `
        <tr><td><strong>${escapeHtml(a.title_th || a.title || '')}</strong></td><td><button type="button" class="btn btn-danger btn-sm" data-del-ann="${a.id}">ปิด</button></td></tr>
      `).join('');
      document.getElementById('act-tbody').innerHTML = (actRes.data || []).map((a) => `
        <tr><td>${escapeHtml(a.title_th || a.title || a.name || '')}</td><td>${escapeHtml((a.start_datetime ? String(a.start_datetime).slice(0, 10) : a.event_date) || '')} (${escapeHtml(a.capacity || '-')})</td><td><button type="button" class="btn btn-danger btn-sm" data-del-act="${a.id}">ปิด</button></td></tr>
      `).join('');
      document.getElementById('reg-tbody').innerHTML = (regRes.data || []).map((r) => `
        <tr>
          <td>${escapeHtml(r.id)}</td>
          <td>${escapeHtml(r.applicant_name || r.full_name || '')}</td>
          <td>${escapeHtml(r.phone)}</td>
          <td><span class="badge badge-green">${escapeHtml(r.status || 'registered')}</span></td>
          <td><code>${escapeHtml(r.qr_ticket_token || '')}</code></td>
          <td>
            <button type="button" class="btn btn-emerald btn-sm" data-approve-reg="${r.id}">อนุมัติ</button>
            <button type="button" class="btn btn-danger btn-sm" data-del-reg="${r.id}">ปิด</button>
          </td>
        </tr>
      `).join('');

      document.querySelectorAll('[data-del-ann]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/announcements/${b.dataset.delAnn}`, { method: 'DELETE', auth: true });
        loadPR();
      }));
      document.querySelectorAll('[data-del-act]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/activities/${b.dataset.delAct}`, { method: 'DELETE', auth: true });
        loadPR();
      }));
      document.querySelectorAll('[data-approve-reg]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/registrations/${b.dataset.approveReg}`, { method: 'PUT', body: { status: 'approved' }, auth: true });
        showToast('อนุมัติใบสมัครแล้ว', 'success');
        loadPR();
      }));
      document.querySelectorAll('[data-del-reg]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/registrations/${b.dataset.delReg}`, { method: 'DELETE', auth: true });
        loadPR();
      }));
    } catch {}
  }

  document.getElementById('ann-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/admin/announcements', {
        method: 'POST',
        auth: true,
        body: {
          title: document.getElementById('a-title').value.trim(),
          summary: document.getElementById('a-summary').value.trim()
        }
      });
      e.target.reset();
      showToast('เผยแพร่ข่าว PR แล้ว', 'success');
      loadPR();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  document.getElementById('act-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/admin/activities', {
        method: 'POST',
        auth: true,
        body: {
          title: document.getElementById('act-title').value.trim(),
          event_date: document.getElementById('act-date').value,
          capacity: Number(document.getElementById('act-cap').value || 30)
        }
      });
      e.target.reset();
      showToast('สร้างกิจกรรมใหม่แล้ว', 'success');
      loadPR();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  // --- Settings & Users ---
  async function loadSettingsAndUsers() {
    try {
      const [sRes, uRes] = await Promise.all([
        apiRequest('/v1/admin/settings', { auth: true }),
        apiRequest('/v1/admin/users', { auth: true })
      ]);
      const s = sRes.data || {};
      if (s.project_title_th) document.getElementById('set-title').value = s.project_title_th;
      if (s.target_farmers) document.getElementById('set-farmers').value = s.target_farmers;
      if (s.kpi_gvh_pct) document.getElementById('set-gvh').value = s.kpi_gvh_pct;
      if (s.kpi_sroi_min) document.getElementById('set-sroi').value = s.kpi_sroi_min;

      document.getElementById('users-tbody').innerHTML = (uRes.data || []).map((u) => `
        <tr>
          <td><code>${escapeHtml(u.username)}</code></td>
          <td>${escapeHtml(u.full_name || '')}</td>
          <td><span class="badge badge-blue">${escapeHtml(u.role)}</span></td>
          <td><button type="button" class="btn btn-danger btn-sm" data-del-user="${u.id}">ปิด</button></td>
        </tr>
      `).join('');

      document.querySelectorAll('[data-del-user]').forEach((b) => b.addEventListener('click', async () => {
        await apiRequest(`/v1/admin/users/${b.dataset.delUser}`, { method: 'DELETE', auth: true });
        loadSettingsAndUsers();
      }));
    } catch {}
  }

  document.getElementById('settings-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiRequest('/v1/admin/settings', {
        method: 'PUT',
        auth: true,
        body: {
          project_title_th: document.getElementById('set-title').value.trim(),
          target_farmers: Number(document.getElementById('set-farmers').value),
          kpi_gvh_pct: Number(document.getElementById('set-gvh').value),
          kpi_sroi_min: Number(document.getElementById('set-sroi').value)
        }
      });
      showToast('บันทึกการตั้งค่าโครงการแล้ว', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  initTabs();
  refreshUI();
})();
