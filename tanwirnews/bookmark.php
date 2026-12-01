<?php
// ============================================================
// bookmark.php  -  Berita yang disimpan pengunjung
// Daftar slug disimpan di cookie browser (tn_bm) oleh bookmark.js; datanya
// tetap diambil dari database, jadi berita yang dihapus/di-draft-kan admin
// otomatis hilang dari sini.
// ============================================================
require_once __DIR__ . '/fungsi-publik.php';

$slug_tersimpan = [];
if (!empty($_COOKIE['tn_bm'])) {
    foreach (explode(',', (string) $_COOKIE['tn_bm']) as $s) {
        $s = trim($s);
        if ($s !== '' && mb_strlen($s) <= 200) {
            $slug_tersimpan[] = $s;
        }
    }
    $slug_tersimpan = array_slice(array_values(array_unique($slug_tersimpan)), 0, 50);
}

$berita = [];
if ($slug_tersimpan) {
    $tanda = implode(',', array_fill(0, count($slug_tersimpan), '?'));
    $berita = q("SELECT " . kolom_berita() . " " . DARI_TAYANG . " AND n.slug IN ($tanda) ORDER BY " . URUT_TERBARU,
                str_repeat('s', count($slug_tersimpan)), $slug_tersimpan);
}

kepala('Bookmark');
?>

<main class="container-xl">
<div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Bookmark</span></div>
<div class="page-hero"><span class="hero-icon"><i class="bi bi-bookmark"></i></span><div><h1>Bookmark</h1><p>Daftar berita yang telah Anda simpan di perangkat ini</p></div></div>

<div class="row g-3"><div class="col-lg-9 list-col">
  <?php if (!$berita): tampil_kosong('Belum ada berita yang disimpan. Buka sebuah berita lalu tekan tombol “Simpan”.'); endif; ?>
  <?php foreach ($berita as $b):
      $tombol = '<div class="d-flex flex-column gap-2 align-self-center">'
              . '<a href="' . h(url_detail($b)) . '" class="btn-line">Lihat Detail <i class="bi bi-arrow-right"></i></a>'
              . '<button type="button" class="btn-line" data-bm-hapus="' . h($b['slug']) . '"><i class="bi bi-bookmark-x"></i> Hapus</button></div>';
      kartu_item($b, $tombol);
  endforeach; ?>
</div>
<div class="col-lg-3 sticky-side"><?php box_populer(5); box_kategori(); ?></div></div>
</main>

<?php kaki(['bookmark.js']); ?>
