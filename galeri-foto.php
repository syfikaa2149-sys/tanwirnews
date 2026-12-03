<?php
// ============================================================
// galeri-foto.php  -  Semua foto dari tabel gallery (diunggah lewat admin)
// ============================================================
require_once __DIR__ . '/fungsi-publik.php';

const PER_HALAMAN = 12;

$urut = isset($_GET['urut']) && $_GET['urut'] === 'terlama' ? 'terlama' : 'terbaru';
$halaman = max(1, isset($_GET['page']) ? (int) $_GET['page'] : 1);

$total = (int) q1("SELECT COUNT(*) AS n FROM gallery")['n'];
$total_halaman = max(1, (int) ceil($total / PER_HALAMAN));
$halaman = min($halaman, $total_halaman);
$arah = $urut === 'terlama' ? 'ASC' : 'DESC';
$foto = q("SELECT id, judul, file_path, created_at FROM gallery ORDER BY created_at $arah, id $arah LIMIT ? OFFSET ?",
          'ii', [PER_HALAMAN, ($halaman - 1) * PER_HALAMAN]);

$param_url = ['urut' => $urut === 'terbaru' ? '' : $urut];
kepala('Galeri Foto', 'galeri');
?>

<main class="container-xl">
<div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Galeri Foto</span></div>
<div class="page-hero"><span class="hero-icon"><i class="bi bi-camera-fill"></i></span><div><h1>Galeri Foto</h1><p>Kumpulan dokumentasi kegiatan di Pondok Pesantren Tanwirus Sunnah</p></div></div>

<div class="filters"><div class="chips"><?= chip('#', 'bi-images', $total . ' foto', true) ?></div>
  <select class="form-select form-select-sm sort" aria-label="Urutkan" onchange="location.href=this.value">
    <option value="?"<?= $urut === 'terbaru' ? ' selected' : '' ?>>Terbaru</option>
    <option value="?urut=terlama"<?= $urut === 'terlama' ? ' selected' : '' ?>>Terlama</option>
  </select></div>

<?php if (!$foto): tampil_kosong('Belum ada foto di galeri.'); endif; ?>
<div class="row g-3">
  <?php foreach ($foto as $f): ?>
  <div class="col-sm-6 col-lg-3"><a href="<?= h(AKAR_ADMIN . ltrim($f['file_path'], '/')) ?>" class="card-news gal"
      data-galeri data-src="<?= h(AKAR_ADMIN . ltrim($f['file_path'], '/')) ?>" data-judul="<?= h($f['judul']) ?>" data-tgl="<?= h(tgl_pendek($f['created_at'])) ?>">
    <?= kotak_gambar($f['file_path']) ?>
    <div class="p-2"><span class="js-judul"><?= h($f['judul']) ?></span>
      <div class="meta"><i class="bi bi-calendar3"></i><span><?= h(tgl_pendek($f['created_at'])) ?></span><span class="go"><i class="bi bi-arrow-right"></i></span></div></div>
  </a></div>
  <?php endforeach; ?>
</div>
<?= paginasi($total_halaman, $halaman, $param_url) ?>
</main>

<?php kaki(['galeri.js']); ?>