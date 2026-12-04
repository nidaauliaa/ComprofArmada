/*
 * Pratinjau foto sebelum disimpan.
 * <input type="file" data-preview-box="#idKotak" data-preview-name="#idNama">
 *  - Saat file dipilih, isi kotak diganti foto baru + label "Foto baru (belum disimpan)".
 *  - Bila pilihan dibatalkan / file ditolak penjaga unggahan, kotak kembali ke foto semula.
 */
(function () {
  function init(input) {
    var box = document.querySelector(input.getAttribute('data-preview-box'));
    if (!box) return;
    var nameEl = input.getAttribute('data-preview-name') ? document.querySelector(input.getAttribute('data-preview-name')) : null;
    var original = box.innerHTML;
    var origName = nameEl ? nameEl.textContent : '';
    var tag = null;

    function restore() {
      box.innerHTML = original;
      box.classList.remove('is-new');
      if (nameEl) nameEl.textContent = origName;
    }

    function show(file) {
      var reader = new FileReader();
      reader.onload = function (ev) {
        box.innerHTML = '';
        var img = document.createElement('img');
        img.alt = 'Pratinjau foto baru';
        img.src = ev.target.result;
        box.appendChild(img);
        tag = document.createElement('span');
        tag.className = 'ab-preview-tag';
        tag.textContent = 'Foto baru (belum disimpan)';
        box.appendChild(tag);
        box.classList.add('is-new');
        if (nameEl) nameEl.textContent = file.name;
      };
      reader.onerror = restore;
      reader.readAsDataURL(file);
    }

    function onChange() {
      var f = input.files && input.files[0];
      if (!f) return restore();
      show(f);
    }

    input.addEventListener('change', onChange);
    input.addEventListener('guard:rejected', restore);
  }

  function boot() {
    var list = document.querySelectorAll('input[type="file"][data-preview-box]');
    for (var i = 0; i < list.length; i++) init(list[i]);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
