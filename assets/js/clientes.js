/* Módulo de clientes: búsqueda dinámica, filtro por estado y acciones con Fetch API. */
(() => {
  'use strict';
  const { $, el, api, debounce, toast, confirm } = App;

  const tabla = $('#tabla-clientes');
  const tbody = $('tbody', tabla);
  const esAdmin = tabla.dataset.admin === '1';
  const inputQ = $('#buscar'), selEstado = $('#estado'), contador = $('#contador');
  const form = $('#filtros-clientes');
  form.addEventListener('submit', (e) => e.preventDefault());
  let controlador = null;

  const mensajeFila = (txt) => tbody.replaceChildren(el('tr', {}, el('td', { colspan: 6, class: 'muted pad' }, txt)));

  function fila(c) {
    const acciones = el('td', { class: 'actions' },
      el('a', { class: 'btn btn-sm', href: App.url(`cliente_ver.php?id=${c.id}`) }, 'Ver'));
    if (esAdmin) {
      acciones.append(' ',
        el('a', { class: 'btn btn-sm', href: App.url(`cliente_form.php?id=${c.id}`) }, 'Editar'), ' ',
        el('button', { type: 'button', class: 'btn btn-sm', dataset: { accion: 'toggle', id: c.id, nombre: c.nombre, activo: c.activo } }, c.activo ? 'Desactivar' : 'Reactivar'), ' ',
        el('button', { type: 'button', class: 'btn btn-sm btn-danger-outline', dataset: { accion: 'delete', id: c.id, nombre: c.nombre } }, 'Eliminar'));
    }
    return el('tr', {},
      el('td', { 'data-label': 'Cliente' }, el('a', { class: 'link', href: App.url(`cliente_ver.php?id=${c.id}`) }, c.nombre), el('br'), el('small', { class: 'muted' }, c.correo || 'Sin correo')),
      el('td', { 'data-label': 'Identificación' }, c.identificacion),
      el('td', { 'data-label': 'Teléfono' }, c.telefono),
      el('td', { 'data-label': 'Solicitudes' }, c.total_solicitudes),
      el('td', { 'data-label': 'Estado' }, el('span', { class: `badge ${c.activo ? 'b-done' : 'b-off'}` }, c.activo ? 'Activo' : 'Inactivo')),
      acciones);
  }

  async function cargar() {
    controlador?.abort();
    controlador = new AbortController();
    const params = new URLSearchParams({ q: inputQ.value.trim(), estado: selEstado.value });
    try {
      const r = await api(`api/clientes.php?${params}`, { signal: controlador.signal });
      contador.textContent = `${r.total} cliente(s)`;
      if (!r.data.length) return mensajeFila('No se encontraron clientes con esos criterios.');
      tbody.replaceChildren(...r.data.map(fila));
    } catch (err) {
      if (err.name === 'AbortError') return;
      mensajeFila(err.message);
    }
  }

  tbody.addEventListener('click', async (e) => {
    const b = e.target.closest('button[data-accion]');
    if (!b) return;
    const { accion, id, nombre, activo } = b.dataset;
    const msg = accion === 'delete'
      ? `¿Eliminar definitivamente a “${nombre}”? Solo es posible si no tiene solicitudes.`
      : (activo === '1' ? `¿Desactivar a “${nombre}”? No podrá iniciar sesión, pero su historial se conserva.` : null);
    if (msg && !(await confirm(msg, accion === 'delete' ? 'Eliminar' : 'Desactivar'))) return;
    b.disabled = true;
    try {
      const r = await api('api/clientes.php', { method: 'POST', body: { action: accion, id: Number(id) } });
      toast(r.mensaje, 'success');
    } catch (err) {
      toast(err.message, 'error');
    }
    cargar();
  });

  inputQ.addEventListener('input', debounce(cargar, 250));
  selEstado.addEventListener('change', cargar);
  cargar();
})();
