<?php
// ============================================================
// berita.php  -  Daftar berita (semua kategori, atau satu kategori: ?kategori=ID)
// Data dari tabel news + categories (yang dikelola admin). Hanya 'published'.
// ============================================================
require_once __DIR__ . '/fungsi-publik.php';

const PER_HALAMAN = 8;

$id_kat  = isset($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
$urut    = isset($_GET['urut']) ? $_GET['urut'] : 'terbaru';
if (!in_array($urut, ['terbaru', 'terlama', 'terpopuler'], true)) {
    $urut = 'terbaru';
}
$halaman = max(1, isset($_GET['page']) ? (int) $_GET['page'] : 1);

$kat_aktif = null;
foreach (daftar_kategori() as $k) {
    if ((int) $k['id'] === $id_kat) {
        $kat_aktif = $k;
    }
}
if (!$kat_aktif) {
    $id_kat = 0;
}

// Hitung total & ambil berita halaman ini
$sql_dari = "FROM news n LEFT JOIN categories c ON c.id = n.category_id WHERE n.status = 'published'";
$tipe = ''; $param = [];
if ($id_kat) {
    $sql_dari .= " AND n.category_id = ?";
    $tipe .= 'i'; $param[] = $id_kat;
}
$total = (int) q1("SELECT COUNT(*) AS n $sql_dari", $tipe, $param)['n'];
$total_halaman = max(1, (int) ceil($total / PER_HALAMAN));
$halaman = min($halaman, $total_halaman);
$offset  = ($halaman - 1) * PER_HALAMAN;

$berita = q("SELECT " . kolom_berita() . " $sql_dari ORDER BY " . klausa_urut($urut) . " LIMIT ? OFFSET ?",
            $tipe . 'ii', array_merge($param, [PER_HALAMAN, $offset]));

$judul = $kat_aktif ? $kat_aktif['name'] : 'Berita';
$ikon  = $kat_aktif ? ikon_kategori($kat_aktif['name']) : 'bi-newspaper';
$deskripsi = $kat_aktif
    ? 'Berita kategori ' . $kat_aktif['name'] . ' dari Pondok Pesantren Tanwirus Sunnah'
    : 'Berita terbaru dari Pondok Pesantren Tanwirus Sunnah';
$param_url = ['kategori' => $id_kat, 'urut' => $urut === 'terbaru' ? '' : $urut];

kepala($judul, $kat_aktif ? 'kat' . $id_kat : 'berita');
?>
<style>
.list-col>.item{flex:0 0 auto!important;height:auto!important;min-height:150px}
.item .js-judul{display:block!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important}
</style>
<main class="container-xl">
<div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Berita</span><?php if ($kat_aktif): ?><i class="bi bi-chevron-right"></i><span><?= h($kat_aktif['name']) ?></span><?php endif; ?></div>
<div class="page-hero"><span class="hero-icon"><i class="bi <?= h($ikon) ?>"></i></span><div><h1><?= h($judul) ?></h1><p><?= h($deskripsi) ?></p></div></div>

<div class="row g-3"><div class="col-lg-9 list-col">
  <div class="filters"><div class="chips">
    <?= chip(url_dengan(['urut' => $param_url['urut']]), 'bi-grid-3x3-gap-fill', 'Semua', !$id_kat) ?>
    <?php foreach (daftar_kategori() as $k): ?>
      <?= chip(url_dengan(['kategori' => (int) $k['id'], 'urut' => $param_url['urut']]), ikon_kategori($k['name']), $k['name'], (int) $k['id'] === $id_kat) ?>
    <?php endforeach; ?>
  </div><?= pilihan_urut(['kategori' => $id_kat], $urut) ?></div>

  <?php if (!$berita): tampil_kosong('Belum ada berita' . ($kat_aktif ? ' pada kategori ini.' : '.')); endif; ?>
  <?php foreach ($berita as $b): kartu_item($b); endforeach; ?>
  <?= paginasi($total_halaman, $halaman, $param_url) ?>
</div>

<div class="col-lg-3 sticky-side">
  <?php box_populer(5); box_kategori(); ?>
</div></div>
</main>

<?php kaki(); ?>
