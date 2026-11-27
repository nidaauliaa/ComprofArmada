/* Admin Berita: atur posisi thumbnail (geser + zoom), hasil selalu 880 x 400 px (rasio 11:5).
   - Berlaku untuk kotak thumbnail di form Tambah/Ubah berita DAN kotak foto di daftar berita.
   - Foto asli boleh sampai 15 MB. Hasil crop (sekitar 100-300 KB) yang diunggah ke server.
   - Gambar isi berita dibatasi 8 MB (dicek di sini sebelum diunggah) dan diberi keterangan batas ukuran.
   Cara pasang: tambahkan SATU baris setelah <script ... admin-news.js> di resources/views/admin/news/index.blade.php:
   <script src="{{ asset('js/news-thumb-crop.js') }}?v={{ @filemtime(public_path('js/news-thumb-crop.js')) }}"></script> */
(function () {
  'use strict';

  var OUT_W = 880, OUT_H = 400;          // ukuran thumbnail di website (rasio 11:5)
  var THUMB_MAX_MB = 15, BLOCK_MAX_MB = 8, MAX_ZOOM = 4;
  var TYPES = /^image\/(jpeg|png|webp)$/;
  var lastOriginal = null;               // foto asli terakhir yang dipilih di form berita
  var st = {};                           // state pengatur posisi

  /* ---------------- gaya ---------------- */
  var css = [
    '.ntc{width:min(720px,94vw);max-width:94vw;padding:0;border:0;border-radius:16px;background:#fff;color:#0f172a;box-shadow:0 30px 80px rgba(8,15,32,.45)}',
    '.ntc::backdrop{background:rgba(8,15,32,.72);backdrop-filter:blur(4px)}',
    '.ntc-box{padding:18px 20px 20px}',
    '.ntc-h{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:6px;font-size:17px}',
    '.ntc-p{margin:0 0 12px;font-size:13px;color:#64748b;line-height:1.5}',
    '.ntc-view{position:relative;width:100%;aspect-ratio:11/5;overflow:hidden;border-radius:10px;background:#0f172a;cursor:grab;touch-action:none;user-select:none;outline-offset:3px}',
    '.ntc-view.drag{cursor:grabbing}',
    '.ntc-view img{position:absolute;left:0;top:0;max-width:none;max-height:none;pointer-events:none;-webkit-user-drag:none}',
    '.ntc-view::after{content:"";position:absolute;inset:0;pointer-events:none;box-shadow:inset 0 0 0 2px rgba(255,255,255,.85);background:linear-gradient(to right,transparent 33.2%,rgba(255,255,255,.35) 33.3%,transparent 33.5%,transparent 66.5%,rgba(255,255,255,.35) 66.6%,transparent 66.8%),linear-gradient(to bottom,transparent 33.2%,rgba(255,255,255,.35) 33.3%,transparent 33.5%,transparent 66.5%,rgba(255,255,255,.35) 66.6%,transparent 66.8%)}',
    '.ntc-ctl{display:flex;align-items:center;gap:10px;margin:14px 0 6px}',
    '.ntc-ctl input[type=range]{flex:1;min-width:0;accent-color:#ff5733}',
    '.ntc-info{margin:0 0 14px;font-size:12px;color:#64748b;min-height:18px}',
    '.ntc-info.warn{color:#b45309;font-weight:600}',
    '.ntc-f{display:flex;justify-content:flex-end;gap:10px}',
    '.ntc-adjust{margin-top:8px}',
    '.ntc-bhint{display:block;margin:6px 0 8px;font-size:12px;color:#64748b}'
  ].join('');
  var styleEl = document.createElement('style');
  styleEl.textContent = css;
  document.head.appendChild(styleEl);

  /* ---------------- util ---------------- */
  function $(id) { return document.getElementById(id); }
  function toast(msg) {
    var t = $('tst');
    if (!t) { alert(msg); return; }
    t.textContent = msg; t.hidden = false;
    clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 3600);
  }
  function mb(bytes) { return (bytes / 1048576).toFixed(1).replace('.0', ''); }

  /* ---------------- dialog pengatur posisi ---------------- */
  var dlg = document.createElement('dialog');
  dlg.className = 'ntc'; dlg.id = 'ntcDlg'; dlg.setAttribute('aria-labelledby', 'ntcTitle');
  dlg.innerHTML =
    '<div class="ntc-box">' +
      '<div class="ntc-h"><b id="ntcTitle">Atur posisi thumbnail</b><button type="button" class="b o s" data-x aria-label="Tutup">✕</button></div>' +
      '<p class="ntc-p">Seret foto untuk menggeser, geser slider (atau scroll / cubit) untuk zoom. Bagian di dalam bingkai inilah yang tampil di website: <b>880 × 400 px</b> (rasio 11:5).</p>' +
      '<div class="ntc-view" id="ntcView" tabindex="0" aria-label="Area atur posisi. Gunakan tombol panah untuk menggeser, plus dan minus untuk zoom."><img id="ntcImg" alt="" draggable="false"></div>' +
      '<div class="ntc-ctl">' +
        '<button type="button" class="b o s" id="ntcOut" aria-label="Perkecil">−</button>' +
        '<input type="range" id="ntcZoom" min="100" max="' + (MAX_ZOOM * 100) + '" value="100" step="1" aria-label="Zoom">' +
        '<button type="button" class="b o s" id="ntcIn" aria-label="Perbesar">+</button>' +
        '<button type="button" class="b o s" id="ntcReset">Pusatkan</button>' +
      '</div>' +
      '<p class="ntc-info" id="ntcInfo"></p>' +
      '<div class="ntc-f"><button type="button" class="b o" data-x>Batal</button><button type="button" class="b" id="ntcOk">Pakai posisi ini</button></div>' +
    '</div>';
  document.body.appendChild(dlg);

  var view = $('ntcView'), img = $('ntcImg'), zoomEl = $('ntcZoom'), info = $('ntcInfo'), okBtn = $('ntcOk');

  function clamp() {
    var w = st.iw * st.s, h = st.ih * st.s;
    st.ox = Math.min(0, Math.max(st.vw - w, st.ox));
    st.oy = Math.min(0, Math.max(st.vh - h, st.oy));
  }
  function apply() {
    clamp();
    img.style.width = (st.iw * st.s) + 'px';
    img.style.height = (st.ih * st.s) + 'px';
    img.style.transform = 'translate(' + st.ox + 'px,' + st.oy + 'px)';
    updateInfo();
  }
  function updateInfo() {
    var srcW = Math.round(st.vw / st.s);        // lebar area terpilih dalam piksel foto asli
    var low = srcW < OUT_W;
    info.className = 'ntc-info' + (low ? ' warn' : '');
    info.textContent = 'Foto ' + st.iw + ' × ' + st.ih + ' px · zoom ' + Math.round(st.z * 100) + '%' +
      (low ? ' · Resolusi area ini di bawah 880 px, hasil bisa kurang tajam. Kurangi zoom atau pakai foto lebih besar.' : '');
  }
  function setZoom(z) {
    z = Math.min(MAX_ZOOM, Math.max(1, z));
    var cx = (st.vw / 2 - st.ox) / st.s, cy = (st.vh / 2 - st.oy) / st.s;   // titik tengah bingkai tetap di tempat
    st.z = z; st.s = st.cover * z;
    st.ox = st.vw / 2 - cx * st.s; st.oy = st.vh / 2 - cy * st.s;
    zoomEl.value = Math.round(z * 100);
    apply();
  }
  function init() {
    var r = view.getBoundingClientRect();
    st.vw = r.width; st.vh = r.height;
    st.iw = img.naturalWidth; st.ih = img.naturalHeight;
    st.cover = Math.max(st.vw / st.iw, st.vh / st.ih);
    st.z = 1; st.s = st.cover;
    st.ox = (st.vw - st.iw * st.s) / 2; st.oy = (st.vh - st.ih * st.s) / 2;
    zoomEl.value = 100;
    okBtn.disabled = false;
    apply();
    view.focus({ preventScroll: true });
  }

  function openCropper(src, opts) {
    st = { onDone: opts.onDone, onCancel: opts.onCancel, url: src, revoke: !!opts.revoke, finished: false, z: 1, s: 1, ox: 0, oy: 0, vw: 1, vh: 1, iw: 1, ih: 1, cover: 1 };
    okBtn.disabled = true;
    img.onload = function () { init(); };
    img.onerror = function () { toast('Foto tidak bisa dibuka. Coba file lain.'); st.finished = false; dlg.close(); };
    img.removeAttribute('style');
    img.src = src;
    dlg.showModal();
  }

  function render(cb) {
    var c = document.createElement('canvas');
    c.width = OUT_W; c.height = OUT_H;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, OUT_W, OUT_H);
    ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
    var sw = st.vw / st.s, sh = st.vh / st.s;
    var sx = Math.max(0, Math.min(st.iw - sw, -st.ox / st.s));
    var sy = Math.max(0, Math.min(st.ih - sh, -st.oy / st.s));
    ctx.drawImage(img, sx, sy, sw, sh, 0, 0, OUT_W, OUT_H);
    c.toBlob(cb, 'image/jpeg', 0.92);
  }

  // seret (satu jari/mouse) dan cubit (dua jari)
  var ptrs = {};
  view.addEventListener('pointerdown', function (e) {
    try { view.setPointerCapture(e.pointerId); } catch (_) {}
    ptrs[e.pointerId] = { x: e.clientX, y: e.clientY };
    st.pd = null; view.classList.add('drag');
  });
  view.addEventListener('pointermove', function (e) {
    var p = ptrs[e.pointerId]; if (!p) return;
    var ids = Object.keys(ptrs);
    if (ids.length === 2) {
      p.x = e.clientX; p.y = e.clientY;
      var a = ptrs[ids[0]], b = ptrs[ids[1]], d = Math.hypot(a.x - b.x, a.y - b.y);
      if (st.pd) setZoom(st.z * d / st.pd);
      st.pd = d; return;
    }
    st.ox += e.clientX - p.x; st.oy += e.clientY - p.y;
    p.x = e.clientX; p.y = e.clientY;
    apply();
  });
  function endPtr(e) { delete ptrs[e.pointerId]; st.pd = null; if (!Object.keys(ptrs).length) view.classList.remove('drag'); }
  view.addEventListener('pointerup', endPtr);
  view.addEventListener('pointercancel', endPtr);
  view.addEventListener('wheel', function (e) { e.preventDefault(); setZoom(st.z * (e.deltaY < 0 ? 1.08 : 1 / 1.08)); }, { passive: false });
  view.addEventListener('keydown', function (e) {
    var step = e.shiftKey ? 40 : 12, used = true;
    if (e.key === 'ArrowLeft') st.ox += step;
    else if (e.key === 'ArrowRight') st.ox -= step;
    else if (e.key === 'ArrowUp') st.oy += step;
    else if (e.key === 'ArrowDown') st.oy -= step;
    else if (e.key === '+' || e.key === '=') { setZoom(st.z * 1.1); return e.preventDefault(); }
    else if (e.key === '-' || e.key === '_') { setZoom(st.z / 1.1); return e.preventDefault(); }
    else used = false;
    if (used) { e.preventDefault(); apply(); }
  });
  zoomEl.addEventListener('input', function () { setZoom(Number(zoomEl.value) / 100); });
  $('ntcIn').addEventListener('click', function () { setZoom(st.z * 1.15); });
  $('ntcOut').addEventListener('click', function () { setZoom(st.z / 1.15); });
  $('ntcReset').addEventListener('click', function () {
    st.z = 1; st.s = st.cover;
    st.ox = (st.vw - st.iw * st.s) / 2; st.oy = (st.vh - st.ih * st.s) / 2;
    zoomEl.value = 100; apply();
  });
  [].forEach.call(dlg.querySelectorAll('[data-x]'), function (b) { b.addEventListener('click', function () { dlg.close(); }); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('close', function () {
    if (st.revoke && st.url) URL.revokeObjectURL(st.url);
    if (!st.finished && st.onCancel) st.onCancel();
    st = {};
  });
  okBtn.addEventListener('click', function () {
    okBtn.disabled = true;
    render(function (blob) {
      if (!blob) { toast('Gagal membuat thumbnail. Coba lagi.'); okBtn.disabled = false; return; }
      st.finished = true;
      var done = st.onDone;
      dlg.close();
      if (done) done(blob);
    });
  });

  /* ---------------- pasang hasil crop ke input file ---------------- */
  function applyBlob(input, blob) {
    var file = new File([blob], 'thumbnail.jpg', { type: 'image/jpeg' });
    var dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
    input.dataset.ntcDone = '1';                       // tandai: hasil crop, lanjutkan ke handler bawaan
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }

  /* ---------------- cegat pemilihan file (fase capture, jalan sebelum handler bawaan) ---------------- */
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input || !input.matches) return;

    // 1) gambar isi berita: maks. 8 MB
    if (input.matches('input[type="file"][name^="blocks"]')) {
      var bf = input.files && input.files[0];
      if (bf && bf.size > BLOCK_MAX_MB * 1048576) {
        e.stopImmediatePropagation();
        input.value = '';
        toast('Gambar isi berita maksimal ' + BLOCK_MAX_MB + ' MB (file ini ' + mb(bf.size) + ' MB).');
      }
      return;
    }

    // 2) thumbnail: maks. 15 MB, lalu atur posisi
    if (!input.matches('input[type="file"][name="thumbnail"]')) return;
    if (input.dataset.ntcDone === '1') { delete input.dataset.ntcDone; return; }
    var f = input.files && input.files[0];
    if (!f) return;
    e.stopImmediatePropagation();
    if (!TYPES.test(f.type)) { input.value = ''; toast('Format thumbnail harus JPG, PNG, atau WebP.'); return; }
    if (f.size > THUMB_MAX_MB * 1048576) { input.value = ''; toast('Thumbnail maksimal ' + THUMB_MAX_MB + ' MB (file ini ' + mb(f.size) + ' MB).'); return; }
    lastOriginal = (input.id === 'nThumb') ? f : null;
    openCropper(URL.createObjectURL(f), {
      revoke: true,
      onDone: function (blob) { applyBlob(input, blob); },
      onCancel: function () { input.value = ''; if (input.id === 'nThumb') lastOriginal = null; }
    });
  }, true);

  /* ---------------- tombol "Atur posisi foto" di form berita ---------------- */
  function mountAdjust() {
    var drop = $('nThumbDrop'), input = $('nThumb'), thumb = $('nThumbImg'), form = $('nForm');
    if (!drop || !input || !thumb) return;
    var btn = document.createElement('button');
    btn.type = 'button'; btn.id = 'ntcAdjust'; btn.className = 'b o s ntc-adjust';
    btn.textContent = 'Atur posisi foto'; btn.hidden = true;
    (drop.closest('label') || drop).insertAdjacentElement('afterend', btn);
    function sync() { btn.hidden = thumb.hidden || !thumb.getAttribute('src'); }
    new MutationObserver(sync).observe(thumb, { attributes: true, attributeFilter: ['hidden', 'src'] });
    sync();
    btn.addEventListener('click', function () {
      var fromFile = lastOriginal && input.files && input.files[0];
      openCropper(fromFile ? URL.createObjectURL(lastOriginal) : (thumb.currentSrc || thumb.src), {
        revoke: !!fromFile,
        onDone: function (blob) { applyBlob(input, blob); },
        onCancel: function () {}
      });
    });
    if (form) form.addEventListener('reset', function () { lastOriginal = null; });
  }

  /* ---------------- keterangan batas ukuran pada tiap blok gambar isi berita ---------------- */
  function hintBlocks() {
    var host = $('nBlocks'); if (!host) return;
    function run() {
      [].forEach.call(host.querySelectorAll('.blk[data-type="i"]'), function (blk) {
        if (blk.querySelector('.ntc-bhint')) return;
        var drop = blk.querySelector('label.drop'); if (!drop) return;
        var s = document.createElement('small');
        s.className = 'ntc-bhint';
        s.textContent = 'Gambar isi berita · JPG / PNG / WebP · maks. ' + BLOCK_MAX_MB + ' MB';
        drop.insertAdjacentElement('afterend', s);
      });
    }
    new MutationObserver(run).observe(host, { childList: true, subtree: false });
    run();
  }

  function boot() { mountAdjust(); hintBlocks(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
