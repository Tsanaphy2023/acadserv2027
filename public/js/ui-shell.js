/**
 * AcadServ2027 Unified UI Shell — Hybrid Dual-Theme (Light Cyber-Glass + Dark xAI HUD)
 * Floating Pill Glass Navbar with Grouped Dropdowns, Theme Toggle & Ambient Orbs
 */
(function () {
  'use strict';

  const THEME_KEY = 'acadserv_theme';

  // Apply saved theme immediately to prevent FOUC
  function applyTheme(theme) {
    const t = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
    try {
      localStorage.setItem(THEME_KEY, t);
    } catch {}
    const btn = document.getElementById('theme-toggle-btn');
    if (btn) {
      btn.innerHTML = t === 'dark' ? '☀️ <span>สว่าง</span>' : '🌙 <span>xAI มืด</span>';
      btn.setAttribute('aria-pressed', t === 'dark' ? 'true' : 'false');
    }
  }

  const initialTheme = (() => {
    try {
      return localStorage.getItem(THEME_KEY) || 'light';
    } catch {
      return 'light';
    }
  })();
  applyTheme(initialTheme);

  const currentPage = (window.location.pathname.split('/').pop() || 'index.html').toLowerCase();

  const NAV_GROUPS = [
    {
      label: 'เกษตรกร & ลงพื้นที่',
      pages: ['farmer.html', 'register.html', 'social.html', 'field-ops.html'],
      items: [
        { href: 'farmer.html', title: 'แอปเกษตรกร (AI ปุ๋ยทุเรียน)', desc: 'คำนวณสูตรลด N ≥ 25% & สมุดใบเสร็จ' },
        { href: 'register.html', title: 'สมัครเข้าร่วมกิจกรรมออนไลน์', desc: 'ลงทะเบียนกันนับซ้ำ + QR e-Ticket' },
        { href: 'social.html', title: 'พอร์ทัล นศ.วิศวกรสังคม', desc: '4 เครื่องมือ + 3 รายวิชาบูรณาการ' },
        { href: 'field-ops.html', title: 'ภาคสนาม GPS/QR & แบบสำรวจ', desc: 'เช็กชื่อหน้างาน + Dynamic Survey Builder' }
      ]
    },
    {
      label: 'วิจัย & อบรม',
      pages: ['bionplus.html', 'rcbd.html', 'training.html', 'manual.html'],
      items: [
        { href: 'bionplus.html', title: 'ห้องแล็บ RBRU Bio-NPlus QC', desc: '300 ชุด • F4 QC Gate • ป้าย QR รุ่นผลิต' },
        { href: 'rcbd.html', title: 'แปลงทดลอง RCBD & ANOVA', desc: '2 พื้นที่ × 16 สัปดาห์ • DMRT อัตโนมัติ' },
        { href: 'training.html', title: 'ระบบอบรม LMS & e-Certificate', desc: 'ข้อสอบ BCG 10 ข้อ • Paired t-test & ⟨g⟩' },
        { href: 'manual.html', title: 'คู่มือเกษตรกร (Web / Print PDF)', desc: '5 บทครบวงจร + QR Deep-Links' }
      ]
    },
    {
      label: 'ผู้บริหาร & หลังบ้าน',
      pages: ['impact.html', 'admin.html'],
      items: [
        { href: 'impact.html', title: 'แดชบอร์ดผู้บริหาร & SROI', desc: 'GVH ≥ 15% • SROI สด • 10 CSV Exports' },
        { href: 'admin.html', title: 'ระบบหลังบ้าน Admin CMS', desc: 'จัดการงบ 280k • ทีม LEQs • PR/CRUD' }
      ]
    }
  ];

  function buildNavbarHtml() {
    const isHome = currentPage === '' || currentPage === 'index.html';
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

    const groupsHtml = NAV_GROUPS.map((g, idx) => {
      const groupActive = g.pages.includes(currentPage);
      const itemsHtml = g.items.map((it) => {
        const activeCls = it.href === currentPage ? ' active' : '';
        return `
          <a class="fnav-drop-item${activeCls}" href="${it.href}">
            <strong>${it.title}</strong>
            <span>${it.desc}</span>
          </a>
        `;
      }).join('');

      return `
        <div class="fnav-dropdown" data-drop="${idx}">
          <button type="button" class="fnav-link fnav-drop-btn${groupActive ? ' active' : ''}" aria-expanded="false">
            ${g.label} <span class="fnav-caret">▾</span>
          </button>
          <div class="fnav-drop-menu" role="menu">
            ${itemsHtml}
          </div>
        </div>
      `;
    }).join('');

    return `
      <div class="floating-nav-pill" id="floating-nav-pill">
        <a class="fnav-brand" href="index.html">
          <span class="fnav-logo-dot"></span>
          <span class="fnav-brand-text">AcadServ<span class="fnav-brand-accent">2027</span></span>
          <span class="fnav-fy-pill">RBRU FY2570</span>
        </a>

        <div class="fnav-menu" id="fnav-menu">
          <a class="fnav-link${isHome ? ' active' : ''}" href="index.html">หน้าแรก</a>
          ${groupsHtml}
        </div>

        <div class="fnav-actions">
          <button type="button" id="theme-toggle-btn" class="theme-toggle-pill" aria-label="สลับโหมดสว่างหรือโหมดมืด xAI" aria-pressed="${isDark ? 'true' : 'false'}">
            ${isDark ? '☀️ <span>สว่าง</span>' : '🌙 <span>xAI มืด</span>'}
          </button>
          <button type="button" id="fnav-mobile-btn" class="fnav-mobile-btn" aria-label="เปิดเมนู" aria-expanded="false">☰</button>
        </div>
      </div>
    `;
  }

  function mountShell() {
    // 1. Inject ambient orbs background layer
    if (!document.querySelector('.ambient-orbs')) {
      const orbs = document.createElement('div');
      orbs.className = 'ambient-orbs no-print';
      orbs.setAttribute('aria-hidden', 'true');
      orbs.innerHTML = '<div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div>';
      document.body.prepend(orbs);
    }

    // 2. Replace legacy <nav class="navbar"> or populate #app-navbar with Floating Pill Glass Navbar
    let host = document.getElementById('app-navbar');
    const legacyNav = document.querySelector('nav.navbar');
    if (!host && legacyNav) {
      host = document.createElement('header');
      host.id = 'app-navbar';
      host.className = 'floating-nav-wrap no-print';
      legacyNav.replaceWith(host);
    } else if (host) {
      host.classList.add('floating-nav-wrap', 'no-print');
    }

    if (host) {
      host.innerHTML = buildNavbarHtml();
      wireNavbarEvents(host);
    }

    // 3. Scroll listener for compact frosted elevation
    const onScroll = () => {
      if (!host) return;
      host.classList.toggle('scrolled', window.scrollY > 18);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // 4. Safe reveal observer (never leaves elements hidden)
    const reveals = document.querySelectorAll('.reveal');
    if (reveals.length && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver(
        (entries) => {
          entries.forEach((en) => {
            if (en.isIntersecting) {
              en.target.classList.add('revealed');
              io.unobserve(en.target);
            }
          });
        },
        { threshold: 0.05 }
      );
      reveals.forEach((el) => io.observe(el));
      setTimeout(() => reveals.forEach((el) => el.classList.add('revealed')), 800);
    } else {
      reveals.forEach((el) => el.classList.add('revealed'));
    }
  }

  function wireNavbarEvents(host) {
    const themeBtn = document.getElementById('theme-toggle-btn');
    if (themeBtn) {
      themeBtn.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme');
        applyTheme(cur === 'dark' ? 'light' : 'dark');
      });
    }

    const mobileBtn = document.getElementById('fnav-mobile-btn');
    const menuEl = document.getElementById('fnav-menu');
    if (mobileBtn && menuEl) {
      mobileBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = menuEl.classList.toggle('open');
        mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        mobileBtn.textContent = open ? '✕' : '☰';
      });
    }

    const dropdowns = host.querySelectorAll('.fnav-dropdown');
    dropdowns.forEach((drop) => {
      const btn = drop.querySelector('.fnav-drop-btn');
      if (!btn) return;
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const wasOpen = drop.classList.contains('open');
        dropdowns.forEach((d) => {
          d.classList.remove('open');
          d.querySelector('.fnav-drop-btn')?.setAttribute('aria-expanded', 'false');
        });
        if (!wasOpen) {
          drop.classList.add('open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });

    document.addEventListener('click', () => {
      dropdowns.forEach((d) => {
        d.classList.remove('open');
        d.querySelector('.fnav-drop-btn')?.setAttribute('aria-expanded', 'false');
      });
      if (menuEl && menuEl.classList.contains('open')) {
        menuEl.classList.remove('open');
        if (mobileBtn) {
          mobileBtn.setAttribute('aria-expanded', 'false');
          mobileBtn.textContent = '☰';
        }
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        dropdowns.forEach((d) => d.classList.remove('open'));
        if (menuEl) menuEl.classList.remove('open');
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountShell);
  } else {
    mountShell();
  }
})();
