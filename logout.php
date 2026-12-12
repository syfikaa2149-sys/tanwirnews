<?php
// ============================================================
// logout.php
// Tugas: menghapus session (gelang) dengan benar, lalu kembali ke login
// ============================================================

require "includes/config.php"; // pinjam kunci database ($koneksi) untuk mencatat log
require "includes/auth.php";   // pinjam penjaga pintu (session otomatis menyala)

// --- 0. Catat dulu aktivitas logout SEBELUM session dihapus ---
// (setelah session dihancurkan, kita lupa siapa yang sedang keluar)
if (sudah_login()) {
    $user_id = (int) $_SESSION['user_id'];
    try {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                                          VALUES (?, 'logout', 'users', ?, 'Logout')");
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        // Gagal mencatat log tidak boleh menghalangi pengguna untuk keluar
        error_log("logout.php: " . $e->getMessage());
    }
}

// --- 1. Kosongkan isi "buku catatan" (user_id, role, token, dll.) ---
$_SESSION = array();

// --- 2. Gunting "gelang" di browser (hapus cookie PHPSESSID) ---
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();   // ambil aturan cookie yang dulu dipakai
    setcookie(
        session_name(),    // nama cookie gelang (PHPSESSID)
        '',                // isinya dikosongkan
        time() - 42000,    // waktu kedaluwarsa di MASA LALU = cookie langsung hangus
        $p['path'],
        $p['domain'],
        $p['secure'],
        $p['httponly']
    );
}

// --- 3. Hancurkan "buku catatan" di server ---
session_destroy();

// --- 4. Antar kembali ke loket login ---
header("Location: login.php");
exit;   // hentikan PHP