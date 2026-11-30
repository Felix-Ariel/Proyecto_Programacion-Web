/* Módulo de solicitudes: filtros dinámicos, cambio de estado y asignación sin recargar la página. */
(() => {
  'use strict';
  const { $, el, api, debounce, toast, confirm } = App;

  const tabla = $('#tabla-solicitudes');
  const tbody = $('tbody', tabla);
  const contador = $('#contador');
  const campos = {
    q: $('#f-q'), estado: $('#f-estado'), prioridad: $('#f-prioridad'), servicio_id: $('#f-servicio'),
    empleado_id: $('#f-empleado'), desde: $('#f-desde'), hasta: $('#f-hasta'),
  };
  $('#filtros-solicitudes').addEventListener('submit', (e) => e.preventDefault());
  let controlador = null;

  const BADGE = { 'Pendiente': 'b-pend', 'En proceso': 'b-proc', 'En espera': 'b-wait', 'Finalizada': 'b-done' };
  const PRIO = { Baja: 'p-low', Media: 'p-mid', Alta: 'p-high', Urgente: 'p-urg' };
  const fmtFecha = (s) => { const [y, m, d] = s.slice(0, 10).split('-'); return `${d}/${m}/${y}`; };
  const mensajeFila = (txt) => tbody.replaceChildren(el('tr', {}, el('td', { colspan: 8, class: 'muted pad' }, txt)));

  // Valores iniciales desde la URL (p. ej. solicitudes.php?estado=Pendiente o ?empleado=sin)
  const qs = new URLSearchParams(window.location.search);
  for (const [clave, campo] of Object.entries({ q: 'q', estado: 'estado', prioridad: 'prioridad', empleado: 'empleado_id', servicio: 'servicio_id' })) {
    if (qs.get(clave) && campos[campo]) campos[campo].value = qs.get(clave);
  }

  function fila(s, r) {
    const estado = s.puedeEstado
      ? el('select', { class: 'sel-estado', 'aria-label': `Estado de la solicitud ${s.id}`, dataset: { id: s.id, previo: s.estado } },
          r.estados.map((x) => el('option', { selected: x === s.estado }, x)))
      : el('span', { class: `badge ${BADGE[s.estado]}` }, s.estado);
    const resp = r.puedeAsignar
      ? el('select', { class: 'sel-asignar', 'aria-label': `Responsable de la solicitud ${s.id}`, dataset: { id: s.id } },
          el('option', { value: '' }, 'Sin asignar'),
          r.empleados.map((x) => el('option', { value: x.id, selected: x.id === s.empleado_id }, x.nombre)))
      : (s.empleado || 'Sin asignar');
    const acciones = el('td', { class: 'actions' }, el('a', { class: 'btn btn-sm', href: App.url(`solicitud_ver.php?id=${s.id}`) }, 'Ver'));
    if (r.puedeEditar) acciones.append(' ', el('a', { class: 'btn btn-sm', href: App.url(`solicitud_form.php?id=${s.id}`) }, 'Editar'));
    if (r.puedeEliminar) acciones.append(' ', el('button', { type: 'button', class: 'btn btn-sm btn-danger-outline', dataset: { eliminar: s.id } }, 'Eliminar'));
    return el('tr', {},
      el('td', { 'data-label': 'N.º' }, `#${s.id}`),
      el('td', { 'data-label': 'Cliente' }, s.cliente),
      el('td', { 'data-label': 'Servicio' }, s.servicio),
      el('td', { 'data-label': 'Prioridad' }, el('span', { class: `prio ${PRIO[s.prioridad]}` }, s.prioridad)),
      el('td', { 'data-label': 'Estado' }, estado),
      el('td', { 'data-label': 'Responsable' }, resp),
      el('td', { 'data-label': 'Fecha' }, fmtFecha(s.fecha)),
      acciones);
  }

  async function cargar() {
    controlador?.abort();
    controlador = new AbortController();
    const params = new URLSearchParams();
    for (const [k, c] of Object.entries(campos)) if (c && c.value) params.set(k, c.value.trim());
    try {
      const r = await api(`api/solicitudes.php?${params}`, { signal: controlador.signal });
      contador.textContent = `${r.total} solicitud(es)`;
      if (!r.data.length) return mensajeFila('No hay solicitudes que coincidan con los filtros.');
      tbody.replaceChildren(...r.data.map((s) => fila(s, r)));
    } catch (err) {
      if (err.name === 'AbortError') return;
      mensajeFila(err.message);
    }
  }

  tbody.addEventListener('change', async (e) => {
    const sel = e.target;
    try {
      if (sel.matches('.sel-estado')) {
        const r = await api('api/solicitudes.php', { method: 'POST', body: { action: 'estado', id: Number(sel.dataset.id), estado: sel.value } });
        toast(r.mensaje, 'success');
      } else if (sel.matches('.sel-asignar')) {
        const r = await api('api/solicitudes.php', { method: 'POST', body: { action: 'asignar', id: Number(sel.dataset.id), empleado_id: sel.value } });
        toast(r.mensaje, 'success');
      } else return;
    } catch (err) {
      toast(err.message, 'error');
    }
    cargar();
  });

  tbody.addEventListener('click', async (e) => {
    const b = e.target.closest('button[data-eliminar]');
    if (!b) return;
    if (!(await confirm(`¿Eliminar la solicitud #${b.dataset.eliminar} y todo su historial? No se puede deshacer.`, 'Eliminar'))) return;
    try {
      const r = await api('api/solicitudes.php', { method: 'POST', body: { action: 'delete', id: Number(b.dataset.eliminar) } });
      toast(r.mensaje, 'success');
    } catch (err) {
      toast(err.message, 'error');
    }
    cargar();
  });

  const recargar = debounce(cargar, 250);
  campos.q.addEventListener('input', recargar);
  Object.values(campos).forEach((c) => c && c !== campos.q && c.addEventListener('change', cargar));
  $('#f-limpiar').addEventListener('click', () => { Object.values(campos).forEach((c) => { if (c) c.value = ''; }); cargar(); });
  cargar();
})();
