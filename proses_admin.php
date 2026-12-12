<?php
// ============================================================
// proses_admin.php
// Tugas: menambah akun ADMIN baru (hanya boleh oleh admin yang sedang login)
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu

// --- 1. Hanya ADMIN yang sudah login yang boleh masuk ---
// Belum login -> diusir ke login.php. Login tapi bukan admin -> "Akses ditolak" (403).
wajib_admin();

// --- 2. Hanya boleh lewat tombol "Simpan Akun" (method POST) ---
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

// --- 4. Ambil isi formulir ---
// trim() membuang spasi nyasar; password TIDAK di-trim.
$nama_lengkap = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
$username     = isset($_POST['username'])  ? trim($_POST['username'])  : '';
$password     = isset($_POST['password'])  ? $_POST['password']        : '';
$email        = isset($_POST['email'])     ? trim($_POST['email'])     : '';  // OPSIONAL (bisa tidak ada)

// --- 5. Validasi isian (satu per satu; berhenti di kesalahan pertama) ---
$error = '';
if ($nama_lengkap === '' || $username === '' || $password === '') {
    $error = "Nama lengkap, username, dan password wajib diisi.";        // tidak boleh kosong
} elseif (strlen($nama_lengkap) > 100) {
    $error = "Nama lengkap maksimal 100 karakter.";                      // sesuai batas kolom database
} elseif (strlen($username) < 4) {
    $error = "Username minimal 4 karakter.";                             // minimal 4 karakter
} elseif (strlen($username) > 50) {
    $error = "Username maksimal 50 karakter.";                           // sesuai batas kolom database
} elseif (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
    $error = "Username hanya boleh berisi huruf, angka, dan garis bawah (_).";  // tanpa spasi/simbol aneh
} elseif (strlen($password) < 8) {
    $error = "Password minimal 8 karakter.";                             // minimal 8 karakter
} elseif ($email !== '' && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $error = "Format email tidak valid.";                                // hanya diperiksa kalau email DIISI
}

// Kalau ada kesalahan: simpan pesan, kembali ke halaman form
if ($error !== '') {
    $_SESSION['flash_error'] = $error;
    header("Location: password.php");
    exit;
}

// --- 6. PILIHAN C: email asli kalau ada, kalau kosong dibuat otomatis ---
if ($email === '') {
    $email = strtolower($username) . "@tanwirnews.local";   // contoh: budi123@tanwirnews.local
}

// --- 7. Cek apakah username atau email SUDAH DIPAKAI (PREPARED STATEMENT) ---
$sql  = "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "ss", $username, $email);   // "ss" = dua string
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$sudah_ada = mysqli_fetch_assoc($hasil);                  // ada baris = sudah dipakai; null = aman
mysqli_stmt_close($stmt);

if ($sudah_ada) {
    $_SESSION['flash_error'] = "Username atau email sudah dipakai.";
    header("Location: password.php");
    exit;
}

// --- 8. Acak password, lalu simpan akun baru ---
$hash = password_hash($password, PASSWORD_DEFAULT);       // diacak, tidak bisa dibaca

// role dan status DITULIS LANGSUNG di query ('admin', 'aktif'), tidak diambil dari formulir
$sql_tambah  = "INSERT INTO users (username, email, password, nama_lengkap, role, status)
                VALUES (?, ?, ?, ?, 'admin', 'aktif')";
$stmt_tambah = mysqli_prepare($koneksi, $sql_tambah);
// "ssss" = empat string, urutan sama dengan tanda tanya
mysqli_stmt_bind_param($stmt_tambah, "ssss", $username, $email, $hash, $nama_lengkap);
mysqli_stmt_execute($stmt_tambah);
$id_baru = mysqli_insert_id($koneksi);                    // nomor (id) akun yang BARU dibuat
mysqli_stmt_close($stmt_tambah);

// --- 9. Catat ke buku tamu (activity_logs): aksi 'tambah' ---
$id_admin = $_SESSION['user_id'];                         // admin yang sedang menambah
$sql_log  = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
             VALUES (?, 'tambah', 'users', ?, ?)";
$ket      = "Tambah akun admin: " . $username;
$stmt_log = mysqli_prepare($koneksi, $sql_log);
mysqli_stmt_bind_param($stmt_log, "iis", $id_admin, $id_baru, $ket);   // integer, integer, string
mysqli_stmt_execute($stmt_log);
mysqli_stmt_close($stmt_log);

// --- 10. Berhasil: simpan pesan sukses, kembali ke halaman form ---
$_SESSION['flash_sukses'] = "Akun admin baru berhasil ditambahkan.";
header("Location: password.php");
exit;