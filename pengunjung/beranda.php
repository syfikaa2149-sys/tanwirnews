<?php
// ============================================================
// beranda.php  -  Halaman PUBLIK / pengunjung
// Semua isi diambil dari database yang sama dengan halaman admin
// (berita 'published', kategori, galeri), jadi ikut berubah saat admin
// menambah / mengubah / menghapus data.
// ============================================================
require_once __DIR__ . '/fungsi-publik.php';

// 7 berita terbaru -> slider utama [0-2], kartu "Berita Terbaru" [3-6]
$terbaru = q("SELECT " . kolom_berita() . " " . DARI_TAYANG . " ORDER BY " . URUT_TERBARU . " LIMIT 7");

// 5 berita terpopuler (dibaca terbanyak)
$populer = q("SELECT n.id, n.title, n.slug, n.image, n.views " . DARI_TAYANG . " ORDER BY n.views DESC, n.id DESC LIMIT 5");

// 4 foto galeri terbaru + jumlah seluruh foto (untuk kotak "+N Foto")
$galeri = q("SELECT judul, file_path FROM gallery ORDER BY created_at DESC, id DESC LIMIT 4");
$total_foto = (int) (q1("SELECT COUNT(*) AS n FROM gallery")['n'] ?? 0);
$sisa_foto  = max(0, $total_foto - 4);

// Pengumuman terbaru = berita pada kategori "Pengumuman"
$id_pengumuman = id_kategori_pengumuman();
$tautan_pengumuman = $id_pengumuman ? url_kategori($id_pengumuman) : 'berita.php';
$pengumuman = $id_pengumuman
    ? q("SELECT " . kolom_berita() . " " . DARI_TAYANG . " AND n.category_id = ? ORDER BY " . URUT_TERBARU . " LIMIT 5", 'i', [$id_pengumuman])
    : [];

kepala('Beranda', 'beranda');
?>

<main class="container-xl">

<!-- Filter kategori hanya tampil di halaman Berita (berita.php) -->

<!-- ===== HERO SLIDER: 3 berita terbaru ===== -->
<section class="hero"><div class="slider"><input type="radio" name="slide" id="r1" checked><input type="radio" name="slide" id="r2"><input type="radio" name="slide" id="r3">
  <?php for ($i = 0; $i < 3; $i++): $b = isset($terbaru[$i]) ? $terbaru[$i] : null; ?>
  <article class="slide s<?= $i + 1 ?>">
    <?= kotak_gambar($b ? $b['image'] : null, 'big') ?>
    <div class="slide-shade"></div>
    <div class="slide-top">
      <span class="pill-red"><i class="bi bi-fire"></i> <?= $i === 0 ? 'Terbaru' : 'Trending #' . ($i + 1) ?></span>
      <?php if ($b): ?><span class="pill-glass"><?= h($b['kategori']) ?></span><?php endif; ?>
      <?php if ($b): ?><span class="pill-glass ms-auto"><i class="bi bi-eye"></i> <?= number_format((int) $b['views'], 0, ',', '.') ?> dibaca</span><?php endif; ?>
    </div>
    <div class="caption">
      <?php if ($b): ?>
        <div class="cap-meta"><b><?= h($b['kategori']) ?></b><i></i><span><i class="bi bi-calendar3"></i> <?= h(tgl_pendek(waktu_berita($b))) ?></span><i></i><span><i class="bi bi-clock"></i> <?= h(date('H:i', strtotime(waktu_berita($b)))) ?> WITA</span></div>
        <a href="<?= h(url_detail($b)) ?>" class="js-judul cap-title"><?= h($b['title']) ?></a>
        <span class="js-ringkas cap-text"><?= h(teks_ringkas($b, 200)) ?></span>
        <div class="cap-actions">
          <a href="<?= h(url_detail($b)) ?>" class="btn-red">Baca Selengkapnya <i class="bi bi-arrow-right"></i></a>
          <div class="cap-share"><span>Bagikan:</span>
            <a href="https://wa.me/?text=<?= urlencode(url_mutlak($b)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(url_mutlak($b)) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
            <a href="https://twitter.com/intent/tweet?url=<?= urlencode(url_mutlak($b)) ?>" target="_blank" rel="noopener" aria-label="X"><i class="bi bi-twitter-x"></i></a>
          </div>
        </div>
      <?php else: ?>
        <?= bar('70%', 'light t') ?><?= bar('45%', 'light t') ?>
      <?php endif; ?>
    </div>
  </article>
  <?php endfor; ?>
  <div class="arrows a1"><label for="r3" class="prev"><i class="bi bi-chevron-left"></i></label><label for="r2" class="next"><i class="bi bi-chevron-right"></i></label></div><div class="arrows a2"><label for="r1" class="prev"><i class="bi bi-chevron-left"></i></label><label for="r3" class="next"><i class="bi bi-chevron-right"></i></label></div><div class="arrows a3"><label for="r2" class="prev"><i class="bi bi-chevron-left"></i></label><label for="r1" class="next"><i class="bi bi-chevron-right"></i></label></div>
  <div class="dots"><label for="r1" class="d1" aria-label="Slide 1"></label><label for="r2" class="d2" aria-label="Slide 2"></label><label for="r3" class="d3" aria-label="Slide 3"></label></div>
</div></section>

<!-- ===== DESKRIPSI SINGKAT WEB ===== -->
<section class="intro">
  <span class="intro-ico"><svg class="logo-mark" viewBox="0 0 40 48" aria-hidden="true"><path fill="currentColor" d="M20 0C24 12 38 18 38 31a18 18 0 0 1-36 0C2 22 9 17 12 11c1 6 3 8 6 9C15 12 17 5 20 0z"/></svg></span>
  <div class="grow">
    <h1>Selamat datang di <span>Tanwir<em>News</em></span></h1>
    <p>Portal berita resmi Pondok Pesantren Tanwirus Sunnah. Di sini Anda dapat mengikuti kabar terkini seputar pendidikan, kegiatan santri, pengumuman, dan dokumentasi pesantren secara akurat, cepat, dan terpercaya.</p>
  </div>
  <a href="tentang-kami.php" class="btn-line">Tentang Kami <i class="bi bi-arrow-right"></i></a>
</section>

<!-- ===== BERITA TERBARU: 4 kartu ===== -->
<section class="sec">
  <div class="sec-head"><span class="sec-bar"></span><div class="grow"><h2>Berita Terbaru</h2><p>Kabar terbaru dari kegiatan dan perkembangan pesantren.</p></div><a href="berita.php" class="sec-more">Lihat Semua <i class="bi bi-chevron-right"></i></a></div>
  <div class="row g-3">
    <?php for ($i = 3; $i < 7; $i++): $b = isset($terbaru[$i]) ? $terbaru[$i] : null; ?>
    <div class="col-6 col-lg-3"><a href="<?= $b ? h(url_detail($b)) : '#' ?>" class="card-news">
      <?= kotak_gambar($b ? $b['image'] : null) ?>
      <?php if ($b): ?><span class="badge-red"><?= h($b['kategori']) ?></span><?php endif; ?>
      <div class="p-3">
        <?php if ($b): ?>
          <span class="js-judul"><?= h($b['title']) ?></span>
          <span class="js-ringkas"><?= h(teks_ringkas($b, 140)) ?></span>
          <?= baris_meta($b) ?>
        <?php else: ?>
          <?= bar('95%', 't') ?><?= bar('70%', 't') ?><?= bar('90%') ?><?= bar('60%') ?>
          <div class="meta"><i class="bi bi-calendar3"></i><?= bar('22%', 's') ?><i class="bi bi-eye"></i><?= bar('14%', 's') ?></div>
        <?php endif; ?>
      </div>
    </a></div>
    <?php endfor; ?>
  </div>
</section>

<!-- ===== GALERI FOTO: 4 foto terbaru + kotak "+N Foto" ===== -->
<section class="sec">
  <div class="sec-head"><span class="sec-ico"><i class="bi bi-camera-fill"></i></span><div class="grow"><h2>Galeri Foto Kegiatan Pesantren</h2><p>Dokumentasi kegiatan belajar, ibadah, dan keseharian santri.</p></div><a href="galeri-foto.php" class="sec-more">Buka Semua Album <i class="bi bi-chevron-right"></i></a></div>
  <div class="gal-strip">
    <?php for ($i = 0; $i < 4; $i++): $g = isset($galeri[$i]) ? $galeri[$i] : null; ?>
    <a href="galeri-foto.php" class="g-item">
      <?= kotak_gambar($g ? $g['file_path'] : null, 'sq') ?>
      <?php if ($g): ?><span class="g-cap"><?= h($g['judul']) ?></span><?php endif; ?>
    </a>
    <?php endfor; ?>
    <a href="galeri-foto.php" class="g-item g-more">
      <?php if ($galeri && !empty($galeri[0]['file_path'])): ?><img src="<?= h(AKAR_ADMIN . ltrim($galeri[0]['file_path'], '/')) ?>" alt="" loading="lazy"><?php endif; ?>
      <div><i class="bi bi-images"></i><b><?= $sisa_foto > 0 ? '+' . number_format($sisa_foto, 0, ',', '.') . ' Foto' : 'Galeri Foto' ?></b><small>Lihat album lengkap</small></div>
    </a>
  </div>
</section>

<!-- ===== PENGUMUMAN (kiri) + POPULER & KATEGORI (kanan) — tinggi kedua kolom disamakan ===== -->
<div class="row g-3 eq mt-4 mb-3">
  <div class="col-lg-8"><section class="box">
    <div class="sec-head in-box"><span class="sec-ico"><i class="bi bi-megaphone-fill"></i></span><div class="grow"><h2>Pengumuman</h2><p>Informasi resmi terbaru dari pesantren.</p></div><a href="<?= h($tautan_pengumuman) ?>" class="sec-more">Semua Pengumuman <i class="bi bi-chevron-right"></i></a></div>
    <div class="box-body ann-list">
      <?php if (!$pengumuman): ?><div class="notice plain"><i class="bi bi-info-circle-fill big-i"></i><div class="grow">Belum ada pengumuman.</div></div><?php endif; ?>
      <?php foreach ($pengumuman as $n => $p): ?>
      <a href="<?= h(url_detail($p)) ?>" class="ann <?= $n === 0 ? 'new' : '' ?>"><span class="ann-ico"><i class="bi bi-megaphone-fill"></i></span>
        <div class="grow">
          <div class="ann-top"><span class="js-judul"><?= h($p['title']) ?></span><?php if ($n === 0): ?><span class="badge-red">Terbaru</span><?php endif; ?></div>
          <?php if (teks_ringkas($p, 160) !== ''): ?><span class="js-ringkas"><?= h(teks_ringkas($p, 160)) ?></span><?php endif; ?>
          <div class="meta"><i class="bi bi-calendar3"></i><span><?= h(tgl_pendek(waktu_berita($p))) ?></span><i class="bi bi-eye"></i><span><?= number_format((int) $p['views'], 0, ',', '.') ?> dibaca</span></div>
        </div><i class="bi bi-chevron-right ann-go"></i></a>
      <?php endforeach; ?>
    </div>
  </section></div>

  <div class="col-lg-4">
    <?php box_populer(5, $populer); box_kategori(); ?>
  </div>
</div>

<!-- ===== AJAKAN: LIHAT PENGUMUMAN ===== -->
<section class="cta">
  <span class="cta-ico"><i class="bi bi-bell-fill"></i></span>
  <div class="grow">
    <span class="cta-tag">Layanan Informasi Pesantren</span>
    <h2>Ikuti Pengumuman Resmi Pesantren</h2>
    <p>Berita terbaru, kabar akademik santri, dan pengumuman penting langsung di TanwirNews. Kunjungi halaman pengumuman secara berkala agar tidak ketinggalan informasi.</p>
  </div>
  <div class="cta-btns"><a href="<?= h($tautan_pengumuman) ?>" class="btn-dark">Lihat Pengumuman <i class="bi bi-arrow-right"></i></a><a href="hubungi-kami.php" class="btn-ghost">Hubungi Kami</a></div>
</section>

</main>

<?php kaki(); ?>
