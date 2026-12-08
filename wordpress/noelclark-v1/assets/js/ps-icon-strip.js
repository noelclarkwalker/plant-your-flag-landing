/**
 * P.S. Supplemental Links — paint neat inverse quadratic arcs in pixel space
 * so stroke weight stays uniform (Organic B, owner-approved).
 */
(function () {
  'use strict';

  function paint(svg, kind) {
    var w = Math.max(1, Math.round(svg.clientWidth * 2) / 2);
    var h = Math.max(1, svg.clientHeight);
    var pad = 3;
    var stroke = 2.2;
    var mid = w / 2;
    var yFlat = kind === 'top' ? h * 0.22 : h * 0.78;
    var yBend = kind === 'top' ? h * 0.88 : h * 0.12;
    var path = svg.querySelector('path');
    if (!path) {
      return;
    }

    svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    svg.setAttribute('width', String(w));
    svg.setAttribute('height', String(h));
    path.setAttribute('d', 'M ' + pad + ' ' + yFlat + ' Q ' + mid + ' ' + yBend + ' ' + (w - pad) + ' ' + yFlat);
    path.setAttribute('stroke-width', String(stroke));
  }

  function paintAll() {
    document.querySelectorAll('.ps-icon-strip__rule--top svg').forEach(function (svg) {
      paint(svg, 'top');
    });
    document.querySelectorAll('.ps-icon-strip__rule--bot svg').forEach(function (svg) {
      paint(svg, 'bot');
    });
  }

  function boot() {
    paintAll();
    window.addEventListener('resize', paintAll);
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(paintAll);
    }
    requestAnimationFrame(function () {
      requestAnimationFrame(paintAll);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
