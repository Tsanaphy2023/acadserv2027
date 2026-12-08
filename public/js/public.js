(function () {
  'use strict';
  const { apiRequest, escapeHtml, formatTHB, showToast } = window.AcadAPI;

  let teamCache = [];

  async function loadOverview() {
    try {
      const res = await apiRequest('/v1/public/overview');
      const d = res.data || {};
      const settings = d.project_settings || {};
      const budget = d.budget_summary || {};
      const quarters = budget.quarters || { Q1: 65000, Q2: 90000, Q3: 97000, Q4: 28000 };
      const total = Number(budget.total || 280000);

      if (settings.project_title_th) {
        document.getElementById('project-title').textContent = settings.project_title_th;
      }
      document.getElementById('budget-total-badge').textContent = `งบประมาณฐาน: ${formatTHB(total)} บาท`;
      document.getElementById('kpi-budget').textContent = `${formatTHB(total)} บ.`;

      // Render Quarter Burn Grid
      const qGrid = document.getElementById('quarter-burn-grid');
      const qLabels = {
        Q1: 'Q1 (พ.ย. 69 – ม.ค. 70)',
        Q2: 'Q2 (ก.พ. – เม.ย. 70)',
        Q3: 'Q3 (พ.ค. – ก.ค. 70)',
        Q4: 'Q4 (ก.ค. – 6 ส.ค. 70)'
      };
      qGrid.innerHTML = ['Q1', 'Q2', 'Q3', 'Q4'].map((q) => {
        const amt = Number(quarters[q] || 0);
        const pct = total > 0 ? Math.round((amt / total) * 100) : 0;
        return `
          <div class="kpi-card" style="border-left-color:#10b981;">
            <div class="kpi-label">${qLabels[q]}</div>
            <div class="kpi-value" style="font-size:1.25rem;">${formatTHB(amt)} บ.</div>
            <div class="kpi-sub">สัดส่วน ${pct}% ของงบโครงการ</div>
            <div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div>
          </div>
        `;
      }).join('');

      // Render Announcements
      const annEl = document.getElementById('announcements-list');
      const anns = d.announcements || [];
      if (!anns.length) {
        annEl.innerHTML = '<p class="muted">ยังไม่มีข่าวประชาสัมพันธ์</p>';
      } else {
        annEl.innerHTML = anns.map((a) => `
          <article style="padding:0.75rem 0; border-bottom:1px solid var(--border);">
            <div style="display:flex; justify-content:space-between; gap:0.5rem; flex-wrap:wrap;">
              <strong>${escapeHtml(a.title_th || a.title || '')}</strong>
              <span class="badge badge-blue">${escapeHtml(a.category || 'ข่าวกิจกรรม')}</span>
            </div>
            <p class="muted" style="margin:0.3rem 0 0;">${escapeHtml(a.summary_th || a.summary || a.content || '')}</p>
          </article>
        `).join('');
      }

      // Render Activities
      const actEl = document.getElementById('activities-list');
      const acts = d.activities || [];
      if (!acts.length) {
        actEl.innerHTML = '<p class="muted">ยังไม่มีรายการกิจกรรมเปิดรับสมัคร</p>';
      } else {
        actEl.innerHTML = acts.map((act) => {
          const actTitle = act.title_th || act.title || act.name || '';
          const actLoc = act.venue || act.location || '';
          const actDate = act.start_datetime ? String(act.start_datetime).slice(0, 10) : (act.event_date || '');
          const capText = act.capacity ? `• รับ ${act.capacity} ราย` : '';
          return `
          <div style="padding:0.75rem 0; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;">
            <div>
              <strong>${escapeHtml(actTitle)}</strong>
              <div class="muted">${escapeHtml(actLoc)} ${actDate ? '• ' + escapeHtml(actDate) : ''} ${escapeHtml(capText)}</div>
            </div>
            <a class="btn btn-emerald btn-sm" href="register.html?activity_id=${encodeURIComponent(act.id)}">สมัครเข้าร่วม</a>
          </div>
        `;
        }).join('');
      }
    } catch (err) {
      showToast('ไม่สามารถโหลดข้อมูลภาพรวม: ' + err.message, 'warn');
    }
  }

  async function loadTeam() {
    const grid = document.getElementById('leqs-team-grid');
    try {
      const res = await apiRequest('/v1/public/team');
      teamCache = res.data || [];
      if (!teamCache.length) {
        grid.innerHTML = '<p class="muted">ยังไม่มีข้อมูลคณะทำงาน (สามารถกดซิงค์ LEQs ได้ที่ Admin CMS)</p>';
        return;
      }
      grid.innerHTML = teamCache.map((m, idx) => {
        const accent = m.accent_color || '#1b5e20';
        const photo = m.photo_path
          ? (m.photo_path.startsWith('http') || m.photo_path.startsWith('assets/') ? m.photo_path : `assets/images/team/${m.photo_path}`)
          : 'assets/images/team/speaker_chewa.png';
        return `
          <article class="team-card" style="--accent:${escapeHtml(accent)};" data-team-idx="${idx}" tabindex="0">
            <div class="team-card-top">
              <img class="team-avatar" src="${escapeHtml(photo)}" alt="${escapeHtml(m.name_th)}" onerror="this.style.visibility='hidden'">
              <div>
                <span class="sphere-tag" style="background:${escapeHtml(accent)};">${escapeHtml(m.leqs_sphere || 'LEQs')}</span>
                <h3 style="font-size:1.02rem; margin:0.25rem 0 0.1rem;">${escapeHtml(m.name_th)}</h3>
                <div class="muted" style="font-size:0.84rem;">${escapeHtml(m.department || '')}</div>
              </div>
            </div>
            <div style="font-size:0.9rem; font-weight:600; color:var(--text);">${escapeHtml(m.project_role || '')}</div>
            <div class="muted" style="font-size:0.85rem;">${escapeHtml((m.bio || '').slice(0, 110))}${(m.bio || '').length > 110 ? '...' : ''}</div>
          </article>
        `;
      }).join('');

      grid.querySelectorAll('.team-card').forEach((card) => {
        card.addEventListener('click', () => openTeamModal(Number(card.dataset.teamIdx)));
      });
    } catch (err) {
      grid.innerHTML = `<p class="muted">โหลดคณะทำงานไม่สำเร็จ: ${escapeHtml(err.message)}</p>`;
    }
  }

  function openTeamModal(idx) {
    const m = teamCache[idx];
    if (!m) return;
    const accent = m.accent_color || '#1b5e20';
    const photo = m.photo_path
      ? (m.photo_path.startsWith('http') || m.photo_path.startsWith('assets/') ? m.photo_path : `assets/images/team/${m.photo_path}`)
      : 'assets/images/team/speaker_chewa.png';

    const imgEl = document.getElementById('modal-photo');
    imgEl.src = photo;
    imgEl.style.borderColor = accent;
    imgEl.style.visibility = 'visible';

    const sphereEl = document.getElementById('modal-sphere');
    sphereEl.textContent = m.leqs_sphere || 'LEQs';
    sphereEl.style.background = accent;

    document.getElementById('modal-name').textContent = m.name_th || '';
    document.getElementById('modal-name-en').textContent = m.name_en || '';
    document.getElementById('modal-role').textContent = m.project_role || '-';
    document.getElementById('modal-dept').textContent = `${m.department || ''} ${m.faculty ? '• ' + m.faculty : ''}`;
    document.getElementById('modal-bio').textContent = m.bio || '';

    let areas = [];
    try {
      areas = Array.isArray(m.research_areas_json) ? m.research_areas_json : JSON.parse(m.research_areas_json || '[]');
    } catch {
      areas = [];
    }
    document.getElementById('modal-areas').innerHTML = areas.length
      ? `<strong>ความเชี่ยวชาญ:</strong><div class="btn-group" style="margin-top:0.4rem;">${areas.map((a) => `<span class="badge badge-green">${escapeHtml(a)}</span>`).join('')}</div>`
      : '';

    document.getElementById('team-modal').classList.add('open');
  }

  document.getElementById('modal-close').addEventListener('click', () => {
    document.getElementById('team-modal').classList.remove('open');
  });
  document.getElementById('team-modal').addEventListener('click', (e) => {
    if (e.target.id === 'team-modal') e.target.classList.remove('open');
  });

  loadOverview();
  loadTeam();
})();
