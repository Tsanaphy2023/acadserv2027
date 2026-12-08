/**
 * AcadServ2027 Shared API Client, PIN Auth, Offline Queue, <=350KB Photo Compressor & QR SVG Helper
 */
(function (global) {
  'use strict';

  const API_BASE = 'api/index.php?route=';
  const TOKEN_KEY = 'acadserv2027_token';
  const USER_KEY = 'acadserv2027_user';
  const QUEUE_KEY = 'acadserv2027_offline_queue';

  // Register PWA Service Worker
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('./sw.js').catch(() => {});
    });
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatTHB(val) {
    const num = Number(val || 0);
    return num.toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
  }

  function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3800);
  }

  function apiUrl(route, queryParams) {
    let url = API_BASE + encodeURIComponent(route);
    if (queryParams && typeof queryParams === 'object') {
      const qs = new URLSearchParams();
      Object.entries(queryParams).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') qs.set(k, String(v));
      });
      const str = qs.toString();
      if (str) url += '&' + str;
    }
    return url;
  }

  const Auth = {
    getToken() {
      return localStorage.getItem(TOKEN_KEY) || '';
    },
    getUser() {
      try {
        const raw = localStorage.getItem(USER_KEY);
        return raw ? JSON.parse(raw) : null;
      } catch {
        return null;
      }
    },
    setSession(token, user) {
      if (token) localStorage.setItem(TOKEN_KEY, token);
      if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
    },
    clearSession() {
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem(USER_KEY);
    },
    async pinLogin(identifier, pin) {
      const res = await apiRequest('/v1/auth/pin-login', {
        method: 'POST',
        body: { identifier: identifier.trim(), pin: pin.trim() }
      });
      Auth.setSession(res.data.token, res.data.user);
      return res.data;
    },
    async fetchMe() {
      const res = await apiRequest('/v1/auth/me', { auth: true });
      const user = res.data?.user || res.data;
      if (user) {
        localStorage.setItem(USER_KEY, JSON.stringify(user));
      }
      return user;
    }
  };

  async function apiRequest(route, options = {}) {
    const { method = 'GET', body = null, auth = false, query = null } = options;
    const headers = { Accept: 'application/json' };
    if (body !== null) {
      headers['Content-Type'] = 'application/json';
    }
    const token = Auth.getToken();
    if ((auth || token) && token) {
      headers['Authorization'] = `Bearer ${token}`;
    }

    const res = await fetch(apiUrl(route, query), {
      method,
      headers,
      body: body !== null ? JSON.stringify(body) : undefined
    });

    const text = await res.text();
    let json;
    try {
      json = JSON.parse(text);
    } catch {
      throw new Error(`เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ${res.status})`);
    }
    if (!res.ok || json.ok === false) {
      throw new Error(json.error || `เกิดข้อผิดพลาด (HTTP ${res.status})`);
    }
    return json;
  }

  // Offline Queue (localStorage-backed for zero-dependency reliability)
  const OfflineQueue = {
    list() {
      try {
        return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
      } catch {
        return [];
      }
    },
    enqueue(route, payload, label = '') {
      const items = this.list();
      const item = {
        id: 'q_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7),
        route,
        payload,
        label,
        created_at: new Date().toISOString()
      };
      items.push(item);
      localStorage.setItem(QUEUE_KEY, JSON.stringify(items));
      return item;
    },
    async flush() {
      const items = this.list();
      if (!items.length || !navigator.onLine) return { synced: 0, remaining: items.length };
      const remaining = [];
      let synced = 0;
      for (const item of items) {
        try {
          await apiRequest(item.route, { method: 'POST', body: item.payload, auth: true });
          synced++;
        } catch {
          remaining.push(item);
        }
      }
      localStorage.setItem(QUEUE_KEY, JSON.stringify(remaining));
      return { synced, remaining: remaining.length };
    }
  };

  /**
   * Compress image file client-side to JPEG <= maxKb (default 350 KB)
   */
  function compressImageToDataUrl(file, maxKb = 350) {
    return new Promise((resolve, reject) => {
      if (!file) return resolve(null);
      const reader = new FileReader();
      reader.onerror = () => reject(new Error('ไม่สามารถอ่านไฟล์ภาพได้'));
      reader.onload = () => {
        const img = new Image();
        img.onerror = () => reject(new Error('ไฟล์ไม่ใช่รูปภาพที่รองรับ'));
        img.onload = () => {
          const canvas = document.createElement('canvas');
          let width = img.width;
          let height = img.height;
          const maxDim = 1280;
          if (width > maxDim || height > maxDim) {
            const ratio = Math.min(maxDim / width, maxDim / height);
            width = Math.round(width * ratio);
            height = Math.round(height * ratio);
          }
          canvas.width = width;
          canvas.height = height;
          const ctx = canvas.getContext('2d');
          ctx.drawImage(img, 0, 0, width, height);

          let quality = 0.82;
          let dataUrl = canvas.toDataURL('image/jpeg', quality);
          const maxBytes = maxKb * 1024;
          while (Math.ceil((dataUrl.length * 3) / 4) > maxBytes && quality > 0.25) {
            quality -= 0.1;
            dataUrl = canvas.toDataURL('image/jpeg', quality);
          }
          const sizeKb = Math.round((dataUrl.length * 3) / 4 / 1024);
          resolve({ dataUrl, sizeKb });
        };
        img.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  /**
   * Deterministic Offline SVG QR Matrix Visual for e-Tickets
   */
  function renderQrSvg(token, size = 168) {
    const grid = 21;
    const cell = Math.floor(size / grid);
    const actual = cell * grid;
    let hash = 2166136261;
    const str = String(token || 'ACADSERV2027');
    for (let i = 0; i < str.length; i++) {
      hash ^= str.charCodeAt(i);
      hash = Math.imul(hash, 16777619);
    }

    function isFinder(r, c) {
      const inTL = r < 7 && c < 7;
      const inTR = r < 7 && c >= grid - 7;
      const inBL = r >= grid - 7 && c < 7;
      if (!inTL && !inTR && !inBL) return null;
      const lr = r < 7 ? r : r - (grid - 7);
      const lc = c < 7 ? c : c - (grid - 7);
      if (lr === 0 || lr === 6 || lc === 0 || lc === 6) return true;
      if (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4) return true;
      return false;
    }

    let rects = '';
    for (let r = 0; r < grid; r++) {
      for (let c = 0; c < grid; c++) {
        const finder = isFinder(r, c);
        let filled = finder;
        if (finder === null) {
          const v = Math.imul(hash ^ (r * 31 + c * 17 + str.charCodeAt((r + c) % str.length)), 2654435761);
          filled = (v >>> 28) % 2 === 0;
        }
        if (filled) {
          rects += `<rect x="${c * cell}" y="${r * cell}" width="${cell}" height="${cell}" fill="#142218"/>`;
        }
      }
    }
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${actual}" height="${actual}" viewBox="0 0 ${actual} ${actual}" role="img" aria-label="QR ${escapeHtml(str)}"><rect width="100%" height="100%" fill="#ffffff"/>${rects}</svg>`;
  }

  function updateOnlineBadge(elId) {
    const el = document.getElementById(elId);
    if (!el) return;
    const pending = OfflineQueue.list().length;
    if (navigator.onLine) {
      el.className = 'pill pill-online';
      el.textContent = pending > 0 ? `ออนไลน์ (รอซิงค์ ${pending} รายการ)` : 'ออนไลน์พร้อมใช้งาน';
    } else {
      el.className = 'pill pill-offline';
      el.textContent = `โหมดออฟไลน์ (ค้างซิงค์ ${pending} รายการ)`;
    }
  }

  global.AcadAPI = {
    API_BASE,
    apiUrl,
    apiRequest,
    Auth,
    OfflineQueue,
    compressImageToDataUrl,
    renderQrSvg,
    escapeHtml,
    formatTHB,
    showToast,
    updateOnlineBadge
  };
})(window);
