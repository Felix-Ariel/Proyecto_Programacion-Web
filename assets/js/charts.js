/* Gráficos estadísticos en SVG puro (sin librerías externas). Datos obtenidos con Fetch API. */
(() => {
  'use strict';
  const NS = 'http://www.w3.org/2000/svg';
  const PALETA = ['#155eef', '#17a35a', '#e69a1a', '#8b5cf6', '#d92d20', '#0e9db0', '#566075', '#c2410c'];
  const COLORES = {
    estado: { 'Pendiente': '#e69a1a', 'En proceso': '#155eef', 'En espera': '#8b5cf6', 'Finalizada': '#17a35a' },
    prio: { Baja: '#8b95a9', Media: '#155eef', Alta: '#e69a1a', Urgente: '#d92d20' },
  };

  const svg = (tag, attrs = {}, ...kids) => {
    const n = document.createElementNS(NS, tag);
    for (const [k, v] of Object.entries(attrs)) n.setAttribute(k, v);
    kids.flat().forEach((c) => c && n.append(c.nodeType ? c : document.createTextNode(String(c))));
    return n;
  };
  const corto = (t, n) => (t.length > n ? `${t.slice(0, n - 1)}…` : t);
  const colorDe = (d, i, pal) => (pal && COLORES[pal] && COLORES[pal][d.label]) || (COLORES.estado[d.label]) || PALETA[i % PALETA.length];

  function leyenda(datos, pal, total) {
    return App.el('ul', { class: 'legend' }, datos.map((d, i) => App.el('li', {},
      App.el('i', { style: `background:${colorDe(d, i, pal)}` }), `${d.label}: `, App.el('strong', {}, d.value),
      total ? ` (${Math.round((d.value * 100) / total)}%)` : '')));
  }

  function donut(fig, datos, pal) {
    const total = datos.reduce((a, d) => a + d.value, 0);
    if (!total) return vacio(fig);
    const R = 78, C = 2 * Math.PI * R;
    let acum = 0;
    const arcos = datos.filter((d) => d.value > 0).map((d) => {
      const largo = (d.value / total) * C;
      const c = svg('circle', {
        cx: 110, cy: 110, r: R, fill: 'none', stroke: colorDe(d, datos.indexOf(d), pal), 'stroke-width': 30,
        'stroke-dasharray': `${largo} ${C - largo}`, 'stroke-dashoffset': -acum, transform: 'rotate(-90 110 110)',
      }, svg('title', {}, `${d.label}: ${d.value}`));
      acum += largo;
      return c;
    });
    const s = svg('svg', { viewBox: '0 0 220 220', role: 'img', 'aria-label': fig.getAttribute('aria-label') },
      svg('circle', { cx: 110, cy: 110, r: R, fill: 'none', stroke: '#eef1f6', 'stroke-width': 30 }), arcos,
      svg('text', { x: 110, y: 112, 'text-anchor': 'middle', 'font-size': 34, 'font-weight': 800 }, total),
      svg('text', { x: 110, y: 134, 'text-anchor': 'middle', 'font-size': 12 }, 'solicitudes'));
    s.style.maxWidth = '240px';
    fig.replaceChildren(App.el('div', { class: 'chart-wrap' }, s, leyenda(datos, pal, total)));
  }

  function columnas(fig, datos, pal) {
    const max = Math.max(...datos.map((d) => d.value), 0);
    if (!max) return vacio(fig);
    const paso = max <= 5 ? 1 : Math.ceil(max / 4 / 5) * 5;
    const tope = Math.ceil(max / paso) * paso;
    const W = 380, H = 230, ml = 30, mb = 30, mt = 18, ih = H - mb - mt, iw = W - ml - 8;
    const bw = Math.min(46, (iw / datos.length) * 0.62);
    const s = svg('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': fig.getAttribute('aria-label') });
    for (let v = 0; v <= tope; v += paso) {
      const y = mt + ih - (v / tope) * ih;
      s.append(svg('line', { x1: ml, x2: W - 8, y1: y, y2: y, stroke: '#e2e6ee' }), svg('text', { x: ml - 6, y: y + 4, 'text-anchor': 'end', 'font-size': 10 }, v));
    }
    datos.forEach((d, i) => {
      const x = ml + (iw / datos.length) * i + (iw / datos.length - bw) / 2;
      const h = (d.value / tope) * ih;
      const color = pal ? colorDe(d, i, pal) : '#155eef';
      s.append(
        svg('rect', { x, y: mt + ih - h, width: bw, height: Math.max(h, 0), rx: 5, fill: color }, svg('title', {}, `${d.label}: ${d.value}`)),
        svg('text', { x: x + bw / 2, y: mt + ih - h - 5, 'text-anchor': 'middle', 'font-size': 11, 'font-weight': 700 }, d.value),
        svg('text', { x: x + bw / 2, y: H - 10, 'text-anchor': 'middle', 'font-size': 10.5 }, corto(d.label, 9)));
    });
    fig.replaceChildren(s);
  }

  function barras(fig, datos) {
    const max = Math.max(...datos.map((d) => d.value), 0);
    if (!max) return vacio(fig);
    const W = 320, fila = 40, H = datos.length * fila + 6, bx = 4, bw = W - 40;
    const s = svg('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': fig.getAttribute('aria-label') });
    datos.forEach((d, i) => {
      const y = i * fila + 4, w = Math.max((d.value / max) * bw, 3);
      s.append(
        svg('text', { x: bx, y: y + 12, 'font-size': 11.5 }, corto(d.label, 34)),
        svg('rect', { x: bx, y: y + 18, width: bw, height: 12, rx: 6, fill: '#eef1f6' }),
        svg('rect', { x: bx, y: y + 18, width: w, height: 12, rx: 6, fill: PALETA[i % PALETA.length] }, svg('title', {}, `${d.label}: ${d.value}`)),
        svg('text', { x: W - 4, y: y + 29, 'text-anchor': 'end', 'font-size': 12, 'font-weight': 800 }, d.value));
    });
    fig.replaceChildren(s);
  }

  function vacio(fig) { fig.replaceChildren(App.el('p', { class: 'chart-empty' }, 'Aún no hay datos para graficar.')); }

  const tipos = { donut, column: columnas, hbar: barras };
  const cache = {};
  document.querySelectorAll('[data-chart]').forEach(async (fig) => {
    const ep = fig.dataset.endpoint;
    try {
      cache[ep] ||= App.api(ep);
      const datos = (await cache[ep])[fig.dataset.key];
      (tipos[fig.dataset.chart] || columnas)(fig, datos, fig.dataset.palette);
    } catch (err) {
      fig.replaceChildren(App.el('p', { class: 'chart-empty' }, `No se pudo cargar el gráfico: ${err.message}`));
    }
  });
})();
