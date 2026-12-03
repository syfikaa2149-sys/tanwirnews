/* galeri.js - klik foto di Galeri membuka jendela pratinjau (modal), bukan tab baru */
(function () {
  var kartu = Array.prototype.slice.call(document.querySelectorAll('a[data-galeri]'));
  if (!kartu.length) return;

  // Gaya modal disuntikkan dari sini, jadi tetap tampil benar walau style-publik.css belum diperbarui
  var gaya = document.createElement('style');
  gaya.textContent = `/* =====================================================================
   PRATINJAU FOTO (modal) - halaman Galeri Foto
   ===================================================================== */
.lb{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;gap:12px;padding:20px;background:rgba(10,10,14,.9)}
.lb[hidden]{display:none}
.lb-body{margin:0;max-width:min(92vw,1100px);text-align:center}
.lb-img{display:block;max-width:100%;max-height:78vh;margin:0 auto;border-radius:10px;box-shadow:0 12px 40px rgba(0,0,0,.5);background:#111}
.lb-body figcaption{margin-top:12px;color:#e9e7ee}
.lb-judul{display:block;font-family:var(--serif,Georgia,serif);font-size:1.05rem}
.lb-info{display:block;margin-top:2px;font-size:12px;color:#a9a6b3}
.lb-x,.lb-nav{display:flex;align-items:center;justify-content:center;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;cursor:pointer;transition:background .2s}
.lb-x:hover,.lb-nav:hover{background:rgba(255,255,255,.28)}
.lb-x{position:absolute;top:16px;right:16px;width:42px;height:42px;font-size:18px}
.lb-nav{flex-shrink:0;width:46px;height:46px;font-size:20px}
@media (max-width:575px){
  .lb{padding:12px;gap:6px}
  .lb-nav{position:absolute;bottom:18px;width:44px;height:44px}
  .lb-prev{left:18px}
  .lb-next{right:18px}
}`;
  document.head.appendChild(gaya);

  // Bangun kerangka modal sekali saja (isi foto & teks diisi lewat JS, bukan innerHTML)
  var modal = document.createElement('div');
  modal.className = 'lb';
  modal.hidden = true;
  modal.setAttribute('role', 'dialog');
  modal.setAttribute('aria-modal', 'true');
  modal.setAttribute('aria-label', 'Pratinjau foto');
  modal.innerHTML =
    '<button type="button" class="lb-x" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>' +
    '<button type="button" class="lb-nav lb-prev" aria-label="Foto sebelumnya"><i class="bi bi-chevron-left"></i></button>' +
    '<figure class="lb-body"><img class="lb-img" alt="">' +
    '<figcaption><b class="lb-judul"></b><span class="lb-info"></span></figcaption></figure>' +
    '<button type="button" class="lb-nav lb-next" aria-label="Foto berikutnya"><i class="bi bi-chevron-right"></i></button>';
  document.body.appendChild(modal);

  var img = modal.querySelector('.lb-img');
  var judul = modal.querySelector('.lb-judul');
  var info = modal.querySelector('.lb-info');
  var btnPrev = modal.querySelector('.lb-prev');
  var btnNext = modal.querySelector('.lb-next');
  var aktif = 0, pembuka = null;

  function tampil(i) {
    aktif = (i + kartu.length) % kartu.length;
    var k = kartu[aktif];
    img.src = k.getAttribute('data-src');
    img.alt = k.getAttribute('data-judul') || 'Foto galeri';
    judul.textContent = k.getAttribute('data-judul') || '';
    info.textContent = (k.getAttribute('data-tgl') || '') + '  •  ' + (aktif + 1) + ' / ' + kartu.length;
    btnPrev.style.display = btnNext.style.display = kartu.length > 1 ? '' : 'none';
  }
  function buka(i, dariElemen) {
    pembuka = dariElemen || null;
    tampil(i);
    modal.hidden = false;
    document.body.style.overflow = 'hidden';          // halaman di belakang tidak ikut ter-scroll
    modal.querySelector('.lb-x').focus();
  }
  function tutup() {
    modal.hidden = true;
    img.removeAttribute('src');
    document.body.style.overflow = '';
    if (pembuka) pembuka.focus();
  }

  kartu.forEach(function (k, i) {
    k.addEventListener('click', function (e) {
      // Ctrl/Cmd/Shift + klik atau klik tengah tetap membuka foto di tab baru seperti biasa
      if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return;
      e.preventDefault();
      buka(i, k);
    });
  });

  modal.querySelector('.lb-x').addEventListener('click', tutup);
  btnPrev.addEventListener('click', function () { tampil(aktif - 1); });
  btnNext.addEventListener('click', function () { tampil(aktif + 1); });
  modal.addEventListener('click', function (e) {       // klik area gelap = tutup
    if (e.target === modal) tutup();
  });
  document.addEventListener('keydown', function (e) {
    if (modal.hidden) return;
    if (e.key === 'Escape') tutup();
    else if (e.key === 'ArrowLeft') tampil(aktif - 1);
    else if (e.key === 'ArrowRight') tampil(aktif + 1);
  });

  // Geser jari kiri/kanan di ponsel
  var x0 = null;
  modal.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  modal.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) tampil(aktif + (dx < 0 ? 1 : -1));
    x0 = null;
  }, { passive: true });
})();