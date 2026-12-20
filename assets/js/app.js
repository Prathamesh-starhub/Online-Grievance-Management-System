/* ICAN portal - progressive enhancement only (no inline scripts, CSP friendly). */
(function () {
  'use strict';

  // Mobile navigation toggle
  var toggle = document.querySelector('.nav-toggle');
  var links = document.querySelector('.nav-links');
  if (toggle && links) {
    toggle.addEventListener('click', function () {
      var open = links.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Confirmation before sensitive actions: <form data-confirm="Are you sure?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });

  // Progress bars (width set through CSSOM so the strict CSP needs no inline style attributes)
  document.querySelectorAll('.bar span[data-width]').forEach(function (el) {
    var w = parseInt(el.getAttribute('data-width'), 10);
    if (!isNaN(w)) { el.style.width = Math.max(0, Math.min(100, w)) + '%'; }
  });

  // Friendly client-side hint for attachments (the server still validates everything)
  document.querySelectorAll('input[type=file]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      if (!f) { return; }
      var ok = /\.(pdf|docx?|jpe?g|png)$/i.test(f.name);
      if (!ok) { window.alert('Only PDF, DOC, DOCX, JPG, JPEG and PNG files are allowed.'); inp.value = ''; }
      else if (f.size > 10 * 1048576) { window.alert('That file is too large.'); inp.value = ''; }
    });
  });

  // Charts (Chart.js is bundled locally in assets/js/chart.umd.js)
  var dataEl = document.getElementById('chart-data');
  if (dataEl && window.Chart) {
    var cfgs = {};
    try { cfgs = JSON.parse(dataEl.textContent); } catch (e) { cfgs = {}; }
    var palette = ['#154d85', '#e0a100', '#2e7d32', '#7b4bb3', '#cc0000', '#1f9bb5', '#8d6e63'];
    document.querySelectorAll('canvas[data-chart]').forEach(function (cv) {
      var c = cfgs[cv.getAttribute('data-chart')];
      if (!c) { return; }
      var circular = c.type === 'doughnut' || c.type === 'pie';
      var colors = circular || c.type === 'bar' ? c.labels.map(function (_, i) { return palette[i % palette.length]; }) : '#154d85';
      new window.Chart(cv, {
        type: c.type,
        data: { labels: c.labels, datasets: [{ label: c.label, data: c.values, backgroundColor: colors, borderColor: c.type === 'line' ? '#154d85' : '#fff', tension: 0.25, fill: false }] },
        options: {
          responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: circular, position: 'bottom' } },
          scales: circular ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
      });
    });
  }
})();
