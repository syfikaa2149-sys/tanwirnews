<?php
// ============================================================
// fungsi-publik.php  -  Fungsi bersama SEMUA halaman pengunjung
// Isi: koneksi database, helper query, header/menu/footer, kartu berita.
// Semua data (berita, kategori, galeri, komentar, kunjungan) diambil dari
// database yang SAMA dengan halaman admin, jadi apa yang admin tambah, ubah,
// atau hapus langsung ikut berubah di sini.
// Aturan bisnis: hanya berita berstatus 'published' yang boleh tampil.
// ============================================================
require_once __DIR__ . "/../includes/config.php";   // koneksi database -> $koneksi

// Folder "uploads" milik admin ada satu tingkat di atas folder ini
if (!defined('AKAR_ADMIN')) {
    define('AKAR_ADMIN', '../');
}
date_default_timezone_set('Asia/Makassar');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pengaman teks sebelum dicetak ke HTML (cegah XSS)
if (!function_exists('h')) {
    function h($teks) {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}

// ---------- Database: query aman (prepared statement) ----------
function q($sql, $tipe = '', $param = []) {            // semua baris
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        return [];
    }
    if ($tipe !== '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $baris = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $baris;
}
function q1($sql, $tipe = '', $param = []) {           // satu baris (atau null)
    $baris = q($sql, $tipe, $param);
    return $baris ? $baris[0] : null;
}
function jalankan($sql, $tipe = '', $param = []) {     // INSERT / UPDATE
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        return false;
    }
    if ($tipe !== '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

// Cek kolom ada/tidak, supaya halaman tidak error kalau nama kolom isi berita berbeda
function kolom_ada($tabel, $kolom) {
    static $cache = [];
    $kunci = $tabel . '.' . $kolom;
    if (!isset($cache[$kunci])) {
        $r = q1("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
                'ss', [$tabel, $kolom]);
        $cache[$kunci] = $r && (int) $r['n'] > 0;
    }
    return $cache[$kunci];
}
function kolom_pertama($tabel, $daftar) {
    foreach ($daftar as $kolom) {
        if (kolom_ada($tabel, $kolom)) {
            return $kolom;
        }
    }
    return null;
}
function kolom_isi() {                                 // kolom isi lengkap berita
    return kolom_pertama('news', ['content', 'isi', 'konten', 'body', 'description']);
}
function sql_ringkas() {                               // potongan SQL untuk ringkasan di daftar
    $c = kolom_pertama('news', ['excerpt', 'ringkasan', 'summary']);
    if (!$c) {
        $c = kolom_isi();
    }
    return $c ? "LEFT(n.`$c`, 700) AS ringkas" : "'' AS ringkas";
}
function kolom_berita() {                              // kolom standar untuk daftar berita
    return "n.id, n.title, n.slug, n.image, n.views, n.published_at, n.created_at, n.category_id, "
         . "c.name AS kategori, " . sql_ringkas();
}
const DARI_TAYANG = "FROM news n LEFT JOIN categories c ON c.id = n.category_id WHERE n.status = 'published'";
const URUT_TERBARU = "COALESCE(n.published_at, n.created_at) DESC, n.id DESC";

// ---------- Tanggal bahasa Indonesia ----------
const NAMA_HARI  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                    'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function tgl_pendek($waktu) {                          // contoh: 29 Nov 2026
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . mb_substr(NAMA_BULAN[(int) date('n', $t) - 1], 0, 3) . ' ' . date('Y', $t);
}
function tgl_hari_ini() {                              // contoh: Minggu, 29 November 2026
    return NAMA_HARI[(int) date('w')] . ', ' . date('j') . ' ' . NAMA_BULAN[(int) date('n') - 1] . ' ' . date('Y');
}

// ---------- Potongan HTML yang dipakai berulang ----------
function url_detail($b) {
    return 'detail-berita.php?slug=' . urlencode($b['slug']);
}
function url_mutlak($b) {                              // alamat lengkap berita (untuk tombol bagikan)
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $dir   = rtrim(str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/')), '/');
    return $skema . '://' . $host . $dir . '/' . url_detail($b);
}
function url_kategori($id) {
    return 'berita.php?kategori=' . (int) $id;
}
function waktu_berita($b) {                            // tanggal tayang; kalau kosong pakai tanggal dibuat
    return !empty($b['published_at']) ? $b['published_at'] : $b['created_at'];
}
// Kotak gambar: foto dari admin kalau ada, kalau tidak ikon bawaan
function kotak_gambar($path, $kelas = '') {
    $isi = ($path !== null && $path !== '')
        ? '<img src="' . h(AKAR_ADMIN . ltrim($path, '/')) . '" alt="" loading="lazy">'
        : '<i class="bi bi-image"></i>';
    return '<div class="ph-img ' . $kelas . '">' . $isi . '</div>';
}
function bar($lebar, $kelas = '') {                    // kotak abu-abu placeholder (kalau data belum ada)
    return '<span class="ph ' . $kelas . '" style="width:' . $lebar . '"></span>';
}
function baris_meta($b, $dengan_jam = false) {         // tanggal, dibaca (dan jam, khusus slider)
    $waktu = waktu_berita($b);
    $html  = '<div class="meta"><i class="bi bi-calendar3"></i><span>' . h(tgl_pendek($waktu)) . '</span>'
           . '<i class="bi bi-eye"></i><span>' . number_format((int) $b['views'], 0, ',', '.') . '</span>';
    if ($dengan_jam) {
        $html .= '<i class="bi bi-clock"></i><span>' . h(date('H:i', strtotime($waktu))) . '</span>';
    }
    return $html . '</div>';
}
function teks_ringkas($b, $maks = 220) {               // ringkasan polos dari isi berita
    $t = isset($b['ringkas']) ? (string) $b['ringkas'] : '';
    $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
    $t = trim(preg_replace('/\s+/u', ' ', $t));
    if (mb_strlen($t) > $maks) {
        $t = rtrim(mb_substr($t, 0, $maks)) . '…';
    }
    return $t;
}

// ---------- Kategori (dari tabel categories, diatur admin) ----------
function daftar_kategori() {
    static $daftar = null;
    if ($daftar === null) {
        $daftar = q("SELECT id, name FROM categories ORDER BY id");
    }
    return $daftar;
}
function ikon_kategori($nama) {
    $n = mb_strtolower(trim(str_replace(["’", "‘", "`"], "'", (string) $nama)));
    $peta = [
        'akademik' => 'bi-mortarboard-fill', 'olahraga' => 'bi-trophy-fill',
        'libur' => 'bi-calendar-event-fill', "ta'lim" => 'bi-book-half', 'talim' => 'bi-book-half',
        'event' => 'bi-calendar2-event-fill', 'pembangunan' => 'bi-buildings-fill',
        'pengumuman' => 'bi-megaphone-fill',
    ];
    return isset($peta[$n]) ? $peta[$n] : 'bi-tag-fill';
}
function id_kategori_pengumuman() {
    foreach (daftar_kategori() as $k) {
        if (mb_strtolower(trim($k['name'])) === 'pengumuman') {
            return (int) $k['id'];
        }
    }
    return 0;
}

// ---------- Kotak samping: Berita Terpopuler & Kategori ----------
// Kedua kotak berada dalam kolom flex: kotak terakhir (Kategori) otomatis melebar mengisi sisa tinggi,
// sehingga tidak ada ruang kosong di bawah kolom samping.
function box_populer($jumlah = 5, $populer = null) {
    if ($populer === null) {
        $populer = q("SELECT n.id, n.title, n.slug, n.image, n.views " . DARI_TAYANG . "
                      ORDER BY n.views DESC, n.id DESC LIMIT ?", 'i', [$jumlah]);
    }
    ?>
    <section class="box box-side"><div class="box-head"><h2><i class="bi bi-fire"></i> Berita Terpopuler</h2></div><div class="box-body rank-list">
      <?php if (!$populer): ?><p class="text-muted small m-2">Belum ada berita.</p><?php endif; ?>
      <?php foreach ($populer as $i => $b): ?>
      <a href="<?= h(url_detail($b)) ?>" class="rank"><b><?= $i + 1 ?></b>
        <?= kotak_gambar($b['image'], 'thumb') ?>
        <div class="grow">
          <span class="js-judul"><?= h($b['title']) ?></span>
          <div class="meta"><i class="bi bi-eye"></i><span><?= number_format((int) $b['views'], 0, ',', '.') ?> dibaca</span></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div></section>
    <?php
}
function box_kategori() {
    ?>
    <section class="box box-side box-fill"><div class="box-head"><h2><i class="bi bi-grid-3x3-gap-fill"></i> Kategori Berita</h2></div><div class="box-body kat-grid">
      <?php foreach (daftar_kategori() as $i => $k): ?>
      <a href="<?= h(url_kategori($k['id'])) ?>" class="kat k<?= $i % 6 ?>"><i class="bi <?= h(ikon_kategori($k['name'])) ?>"></i><span><?= h($k['name']) ?></span></a>
      <?php endforeach; ?>
    </div></section>
    <?php
}

// ---------- Kartu berita bentuk daftar (halaman Berita, kategori, pencarian, bookmark) ----------
function kartu_item($b, $tombol = '') {
    ?>
    <article class="item">
      <a href="<?= h(url_detail($b)) ?>" class="item-img"><?= kotak_gambar($b['image']) ?></a>
      <div class="grow">
        <span class="badge-red"><i class="bi <?= h(ikon_kategori($b['kategori'])) ?>"></i> <?= h($b['kategori']) ?></span>
        <span class="js-judul"><?= h($b['title']) ?></span>
        <span class="js-ringkas"><?= h(teks_ringkas($b)) ?></span>
        <?= baris_meta($b) ?>
      </div>
      <?= $tombol !== '' ? $tombol : '<a href="' . h(url_detail($b)) . '" class="btn-red align-self-center">Baca Selengkapnya <i class="bi bi-arrow-right"></i></a>' ?>
    </article>
    <?php
}
function tampil_kosong($pesan) {
    echo '<div class="notice plain mb-3"><i class="bi bi-info-circle-fill big-i"></i><div class="grow">' . h($pesan) . '</div></div>';
}

// ---------- Filter chip, urutan & nomor halaman ----------
function chip($url, $ikon, $label, $aktif) {
    return '<a class="chip" href="' . h($url) . '"><input type="radio" tabindex="-1" aria-hidden="true"'
         . ($aktif ? ' checked' : '') . '><span><i class="bi ' . h($ikon) . '"></i> ' . h($label) . '</span></a>';
}
function url_dengan($param) {                          // bangun ?a=b&c=d dari array (abaikan yang kosong)
    $param = array_filter($param, function ($v) { return $v !== '' && $v !== null && $v !== 0; });
    return '?' . http_build_query($param);
}
function pilihan_urut($param, $urut) {
    $opsi = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'terpopuler' => 'Terpopuler'];
    $html = '<select class="form-select form-select-sm sort" aria-label="Urutkan" onchange="location.href=this.value">';
    foreach ($opsi as $nilai => $label) {
        $p = $param; $p['urut'] = $nilai; $p['page'] = 1;
        $html .= '<option value="' . h(url_dengan($p)) . '"' . ($urut === $nilai ? ' selected' : '') . '>' . $label . '</option>';
    }
    return $html . '</select>';
}
function klausa_urut($urut) {
    if ($urut === 'terlama')    return "COALESCE(n.published_at, n.created_at) ASC, n.id ASC";
    if ($urut === 'terpopuler') return "n.views DESC, n.id DESC";
    return URUT_TERBARU;
}
function paginasi($total_halaman, $aktif, $param) {
    if ($total_halaman <= 1) {
        return '';
    }
    $tautan = function ($p, $isi, $kelas = '') use ($param) {
        $param['page'] = $p;
        return '<li class="page-item ' . $kelas . '"><a class="page-link" href="' . h(url_dengan($param)) . '">' . $isi . '</a></li>';
    };
    $html = '<nav aria-label="Halaman"><ul class="pagination justify-content-center">';
    $html .= $tautan(max(1, $aktif - 1), '&lsaquo;', $aktif <= 1 ? 'disabled' : '');
    for ($p = max(1, $aktif - 2); $p <= min($total_halaman, $aktif + 2); $p++) {
        $html .= $tautan($p, $p, $p === $aktif ? 'active' : '');
    }
    $html .= $tautan(min($total_halaman, $aktif + 1), '&rsaquo;', $aktif >= $total_halaman ? 'disabled' : '');
    return $html . '</ul></nav>';
}

// ---------- Rangka halaman: <head>, header, menu ----------
function kepala($judul, $aktif = '') {
    $kategori = daftar_kategori();
    $id_pengumuman = id_kategori_pengumuman();
    $info = $id_pengumuman
        ? q1("SELECT n.title, n.slug FROM news n WHERE n.status = 'published' AND n.category_id = ?
              ORDER BY COALESCE(n.published_at, n.created_at) DESC, n.id DESC LIMIT 1", 'i', [$id_pengumuman])
        : null;
    $tautan_pengumuman = $id_pengumuman ? url_kategori($id_pengumuman) : 'beranda.php';
    // Angka merah di ikon lonceng = jumlah pengumuman terbit dalam 7 hari terakhir
    $baru = $id_pengumuman
        ? (int) (q1("SELECT COUNT(*) AS n FROM news WHERE status = 'published' AND category_id = ?
                     AND COALESCE(published_at, created_at) >= (NOW() - INTERVAL 7 DAY)", 'i', [$id_pengumuman])['n'] ?? 0)
        : 0;
    // Menu "Berita" menyala saat halaman berita atau salah satu kategori (selain Pengumuman) dibuka
    $di_berita = $aktif === 'berita'
        || (strpos($aktif, 'kat') === 0 && (int) substr($aktif, 3) !== (int) $id_pengumuman);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($judul) ?> - TanwirNews</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="style-publik.css" rel="stylesheet">
</head>
<body>

<header>
  <div class="topbar"><div class="container-xl d-flex justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0"><a href="<?= h($tautan_pengumuman) ?>" class="tn-pill"><i class="bi bi-megaphone-fill"></i> Pengumuman</a>
      <?php if ($info): ?><a href="<?= h(url_detail($info)) ?>" class="tn-ann"><?= h($info['title']) ?></a>
      <?php else: ?><span class="tn-ann">Belum ada pengumuman</span><?php endif; ?></div>
    <div class="d-flex align-items-center gap-2 flex-shrink-0"><span class="tn-date"><i class="bi bi-calendar3"></i> <?= h(tgl_hari_ini()) ?></span></div>
  </div></div>
</header>

<!-- Navbar sticky: tetap terlihat saat halaman di-scroll -->
  <nav class="navtn" aria-label="Menu utama">
    <input type="checkbox" id="cari-toggle" class="cari-toggle" aria-hidden="true" tabindex="-1">
    <div class="container-xl nav-row">
      <a href="beranda.php" class="brand"><span class="brand-ico"><svg class="logo-mark" viewBox="0 0 40 48" aria-hidden="true"><path fill="currentColor" d="M20 0C24 12 38 18 38 31a18 17 0 0 1-36 0C2 22 9 17 12 11c1 6 3 8 6 9C15 12 17 5 20 0z"/><path class="logo-in" d="M20 22c5 6 9 9 9 14a9 9 0 0 1-18 0c0-5 4-8 9-14z"/></svg></span><span><b>Tanwir<em>News</em></b><small>Berita • Informasi • Inspirasi</small></span></a>
      <ul class="menu">
        <li class="home <?= $aktif === 'beranda' ? 'active' : '' ?>"><a href="beranda.php">Beranda</a></li>
        <li class="has-sub <?= $di_berita ? 'active' : '' ?>"><a href="berita.php">Berita <i class="bi bi-chevron-down"></i></a>
          <ul class="sub">
            <li><a href="berita.php">Semua Berita</a></li>
            <?php foreach ($kategori as $k): if ((int) $k['id'] === $id_pengumuman) { continue; } ?>
            <li><a href="<?= h(url_kategori($k['id'])) ?>"><?= h($k['name']) ?></a></li>
            <?php endforeach; ?>
          </ul></li>
        <li class="<?= $id_pengumuman && $aktif === 'kat' . $id_pengumuman ? 'active' : '' ?>"><a href="<?= h($tautan_pengumuman) ?>">Pengumuman</a></li>
        <li class="<?= $aktif === 'galeri' ? 'active' : '' ?>"><a href="galeri-foto.php">Galeri Foto</a></li>
        <li class="<?= $aktif === 'tentang' ? 'active' : '' ?>"><a href="tentang-kami.php">Tentang Kami</a></li>
      </ul>
      <div class="nav-tools">
        <label for="cari-toggle" class="icon-btn" title="Cari berita" aria-label="Cari berita"><i class="bi bi-search"></i></label>
        <a href="bookmark.php" class="icon-btn" title="Bookmark" aria-label="Bookmark"><i class="bi bi-bookmark-fill"></i></a>
        <span class="nav-div"></span>
        <label class="theme" title="Mode gelap / terang"><input type="checkbox" id="dark" aria-label="Mode gelap"><i class="bi bi-moon-fill moon"></i><i class="bi bi-sun-fill sun"></i></label>
        <a href="<?= h($tautan_pengumuman) ?>" class="icon-btn" title="Pengumuman terbaru" aria-label="Pengumuman terbaru"><i class="bi bi-bell-fill"></i><?php if ($baru > 0): ?><span class="badge-n"><?= $baru > 9 ? '9+' : $baru ?></span><?php endif; ?></a>
      </div>
    </div>
    <div class="search-pop"><div class="container-xl">
      <form class="search" action="pencarian.php"><i class="bi bi-search"></i><input type="search" name="q" placeholder="Cari berita di TanwirNews..." aria-label="Cari berita"><button aria-label="Cari">Cari</button></form>
    </div></div>
  </nav>
    <?php
}

function kaki($skrip = []) {
    $kategori = daftar_kategori();
    ?>
<footer>
  <div class="container-xl">
    <div class="row g-4 foot-main">
      <div class="col-lg-4">
        <a href="beranda.php" class="brand"><span class="brand-ico"><svg class="logo-mark" viewBox="0 0 40 48" aria-hidden="true"><path fill="currentColor" d="M20 0C24 12 38 18 38 31a18 17 0 0 1-36 0C2 22 9 17 12 11c1 6 3 8 6 9C15 12 17 5 20 0z"/><path class="logo-in" d="M20 22c5 6 9 9 9 14a9 9 0 0 1-18 0c0-5 4-8 9-14z"/></svg></span><span><b>Tanwir<em>News</em></b><small>Berita • Informasi • Inspirasi</small></span></a>
        <p class="foot-about">Media berita resmi Pondok Pesantren Tanwirus Sunnah, menyajikan informasi terkini dan inspiratif untuk seluruh santri, alumni, dan masyarakat.</p>
        <div class="social big"><a href="https://www.youtube.com/@ponpestanwirussunnah" target="_blank" aria-label="youtube"><i class="bi bi-youtube"></i></a><a href="https://www.instagram.com/ponpes_tanwirussunnah/" target="_blank" aria-label="instagram"><i class="bi bi-instagram"></i></a><a href="https://www.facebook.com/ponpes.tanwirussunnah.7" target="_blank" aria-label="facebook"><i class="bi bi-facebook"></i></a></div>
      </div>
      <div class="col-6 col-lg-2 offset-lg-1"><h3>Kategori</h3>
        <ul class="foot-list"><?php foreach ($kategori as $k): ?><li><a href="<?= h(url_kategori($k['id'])) ?>"><?= h($k['name']) ?></a></li><?php endforeach; ?><li><a href="galeri-foto.php">Galeri Foto</a></li></ul></div>
      <div class="col-6 col-lg-2"><h3>Layanan Kami</h3>
        <ul class="foot-list"><li><a href="tentang-kami.php">Tentang Kami</a></li><li><a href="pedoman-redaksi.php">Pedoman Redaksi</a></li><li><a href="kebijakan-privasi.php">Kebijakan Privasi</a></li><li><a href="hubungi-kami.php">Hubungi Kami</a></li></ul></div>
      <div class="col-lg-3"><h3>Pondok Pesantren</h3>
        <ul class="foot-contact">
          <li><i class="bi bi-geo-alt-fill"></i><span>Pondok Pesantren Tanwirussunnah Gowa, Jl. Hamzah dg tompo, dusun balang-balang, kel Borong loe kec. Bontomarannu, Kab Gowa, Sul-Sel</span></li>
          <li><i class="bi bi-envelope-fill"></i><span>redaksi@tanwirnews.com</span></li>
          <li><i class="bi bi-globe"></i><span>tanwirussunnah.sch.id</span></li>
        </ul></div>
    </div>
  </div>
  <div class="foot-bottom"><div class="container-xl d-flex flex-wrap justify-content-between gap-2">
    <small>© 2026 TanwirNews. Semua Hak Cipta Dilindungi.</small>
    <small>Bersama Membangun Generasi Berilmu dan Berakhlak Mulia <i class="bi bi-heart-fill"></i></small>
  </div></div>
</footer>

<script src="theme.js"></script>
    <?php foreach ($skrip as $s): ?><script src="<?= h($s) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
    <?php
}

// ---------- Bersihkan HTML isi berita dari editor admin (cegah XSS) ----------
function bersihkan_html($isi) {
    $isi = (string) $isi;
    if ($isi === strip_tags($isi)) {                   // teks biasa -> pertahankan paragraf
        return '<p>' . nl2br(h($isi)) . '</p>';
    }
    $boleh = '<p><br><b><strong><i><em><u><s><ul><ol><li><h2><h3><h4><h5><blockquote><a><img><figure><figcaption><table><thead><tbody><tr><th><td><span><div><hr><sup><sub>';
    $isi = strip_tags($isi, $boleh);
    if (!class_exists('DOMDocument')) {
        return $isi;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><div id="tn-akar">' . $isi . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    foreach ($xpath->query('//*[@*]') as $el) {
        $hapus = [];
        foreach ($el->attributes as $a) {
            $nama = strtolower($a->name);
            $nilai = strtolower(trim(preg_replace('/[\s\x00-\x1f]+/', '', $a->value)));
            if (strpos($nama, 'on') === 0 || $nama === 'style'
                || (($nama === 'href' || $nama === 'src') && (strpos($nilai, 'javascript:') === 0 || strpos($nilai, 'data:') === 0 && $nama === 'href'))) {
                $hapus[] = $a->name;
            }
        }
        foreach ($hapus as $nama) {
            $el->removeAttribute($nama);
        }
        if ($el->nodeName === 'a') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }
    $akar = $dom->getElementsByTagName('div')->item(0);
    $hasil = '';
    if ($akar) {
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }
    }
    return $hasil !== '' ? $hasil : $isi;
}
