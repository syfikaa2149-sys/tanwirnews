<?php
// ============================================================
// proses-jadwal.php
// Tugas Backend 2: ubah status berita TERJADWAL
//   - tayangkan : terbitkan sekarang juga
//   - draftkan  : batalkan jadwal, kembalikan ke draft
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu (session + CSRF)

wajib_login();

// Halaman ini hanya menerima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: jadwal.php");
    exit;
}

// Alamat tujuan setelah selesai: kembali ke daftar dengan filter yang sama
$kembali = [];
if (isset($_POST['kategori']) && (int) $_POST['kategori'] > 0) {
    $kembali['kategori'] = (int) $_POST['kategori'];
}
if (isset($_POST['q']) && trim($_POST['q']) !== '') {
    $kembali['q'] = mb_substr(trim($_POST['q']), 0, 100);
}
if (isset($_POST['page']) && (int) $_POST['page'] > 1) {
    $kembali['page'] = (int) $_POST['page'];
}
$url_kembali = "jadwal.php" . ($kembali ? "?" . http_build_query($kembali) : "");

// 1. Periksa token CSRF
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['pesan_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: " . $url_kembali);
    exit;
}

// 2. Validasi aksi dan ID berita
$aksi    = isset($_POST['aksi']) ? trim($_POST['aksi']) : '';
$news_id = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;

if (!in_array($aksi, ['tayangkan', 'draftkan'], true)) {
    $_SESSION['pesan_error'] = "Aksi tidak dikenal.";
    header("Location: " . $url_kembali);
    exit;
}
if ($news_id <= 0) {
    $_SESSION['pesan_error'] = "ID berita tidak valid.";
    header("Location: " . $url_kembali);
    exit;
}

// Mencatat log (kegagalan log tidak boleh membatalkan proses utama)
function catat_log($koneksi, $user_id, $record_id, $keterangan) {
    try {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                                          VALUES (?, 'ubah', 'news', ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $user_id, $record_id, $keterangan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        error_log("proses-jadwal.php (log): " . $e->getMessage());
    }
}

try {
    // 3. Hanya berita yang MASIH berstatus terjadwal yang boleh diubah lewat halaman ini
    $stmt = mysqli_prepare($koneksi, "SELECT id, status FROM news WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $news_id);
    mysqli_stmt_execute($stmt);
    $berita = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$berita) {
        $_SESSION['pesan_error'] = "Berita tidak ditemukan.";
    } elseif ($berita['status'] !== 'scheduled') {
        $_SESSION['pesan_error'] = "Berita ini sudah tidak berstatus terjadwal (mungkin sudah tayang).";
    } else {
        $user_id = (int) $_SESSION['user_id'];

        if ($aksi === 'tayangkan') {
            $sekarang = date('Y-m-d H:i:s');
            $stmt = mysqli_prepare($koneksi, "UPDATE news SET status = 'published', published_at = ?
                                              WHERE id = ? AND status = 'scheduled'");
            mysqli_stmt_bind_param($stmt, "si", $sekarang, $news_id);
            $keterangan = "Berita #" . $news_id . " ditayangkan sekarang (dari jadwal)";
            $pesan = "Berita berhasil ditayangkan sekarang.";
        } else {
            $stmt = mysqli_prepare($koneksi, "UPDATE news SET status = 'draft', published_at = NULL
                                              WHERE id = ? AND status = 'scheduled'");
            mysqli_stmt_bind_param($stmt, "i", $news_id);
            $keterangan = "Jadwal berita #" . $news_id . " dibatalkan, kembali ke draft";
            $pesan = "Jadwal dibatalkan. Berita kembali menjadi draft.";
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        catat_log($koneksi, $user_id, $news_id, $keterangan);
        $_SESSION['pesan_sukses'] = $pesan;
    }
} catch (mysqli_sql_exception $e) {
    error_log("proses-jadwal.php: " . $e->getMessage());
    $_SESSION['pesan_error'] = "Terjadi kesalahan saat memproses jadwal. Silakan coba lagi.";
}

header("Location: " . $url_kembali);
exit;