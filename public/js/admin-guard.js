/*
 * Penjaga unggahan di panel admin (sisi browser).
 * Memeriksa ukuran, jenis, dan jumlah file SEBELUM dikirim, agar pengguna langsung mendapat pesan yang jelas
 * (bukan halaman error server atau input yang hilang). Pemeriksaan server tetap berlaku sebagai pengaman utama.
 *
 * Atribut pada <input type="file">:
 *   data-max-mb="2"        batas ukuran per file (MB)
 *   data-types="jpg,jpeg,png,webp"   ekstensi yang diizinkan (kosong = ikut atribut accept)
 *   data-max-files="20"    batas jumlah file (input multiple)
 *   data-label="Foto banner"          nama yang tampil di pesan
 * Batas server (upload_max_filesize / post_max_size) dibaca dari window.UPLOAD_LIMITS.
 */
(function () {
  var MB = 1024 * 1024;
  var L = window.UPLOAD_LIMITS || { upload_mb: 2, post_mb: 8 };

  function notify(msg) {
    if (window.AdminToast && window.AdminToast.show) { window.AdminToast.show(msg, 'delete'); return; }
    window.alert(msg);
  }
  function fmt(bytes) { return (bytes / MB).toFixed(bytes >= 10 * MB ? 0 : 1).replace('.', ',') + ' MB'; }
  function ext(name) { var m = /\.([A-Za-z0-9]+)$/.exec(name || ''); return m ? m[1].toLowerCase() : ''; }

  function allowedTypes(input) {
    var t = (input.dataset.types || '').toLowerCase().split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    if (t.length) return t;
    var acc = (input.getAttribute('accept') || '').toLowerCase();
    if (acc.indexOf('image/*') !== -1) return ['jpg', 'jpeg', 'png', 'webp'];
    return [];
  }

  function reject(input, e, message) {
    input.value = '';
    if (e) { e.stopImmediatePropagation(); e.preventDefault(); }
    notify(message);
    input.dispatchEvent(new CustomEvent('guard:rejected', { bubbles: true }));
  }

  // Capture phase: berjalan sebelum skrip pratinjau milik halaman, sehingga file yang ditolak tidak ikut dipratinjau.
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input || input.type !== 'file' || !input.files || !input.files.length) return;

    var label = input.dataset.label || 'File';
    var types = allowedTypes(input);
    var maxMb = Math.min(parseFloat(input.dataset.maxMb) || Infinity, L.upload_mb || Infinity);
    var maxFiles = parseInt(input.dataset.maxFiles, 10) || 0;

    if (maxFiles && input.files.length > maxFiles) {
      return reject(input, e, label + ': maksimal ' + maxFiles + ' file sekali pilih. Anda memilih ' + input.files.length + '.');
    }
    for (var i = 0; i < input.files.length; i++) {
      var f = input.files[i];
      if (types.length && types.indexOf(ext(f.name)) === -1) {
        return reject(input, e, label + ': format "' + f.name + '" tidak didukung. Gunakan ' + types.join(', ').toUpperCase() + '.');
      }
      if (maxMb !== Infinity && f.size > maxMb * MB) {
        var srv = (parseFloat(input.dataset.maxMb) || Infinity) > (L.upload_mb || Infinity);
        return reject(input, e, label + ': ukuran "' + f.name + '" ' + fmt(f.size) + ' melebihi batas ' + String(maxMb).replace('.', ',') + ' MB' + (srv ? ' (batas server)' : '') + '. Perkecil atau kompres dulu.');
      }
    }
  }, true);

  // Cek total semua file dalam satu formulir terhadap post_max_size.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.querySelectorAll) return;
    var total = 0;
    [].slice.call(form.querySelectorAll('input[type="file"]')).forEach(function (inp) {
      for (var i = 0; inp.files && i < inp.files.length; i++) total += inp.files[i].size;
    });
    var limit = (L.post_mb || 0) * MB;
    if (limit && total > limit * 0.97) {
      e.preventDefault();
      notify('Total ukuran file ' + fmt(total) + ' melebihi batas server per kiriman (' + String(L.post_mb).replace('.', ',') + ' MB). Kurangi jumlah atau ukuran file, lalu simpan lagi.');
    }
  }, true);
})();
