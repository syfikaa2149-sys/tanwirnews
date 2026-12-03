<?php
// ============================================================
// logout.php
// Tugas: menghapus session (gelang) dengan benar, lalu kembali ke login
// ============================================================

require "includes/auth.php";   // pinjam penjaga pintu (session otomatis menyala)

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