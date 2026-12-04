/*
 * Geser (swipe) layar sentuh untuk carousel.
 *   attachSwipe(elemen, { next: fn, prev: fn, tap: fn(opsional) }, { threshold: 45 })
 * Geser ke kiri = berikutnya, geser ke kanan = sebelumnya. Hanya gerakan yang dominan horizontal yang dihitung,
 * sehingga scroll halaman ke atas/bawah tetap normal.
 */
(function () {
  window.attachSwipe = function (el, cb, opt) {
    if (!el) return;
    var th = (opt && opt.threshold) || 45;
    var sx = 0, sy = 0, on = false;

    el.addEventListener('touchstart', function (e) {
      if (!e.touches || e.touches.length !== 1) { on = false; return; }
      sx = e.touches[0].clientX; sy = e.touches[0].clientY; on = true;
    }, { passive: true });

    el.addEventListener('touchcancel', function () { on = false; }, { passive: true });

    el.addEventListener('touchend', function (e) {
      if (!on) return;
      on = false;
      var t = e.changedTouches && e.changedTouches[0];
      if (!t) return;
      var dx = t.clientX - sx, dy = t.clientY - sy;
      if (Math.abs(dx) >= th && Math.abs(dx) > Math.abs(dy) * 1.4) {
        if (dx < 0) { if (cb.next) cb.next(); } else { if (cb.prev) cb.prev(); }
      } else if (Math.abs(dx) < 10 && Math.abs(dy) < 10 && cb.tap) {
        cb.tap(e);
      }
    }, { passive: true });
  };
})();
