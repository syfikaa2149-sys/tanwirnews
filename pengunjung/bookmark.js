// Simpan / hapus bookmark. Daftar slug berita disimpan di cookie "tn_bm" (1 tahun).
(function () {
  function baca() {
    var m = document.cookie.match(/(?:^|; )tn_bm=([^;]*)/);
    if (!m || !m[1]) return [];
    return decodeURIComponent(m[1]).split(',').filter(Boolean);
  }
  function simpan(daftar) {
    document.cookie = 'tn_bm=' + encodeURIComponent(daftar.join(',')) + '; path=/; max-age=31536000; SameSite=Lax';
  }
  function tampilkan(tombol, ada) {
    tombol.querySelector('i').className = ada ? 'bi bi-bookmark-fill' : 'bi bi-bookmark';
    tombol.querySelector('span').textContent = ada ? 'Disimpan' : 'Simpan';
  }

  document.querySelectorAll('[data-bm-toggle]').forEach(function (tombol) {
    var slug = tombol.getAttribute('data-bm-toggle');
    tampilkan(tombol, baca().indexOf(slug) > -1);
    tombol.addEventListener('click', function () {
      var daftar = baca(), i = daftar.indexOf(slug);
      if (i > -1) daftar.splice(i, 1); else daftar.push(slug);
      simpan(daftar);
      tampilkan(tombol, i === -1);
    });
  });

  document.querySelectorAll('[data-bm-hapus]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      var slug = tombol.getAttribute('data-bm-hapus');
      simpan(baca().filter(function (s) { return s !== slug; }));
      location.reload();
    });
  });
})();
