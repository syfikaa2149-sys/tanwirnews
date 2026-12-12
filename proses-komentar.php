<?php
// ============================================================
// proses-komentar.php
// Tugas Backend 2: Moderasi komentar (setujui / tolak / hapus)
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu (session + CSRF)

// Hanya admin/pengelola yang sudah login yang boleh memoderasi
wajib_login();

// Halaman ini hanya menerima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: komentar.php");
    exit;
}

// ------------------------------------------------------------
// Alamat tujuan setelah selesai: kembali ke daftar dengan filter yang sama
// ------------------------------------------------------------
$status_valid = ['menunggu', 'disetujui', 'ditolak'];
$kembali = [];
if (isset($_POST['status']) && in_array($_POST['status'], $status_valid, true)) {
    $kembali['status'] = $_POST['status'];
}
if (isset($_POST['page']) && (int) $_POST['page'] > 1) {
    $kembali['page'] = (int) $_POST['page'];
}
if (isset($_POST['q']) && trim($_POST['q']) !== '') {
    $kembali['q'] = mb_substr(trim($_POST['q']), 0, 100);
}
$url_kembali = "komentar.php" . ($kembali ? "?" . http_build_query($kembali) : "");

// ------------------------------------------------------------
// 1. Periksa token CSRF
// ------------------------------------------------------------
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['pesan_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: " . $url_kembali);
    exit;
}

// ------------------------------------------------------------
// 2. Validasi aksi dan ID komentar
// ------------------------------------------------------------
$aksi       = isset($_POST['aksi']) ? trim($_POST['aksi']) : '';
$comment_id = isset($_POST['comment_id']) ? (int) $_POST['comment_id'] : 0;

if (!in_array($aksi, ['setujui', 'tolak', 'hapus'], true)) {
    $_SESSION['pesan_error'] = "Aksi moderasi tidak dikenal.";
    header("Location: " . $url_kembali);
    exit;
}
if ($comment_id <= 0) {
    $_SESSION['pesan_error'] = "ID komentar tidak valid.";
    header("Location: " . $url_kembali);
    exit;
}

// Fungsi kecil untuk mencatat log aktivitas (kegagalan log tidak boleh membatalkan moderasi)
function catat_log($koneksi, $user_id, $aksi, $record_id, $keterangan) {
    try {
        $sql = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                VALUES (?, ?, 'comments', ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "isis", $user_id, $aksi, $record_id, $keterangan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        error_log("proses-komentar.php (log): " . $e->getMessage());
    }
}

try {
    // --------------------------------------------------------
    // 3. Pastikan komentarnya ada, ambil status sekarang
    // --------------------------------------------------------
    $stmt = mysqli_prepare($koneksi, "SELECT id, status FROM comments WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $comment_id);
    mysqli_stmt_execute($stmt);
    $komentar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$komentar) {
        $_SESSION['pesan_error'] = "Komentar tidak ditemukan (mungkin sudah dihapus).";
        header("Location: " . $url_kembali);
        exit;
    }

    $user_id = (int) $_SESSION['user_id'];

    // --------------------------------------------------------
    // 4a. HAPUS komentar
    // --------------------------------------------------------
    if ($aksi === 'hapus') {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM comments WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $comment_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        catat_log($koneksi, $user_id, 'hapus', $comment_id, "Hapus komentar #" . $comment_id);
        $_SESSION['pesan_sukses'] = "Komentar berhasil dihapus.";
        header("Location: " . $url_kembali);
        exit;
    }

    // --------------------------------------------------------
    // 4b. SETUJUI / TOLAK komentar
    // --------------------------------------------------------
    $status_baru = ($aksi === 'setujui') ? 'disetujui' : 'ditolak';

    if ($komentar['status'] === $status_baru) {
        $_SESSION['pesan_error'] = "Komentar ini sudah berstatus " . $status_baru . ".";
        header("Location: " . $url_kembali);
        exit;
    }

    // Simpan siapa yang memoderasi dan kapan
    $stmt = mysqli_prepare($koneksi, "UPDATE comments
                                      SET status = ?, moderated_by = ?, moderated_at = NOW()
                                      WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "sii", $status_baru, $user_id, $comment_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    catat_log($koneksi, $user_id, 'ubah', $comment_id, "Komentar #" . $comment_id . " menjadi " . $status_baru);
    $_SESSION['pesan_sukses'] = ($aksi === 'setujui')
        ? "Komentar disetujui dan akan tampil di halaman berita."
        : "Komentar ditolak dan tidak akan tampil di halaman berita.";

} catch (mysqli_sql_exception $e) {
    error_log("proses-komentar.php: " . $e->getMessage());
    $_SESSION['pesan_error'] = "Terjadi kesalahan saat memproses komentar. Silakan coba lagi.";
}

header("Location: " . $url_kembali);
exit;