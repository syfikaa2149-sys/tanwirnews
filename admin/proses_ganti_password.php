<?php
// ============================================================
// proses_ganti_password.php
// Tugas: mengganti password akun yang sedang login
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu

// --- 1. Hanya yang SUDAH LOGIN boleh ganti password ---
wajib_login();

// --- 2. Hanya boleh lewat tombol "Perbarui Password" (method POST) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: password.php");
    exit;
}

// --- 3. Periksa token CSRF (cap rahasia di formulir) ---
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['flash_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: password.php");
    exit;
}

// --- 4. Ambil isi formulir (password tidak di-trim, spasi bisa jadi bagian password) ---
$password_lama = isset($_POST['old_password'])     ? $_POST['old_password']     : '';
$password_baru = isset($_POST['new_password'])     ? $_POST['new_password']     : '';
$konfirmasi    = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

// --- 5. Validasi isian (satu per satu; berhenti di kesalahan pertama) ---
$error = '';
if ($password_lama === '' || $password_baru === '' || $konfirmasi === '') {
    $error = "Semua kolom wajib diisi.";                          // tidak boleh kosong
} elseif (strlen($password_baru) < 8) {
    $error = "Password baru minimal 8 karakter.";                 // minimal 8 karakter
} elseif ($password_baru !== $konfirmasi) {
    $error = "Konfirmasi password tidak sama dengan password baru.";  // harus sama
} elseif ($password_baru === $password_lama) {
    $error = "Password baru tidak boleh sama dengan password lama.";   // harus beda
}

// Kalau ada kesalahan: simpan pesan, kembali ke halaman form
if ($error !== '') {
    $_SESSION['flash_error'] = $error;
    header("Location: password.php");
    exit;
}

// --- 6. Ambil password (hash) yang tersimpan di database untuk akun yang sedang login ---
$user_id = $_SESSION['user_id'];   // nomor akun diambil dari session, BUKAN dari formulir

$sql  = "SELECT password FROM users WHERE id = ? LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);     // "i" = integer (angka)
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$user  = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($stmt);

// --- 7. Cocokkan password lama yang diketik dengan hash di database ---
if (!$user || !password_verify($password_lama, $user['password'])) {
    $_SESSION['flash_error'] = "Password lama salah.";
    header("Location: password.php");
    exit;
}

// --- 8. Acak password baru, lalu simpan ke database ---
$hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);   // diacak, tidak bisa dibaca

$sql_ubah  = "UPDATE users SET password = ? WHERE id = ?";
$stmt_ubah = mysqli_prepare($koneksi, $sql_ubah);
mysqli_stmt_bind_param($stmt_ubah, "si", $hash_baru, $user_id);   // "si" = string, integer
mysqli_stmt_execute($stmt_ubah);
mysqli_stmt_close($stmt_ubah);

// --- 9. Catat ke buku tamu (activity_logs): aksi 'ubah' ---
$sql_log  = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
             VALUES (?, 'ubah', 'users', ?, ?)";
$ket      = "Ganti password";
$stmt_log = mysqli_prepare($koneksi, $sql_log);
mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $user_id, $ket);
mysqli_stmt_execute($stmt_log);
mysqli_stmt_close($stmt_log);

// --- 10. Ganti nomor gelang (session) karena data keamanan baru saja berubah ---
session_regenerate_id(true);

// --- 11. Berhasil: simpan pesan sukses, kembali ke halaman form ---
$_SESSION['flash_sukses'] = "Password berhasil diperbarui.";
header("Location: password.php");
exit;