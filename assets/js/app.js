/* ServiTech — núcleo de JavaScript: utilidades, validación de formularios, confirmaciones y menú. */
(() => {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const baseUrl = ($('meta[name="base-url"]') || {}).content || '';
  const csrfToken = () => ($('meta[name="csrf-token"]') || {}).content || '';

  /** Crea un elemento DOM de forma segura (los textos se insertan como texto, nunca como HTML). */
  function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (v === false || v === null || v === undefined) continue;
      if (k === 'class') node.className = v;
      else if (k === 'dataset') Object.assign(node.dataset, v);
      else node.setAttribute(k, v === true ? '' : v);
    }
    for (const c of children.flat()) {
      if (c === null || c === undefined || c === false) continue;
      node.append(c.nodeType ? c : document.createTextNode(String(c)));
    }
    return node;
  }

  const url = (path) => `${baseUrl}/${String(path).replace(/^\//, '')}`;
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  /** Fetch API con manejo uniforme de errores y token CSRF en peticiones POST. */
  async function api(path, { method = 'GET', body, signal } = {}) {
    const headers = { Accept: 'application/json' };
    const opts = { method, headers, signal, credentials: 'same-origin' };
    if (method === 'POST') {
      headers['Content-Type'] = 'application/json';
      headers['X-CSRF-Token'] = csrfToken();
      opts.body = JSON.stringify(body || {});
    }
    const res = await fetch(url(path), opts);
    let data = null;
    try { data = await res.json(); } catch { /* respuesta no JSON */ }
    if (res.status === 401) { window.location.href = url('login.php'); throw new Error('Sesión expirada'); }
    if (!res.ok || !data || data.ok === false) {
      throw new Error((data && data.error) || `Error ${res.status}`);
    }
    return data;
  }

  function toast(message, type = 'info') {
    const box = $('#toasts');
    if (!box) return;
    const t = el('div', { class: `toast ${type}` }, message);
    box.append(t);
    setTimeout(() => t.remove(), 4500);
  }

  /** Diálogo de confirmación accesible (<dialog>). Devuelve una promesa<boolean>. */
  function confirmDialog(message, okText = 'Confirmar') {
    if (typeof HTMLDialogElement !== 'function') return Promise.resolve(window.confirm(message));
    return new Promise((resolve) => {
      const ok = el('button', { type: 'button', class: 'btn btn-danger' }, okText);
      const cancel = el('button', { type: 'button', class: 'btn' }, 'Cancelar');
      const dlg = el('dialog', { class: 'confirm', 'aria-labelledby': 'dlg-t' },
        el('h2', { id: 'dlg-t' }, 'Confirmar acción'),
        el('p', {}, message),
        el('div', { class: 'form-actions' }, cancel, ok));
      const close = (v) => { dlg.close(); dlg.remove(); resolve(v); };
      ok.addEventListener('click', () => close(true));
      cancel.addEventListener('click', () => close(false));
      dlg.addEventListener('cancel', (e) => { e.preventDefault(); close(false); });
      document.body.append(dlg);
      dlg.showModal();
      cancel.focus();
    });
  }

  window.App = { $, $$, el, url, api, debounce, toast, confirm: confirmDialog };

  /* ---------- Menú lateral (móvil) ---------- */
  const toggle = $('#menu-toggle'), scrim = $('#scrim');
  function setNav(open) {
    document.body.classList.toggle('nav-open', open);
    if (toggle) { toggle.setAttribute('aria-expanded', String(open)); toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú'); }
    if (scrim) scrim.hidden = !open;
  }
  if (toggle) {
    toggle.addEventListener('click', () => setNav(!document.body.classList.contains('nav-open')));
    scrim?.addEventListener('click', () => setNav(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setNav(false); });
  }

  /* ---------- Mostrar / ocultar contraseña ---------- */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-toggle-password]');
    if (!b) return;
    const input = document.getElementById(b.dataset.togglePassword);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.textContent = show ? 'Ocultar' : 'Mostrar';
  });

  /* ---------- Imprimir ---------- */
  document.addEventListener('click', (e) => { if (e.target.closest('[data-print]')) window.print(); });

  /* ---------- Confirmación antes de acciones destructivas ---------- */
  document.addEventListener('click', async (e) => {
    const trigger = e.target.closest('[data-confirm]');
    if (!trigger) return;
    e.preventDefault();
    const okay = await confirmDialog(trigger.dataset.confirm, trigger.dataset.confirmOk || 'Confirmar');
    if (!okay) return;
    const form = trigger.closest('form');
    if (form) {
      if (trigger.name) form.append(el('input', { type: 'hidden', name: trigger.name, value: trigger.value }));
      form.submit();
    } else if (trigger.href) {
      window.location.href = trigger.href;
    }
  });

  /* ---------- Validación de formularios en el cliente ---------- */
  const reglas = {
    required: (v) => (v.trim() === '' ? 'Este campo es obligatorio.' : ''),
    email: (v) => (v && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? 'Escriba un correo válido (ej. nombre@dominio.com).' : ''),
    min: (v, n) => (v && v.trim().length < Number(n) ? `Debe tener al menos ${n} caracteres.` : ''),
    phone: (v) => (v && !/^[0-9+\-\s()]{7,20}$/.test(v) ? 'Solo números, espacios, guiones y paréntesis (7 a 20 caracteres).' : ''),
    ident: (v) => (v && !/^[0-9A-Za-z-]{6,20}$/.test(v) ? 'Use de 6 a 20 caracteres (letras, números o guiones).' : ''),
    password: (v) => (v && (v.length < 8 || !/[a-z]/.test(v) || !/[A-Z]/.test(v) || !/\d/.test(v)) ? 'Mínimo 8 caracteres con mayúscula, minúscula y número.' : ''),
    num: (v) => (v !== '' && (isNaN(Number(v)) || Number(v) < 0) ? 'Escriba un número válido mayor o igual a 0.' : ''),
    match: (v, otro, form) => (v !== (form.elements[otro] || {}).value ? 'Las contraseñas no coinciden.' : ''),
  };

  function validarCampo(campo, form) {
    const lista = (campo.dataset.rules || '').split('|').filter(Boolean);
    const valor = campo.value;
    for (const r of lista) {
      const [nombre, arg] = r.split(':');
      const fn = reglas[nombre];
      const msg = fn ? fn(valor, arg, form) : '';
      if (msg) return msg;
    }
    return '';
  }

  function mostrarError(campo, msg) {
    const id = `err-${campo.name || campo.id}`;
    let p = document.getElementById(id);
    if (!msg) {
      p?.remove();
      campo.removeAttribute('aria-invalid');
      return;
    }
    if (!p) {
      p = el('p', { class: 'field-error', id, role: 'alert' });
      (campo.closest('.input-group') || campo).after(p);
    }
    p.textContent = msg;
    campo.setAttribute('aria-invalid', 'true');
    const ids = new Set((campo.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
    ids.add(id);
    campo.setAttribute('aria-describedby', Array.from(ids).join(' '));
  }

  $$('form[data-validate]').forEach((form) => {
    const campos = $$('[data-rules]', form);
    campos.forEach((c) => {
      c.addEventListener('blur', () => { if (c.value !== '' || c.hasAttribute('aria-invalid')) mostrarError(c, validarCampo(c, form)); });
      c.addEventListener('input', () => { if (c.hasAttribute('aria-invalid')) mostrarError(c, validarCampo(c, form)); });
    });
    form.addEventListener('submit', (e) => {
      let primero = null;
      campos.forEach((c) => {
        const msg = validarCampo(c, form);
        mostrarError(c, msg);
        if (msg && !primero) primero = c;
      });
      if (primero) { e.preventDefault(); primero.focus(); return; }
      // Evita envíos duplicados (se deshabilita después de que el navegador toma los valores).
      setTimeout(() => $$('button[type="submit"]', form).forEach((b) => { b.disabled = true; }), 0);
    });
  });

  /* ---------- Barras de progreso (efectividad) ---------- */
  $$('.meter span[data-w]').forEach((s) => requestAnimationFrame(() => { s.style.width = `${s.dataset.w}%`; }));
})();
