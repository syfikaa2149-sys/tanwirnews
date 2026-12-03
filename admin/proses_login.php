<?php
// ============================================================
// proses_login.php
// Tugas: memeriksa username + password, lalu memasang "gelang" (session)
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu (session + CSRF)

// --- 1. Halaman ini hanya boleh dibuka lewat tombol "Masuk" (method POST) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");   // kalau orang iseng mengetik alamat langsung, kembalikan
    exit;                            // hentikan PHP
}

// --- 2. Periksa token CSRF (cap rahasia di formulir) ---
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['pesan_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: login.php");
    exit;
}

// --- 3. Ambil isi formulir ---
// trim() = buang spasi di awal/akhir. Password TIDAK di-trim, karena spasi bisa jadi bagian password.
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// --- 4. Validasi: tidak boleh kosong ---
if ($username === '' || $password === '') {
    $_SESSION['pesan_error'] = "Username dan password wajib diisi.";
    header("Location: login.php");
    exit;
}

// --- 5. Cari pengguna di database (PREPARED STATEMENT) ---
// Tanda tanya (?) = "tempat kosong" yang akan diisi nanti dengan aman.
// Hanya akun berstatus 'aktif' yang dicari.
$sql  = "SELECT id, username, password, nama_lengkap, role
         FROM users
         WHERE username = ? AND status = 'aktif'
         LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);            // 1) siapkan "resep" dulu
mysqli_stmt_bind_param($stmt, "s", $username);     // 2) isi tempat kosong: "s" = string (teks)
mysqli_stmt_execute($stmt);                        // 3) jalankan
$hasil = mysqli_stmt_get_result($stmt);            // 4) ambil hasilnya
$user  = mysqli_fetch_assoc($hasil);               // 5) jadikan array; kalau tidak ada = null
mysqli_stmt_close($stmt);                          // tutup "resep"

// --- 6. Cocokkan password ---
// $user ada (username ditemukan & aktif) DAN password cocok dengan hash di database
if ($user && password_verify($password, $user['password'])) {

    // ---- LOGIN BERHASIL ----

    // Ganti nomor gelang lama dengan yang baru (true = hapus yang lama)
    session_regenerate_id(true);

    // Tulis data penting ke "buku catatan" (session)
    $_SESSION['user_id']      = $user['id'];
    $_SESSION['username']     = $user['username'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['role']         = $user['role'];

    // Catat ke buku tamu (activity_logs): siapa yang login
    $sql_log  = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                 VALUES (?, 'login', 'users', ?, ?)";
    $ket      = "Login berhasil";
    $stmt_log = mysqli_prepare($koneksi, $sql_log);
    // "iis" = integer, integer, string (urut sesuai tanda tanya)
    mysqli_stmt_bind_param($stmt_log, "iis", $user['id'], $user['id'], $ket);
    mysqli_stmt_execute($stmt_log);
    mysqli_stmt_close($stmt_log);

    // Hapus pesan error lama (kalau ada), lalu masuk ke dashboard
    unset($_SESSION['pesan_error']);
    header("Location: index.php");
    exit;

} else {

    // ---- LOGIN GAGAL ----
    // Pesan SAMA untuk semua kasus: username tidak ada / password salah / akun nonaktif.
    // Jadi penyerang tidak bisa tahu mana yang benar.
    $_SESSION['pesan_error'] = "Username atau password salah.";
    header("Location: login.php");
    exit;
}