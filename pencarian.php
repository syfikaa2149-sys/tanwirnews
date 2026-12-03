<?php
// ============================================================
// pencarian.php  -  Cari berita (judul + isi) yang berstatus 'published'
// ============================================================
require_once __DIR__ . '/fungsi-publik.php';

const PER_HALAMAN = 8;

$kata    = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$kata    = mb_substr($kata, 0, 100);
$urut    = isset($_GET['urut']) ? $_GET['urut'] : 'terbaru';
if (!in_array($urut, ['terbaru', 'terlama', 'terpopuler'], true)) {
    $urut = 'terbaru';
}
$halaman = max(1, isset($_GET['page']) ? (int) $_GET['page'] : 1);

$berita = []; $total = 0; $total_halaman = 1;
$cukup = mb_strlen($kata) >= 2;
if ($cukup) {
    $like = '%' . addcslashes($kata, '%_\\') . '%';
    $isi  = kolom_isi();
    $sql_dari = "FROM news n LEFT JOIN categories c ON c.id = n.category_id
                 WHERE n.status = 'published' AND (n.title LIKE ?" . ($isi ? " OR n.`$isi` LIKE ?" : "") . ")";
    $tipe  = $isi ? 'ss' : 's';
    $param = $isi ? [$like, $like] : [$like];

    $total = (int) q1("SELECT COUNT(*) AS n $sql_dari", $tipe, $param)['n'];
    $total_halaman = max(1, (int) ceil($total / PER_HALAMAN));
    $halaman = min($halaman, $total_halaman);
    $berita = q("SELECT " . kolom_berita() . " $sql_dari ORDER BY " . klausa_urut($urut) . " LIMIT ? OFFSET ?",
                $tipe . 'ii', array_merge($param, [PER_HALAMAN, ($halaman - 1) * PER_HALAMAN]));
}
$param_url = ['q' => $kata, 'urut' => $urut === 'terbaru' ? '' : $urut];

kepala('Pencarian');
?>

<main class="container-xl">
<div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Pencarian</span></div>
<div class="page-hero"><span class="hero-icon"><i class="bi bi-search"></i></span><div><h1>Hasil Pencarian</h1>
  <p><?= $cukup ? h($total) . ' berita ditemukan untuk “' . h($kata) . '”' : 'Ketik minimal 2 huruf pada kolom pencarian di atas.' ?></p></div></div>

<div class="row g-3"><div class="col-lg-9 list-col">
  <?php if ($cukup): ?>
  <div class="filters"><div class="chips"><?= chip('#', 'bi-search', '“' . $kata . '”', true) ?></div><?= pilihan_urut(['q' => $kata], $urut) ?></div>
  <?php if (!$berita): tampil_kosong('Tidak ada berita yang cocok dengan kata kunci tersebut.'); endif; ?>
  <?php foreach ($berita as $b): kartu_item($b); endforeach; ?>
  <?= paginasi($total_halaman, $halaman, $param_url) ?>
  <?php endif; ?>
</div>
<div class="col-lg-3 sticky-side">
  <?php box_populer(5); box_kategori(); ?>
</div></div>
</main>

<?php kaki(); ?>
