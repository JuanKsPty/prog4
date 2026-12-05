// Gráfica de ventas del Panel (Chart.js desde CDN). Una sola serie en caramelo:
// sin leyenda, eje Y en B/., cuadrícula suave y tooltip con ventas y pedidos.
(function () {
  'use strict';

  function dibujar() {
    const lienzo = document.getElementById('grafica-ventas');
    const fuente = document.getElementById('datos-grafica');
    if (!lienzo || !fuente || typeof Chart === 'undefined') return;
    const datos = JSON.parse(fuente.textContent);
    const css = getComputedStyle(document.documentElement);
    const color = (nombre) => css.getPropertyValue(nombre).trim();
    const dinero = (n) => 'B/. ' + Number(n).toFixed(2);

    Chart.defaults.font.family = 'Nunito, system-ui, sans-serif';
    Chart.defaults.color = color('--texto-suave');

    new Chart(lienzo, {
      type: 'bar',
      data: {
        labels: datos.etiquetas,
        datasets: [{
          label: datos.textos.ventas,
          data: datos.ventas,
          backgroundColor: color('--caramelo'),
          hoverBackgroundColor: color('--caramelo-oscuro'),
          borderRadius: { topLeft: 4, topRight: 4 },
          borderSkipped: 'bottom',
          maxBarThickness: 36,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: color('--espresso'),
            padding: 10,
            displayColors: false,
            callbacks: {
              label: (ctx) => datos.textos.ventas + ': ' + dinero(ctx.parsed.y),
              afterLabel: (ctx) => datos.textos.pedidos + ': ' + datos.pedidos[ctx.dataIndex],
            },
          },
        },
        scales: {
          x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
          y: {
            beginAtZero: true,
            border: { display: false },
            grid: { color: color('--borde') },
            ticks: { callback: (v) => 'B/. ' + v, maxTicksLimit: 6 },
          },
        },
      },
    });
  }

  if (document.readyState === 'complete') dibujar();
  else window.addEventListener('load', dibujar);
})();
