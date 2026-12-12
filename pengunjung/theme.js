// Menyimpan pilihan mode gelap/terang agar berlaku di semua halaman
(function () {
  var tombol = document.getElementById('dark');
  if (!tombol) return;

  function terapkan() {
    try {
      tombol.checked = localStorage.getItem('tema') === 'gelap';
    } catch (e) {}
  }

  tombol.addEventListener('change', function () {
    try {
      localStorage.setItem('tema', tombol.checked ? 'gelap' : 'terang');
    } catch (e) {}
  });

  terapkan();
  window.addEventListener('pageshow', terapkan); // saat tombol Back/Forward
  window.addEventListener('storage', terapkan);  // saat diubah di tab lain
})();
