<?php
// ============================================================
// detail-berita.php?slug=...  -  Halaman satu berita lengkap
// - hanya berita 'published' yang bisa dibuka
// - menambah jumlah dibaca (news.views) dan mencatat kunjungan (tabel visits)
// - menampilkan komentar yang sudah 'disetujui' admin + form komentar baru ('menunggu')
// ============================================================
require_once __DIR__ . '/fungsi-publik.php';

$slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$isi_kolom = kolom_isi();
$sql_isi = $isi_kolom ? ", n.`$isi_kolom` AS isi" : ", '' AS isi";
$b = $slug !== ''
    ? q1("SELECT n.id, n.title, n.slug, n.image, n.views, n.published_at, n.created_at, n.category_id,
                 c.name AS kategori $sql_isi " . DARI_TAYANG . " AND n.slug = ? LIMIT 1", 's', [$slug])
    : null;

if (!$b) {                                             // tidak ada / belum terbit / sudah dihapus admin
    http_response_code(404);
    kepala('Berita tidak ditemukan');
    echo '<main class="container-xl"><div class="page-hero"><span class="hero-icon"><i class="bi bi-exclamation-triangle-fill"></i></span><div><h1>Berita tidak ditemukan</h1><p>Berita yang Anda cari tidak tersedia atau sudah dihapus.</p></div></div>'
       . '<p><a class="btn-red" href="berita.php">Lihat semua berita <i class="bi bi-arrow-right"></i></a></p></main>';
    kaki();
    exit;
}
$id = (int) $b['id'];

// ---------- Kirim komentar (POST) ----------
if (empty($_SESSION['tn_csrf'])) {
    $_SESSION['tn_csrf'] = bin2hex(random_bytes(16));
}
$pesan_komentar = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim(preg_replace('/\s+/u', ' ', isset($_POST['nama']) ? (string) $_POST['nama'] : ''));
    $teks = trim(isset($_POST['isi']) ? (string) $_POST['isi'] : '');
    $token_ok = isset($_POST['csrf']) && hash_equals($_SESSION['tn_csrf'], (string) $_POST['csrf']);
    $terakhir = isset($_SESSION['tn_komentar_waktu']) ? (int) $_SESSION['tn_komentar_waktu'] : 0;

    if (!empty($_POST['website'])) {                   // kolom jebakan bot: diam-diam abaikan
        $status = 'ok';
    } elseif (!$token_ok) {
        $status = 'gagal';
    } elseif (mb_strlen($nama) < 2 || mb_strlen($nama) > 60 || mb_strlen($teks) < 3 || mb_strlen($teks) > 1000) {
        $status = 'invalid';
    } elseif (time() - $terakhir < 20) {
        $status = 'cepat';
    } else {
        $ok = jalankan("INSERT INTO comments (news_id, nama, isi, status, created_at) VALUES (?, ?, ?, 'menunggu', ?)",
                       'isss', [$id, $nama, $teks, date('Y-m-d H:i:s')]);
        if ($ok) {
            $_SESSION['tn_komentar_waktu'] = time();
        }
        $status = $ok ? 'ok' : 'gagal';
    }
    header('Location: detail-berita.php?slug=' . urlencode($slug) . '&komentar=' . $status . '#komentar');
    exit;
}
if (isset($_GET['komentar'])) {
    $teks_pesan = [
        'ok'      => ['success', 'Terima kasih! Komentar Anda akan tampil setelah disetujui admin.'],
        'invalid' => ['warning', 'Nama minimal 2 huruf dan komentar minimal 3 huruf (maksimal 1000).'],
        'cepat'   => ['warning', 'Mohon tunggu sebentar sebelum mengirim komentar lagi.'],
        'gagal'   => ['danger',  'Komentar belum bisa dikirim. Silakan coba lagi.'],
    ];
    if (isset($teks_pesan[$_GET['komentar']])) {
        $pesan_komentar = $teks_pesan[$_GET['komentar']];
    }
}

// ---------- Hitung dibaca & kunjungan (sekali per sesi per berita) ----------
if (empty($_SESSION['tn_dilihat'][$id])) {
    $_SESSION['tn_dilihat'][$id] = time();
    jalankan("UPDATE news SET views = views + 1 WHERE id = ?", 'i', [$id]);
    jalankan("INSERT INTO visits (news_id, visited_at) VALUES (?, ?)", 'is', [$id, date('Y-m-d H:i:s')]);
    $b['views'] = (int) $b['views'] + 1;
}

// ---------- Komentar disetujui & berita terkait ----------
$komentar = q("SELECT nama, isi, created_at FROM comments WHERE news_id = ? AND status = 'disetujui'
               ORDER BY created_at DESC LIMIT 50", 'i', [$id]);
$terkait  = q("SELECT " . kolom_berita() . " " . DARI_TAYANG . " AND n.category_id = ? AND n.id <> ?
               ORDER BY " . URUT_TERBARU . " LIMIT 3", 'ii', [(int) $b['category_id'], $id]);

$skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$url_lengkap = $skema . '://' . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '?') . '?slug=' . urlencode($b['slug']);
$u = urlencode($url_lengkap);
$waktu = waktu_berita($b);

kepala($b['title'], $b['category_id'] ? 'kat' . $b['category_id'] : '');
?>

<main class="container-xl">
<div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><a href="berita.php">Berita</a><i class="bi bi-chevron-right"></i><a href="<?= h(url_kategori($b['category_id'])) ?>"><?= h($b['kategori']) ?></a></div>
<div class="row g-4"><article class="col-lg-9 detail">
  <a href="<?= h(url_kategori($b['category_id'])) ?>" class="badge-red"><i class="bi <?= h(ikon_kategori($b['kategori'])) ?>"></i> <?= h($b['kategori']) ?></a>
  <h1><?= h($b['title']) ?></h1>
  <div class="detail-meta"><div class="meta"><i class="bi bi-calendar3"></i><span><?= h(tgl_pendek($waktu)) ?></span><i class="bi bi-eye"></i><span><?= number_format((int) $b['views'], 0, ',', '.') ?> dibaca</span><i class="bi bi-clock"></i><span><?= h(date('H:i', strtotime($waktu))) ?> WITA</span></div>
    <div class="share"><button type="button" class="btn-line btn-sm" data-bm-toggle="<?= h($b['slug']) ?>"><i class="bi bi-bookmark"></i> <span>Simpan</span></button><span class="sep dark"></span><span>Bagikan :</span>
      <a class="wa" href="https://wa.me/?text=<?= $u ?>" target="_blank" rel="noopener" aria-label="Bagikan ke WhatsApp"><i class="bi bi-whatsapp"></i></a>
      <a class="fb" href="https://www.facebook.com/sharer/sharer.php?u=<?= $u ?>" target="_blank" rel="noopener" aria-label="Bagikan ke Facebook"><i class="bi bi-facebook"></i></a>
      <a class="tx" href="https://twitter.com/intent/tweet?url=<?= $u ?>" target="_blank" rel="noopener" aria-label="Bagikan ke X"><i class="bi bi-twitter-x"></i></a>
      <details class="copy"><summary aria-label="Tautan berita"><i class="bi bi-link-45deg"></i></summary><div><label for="url">Salin tautan berita:</label><input id="url" class="form-control form-control-sm" readonly value="<?= h($url_lengkap) ?>"></div></details></div></div>

  <?php if (!empty($b['image'])): ?><figure><?= kotak_gambar($b['image'], 'wide') ?></figure><?php endif; ?>
  <div class="isi"><?= bersihkan_html($b['isi']) ?></div>

  <section id="komentar" class="komentar">
    <h2><i class="bi bi-chat-dots-fill"></i> Komentar (<?= count($komentar) ?>)</h2>
    <?php if ($pesan_komentar): ?><div class="alert alert-<?= h($pesan_komentar[0]) ?> py-2"><?= h($pesan_komentar[1]) ?></div><?php endif; ?>
    <form method="post" action="detail-berita.php?slug=<?= h(urlencode($b['slug'])) ?>#komentar" class="komentar-form">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['tn_csrf']) ?>">
      <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
      <input type="text" name="nama" class="form-control form-control-sm" placeholder="Nama Anda" maxlength="60" required>
      <textarea name="isi" class="form-control form-control-sm" rows="3" placeholder="Tulis komentar..." maxlength="1000" required></textarea>
      <button type="submit" class="btn-red"><i class="bi bi-send-fill"></i> Kirim Komentar</button>
    </form>
    <?php if (!$komentar): ?><p class="text-muted small mt-3">Belum ada komentar. Jadilah yang pertama!</p><?php endif; ?>
    <?php foreach ($komentar as $k): ?>
    <div class="komentar-item"><b><?= h($k['nama']) ?></b><small><?= h(tgl_pendek($k['created_at'])) ?></small><p><?= nl2br(h($k['isi'])) ?></p></div>
    <?php endforeach; ?>
  </section>

  <?php if ($terkait): ?>
  <section class="mt-4"><h2 class="h5 fw-bold mb-2">Berita Terkait</h2><div class="row g-2">
    <?php foreach ($terkait as $t): ?>
    <div class="col-12 col-md-4"><a href="<?= h(url_detail($t)) ?>" class="card-news">
      <?= kotak_gambar($t['image']) ?>
      <span class="badge-red"><?= h($t['kategori']) ?></span>
      <div class="p-2"><span class="js-judul"><?= h($t['title']) ?></span><?= baris_meta($t) ?></div>
    </a></div>
    <?php endforeach; ?>
  </div></section>
  <?php endif; ?>
</article>

<aside class="col-lg-3 sticky-side"><?php box_populer(5); box_kategori(); ?></aside>
</div>
</main>

<?php kaki(['bookmark.js']); ?>
