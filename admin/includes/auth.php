<?php
// ============================================================
// includes/auth.php
// Tugas: "penjaga pintu" -> session, cek login, cek admin, token CSRF
// ============================================================

// ------------------------------------------------------------
// FUNGSI 1: mulai_session()
// Memulai session (membagikan "gelang") kalau belum dimulai
// ------------------------------------------------------------
function mulai_session() {
    // Cek dulu: kalau session BELUM berjalan, baru kita jalankan
    if (session_status() === PHP_SESSION_NONE) {
        // Atur "aturan gelang" sebelum dibagikan
        session_set_cookie_params([
            'httponly' => true,    // gelang tidak bisa dipegang/dicuri oleh JavaScript
            'samesite' => 'Lax'    // gelang tidak ikut terkirim dari situs lain yang mencurigakan
        ]);
        session_start();           // mulai session = bagikan gelang ke pengunjung
    }
}

// ------------------------------------------------------------
// FUNGSI 2: sudah_login()
// Mengembalikan true kalau pengunjung sudah punya "gelang" login
// ------------------------------------------------------------
function sudah_login() {
    // isset = "apakah ada?" -> user_id baru disimpan setelah login berhasil
    return isset($_SESSION['user_id']);
}

// ------------------------------------------------------------
// FUNGSI 3: adalah_admin()
// Mengembalikan true kalau yang login punya "gelang emas" (role admin)
// ------------------------------------------------------------
function adalah_admin() {
    // harus sudah login DAN role-nya persis 'admin'
    return sudah_login() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// ------------------------------------------------------------
// FUNGSI 4: wajib_login()
// Dipasang di atas halaman admin. Belum login -> diusir ke login.php
// ------------------------------------------------------------
function wajib_login() {
    // Supaya tombol "Back" browser tidak menampilkan halaman admin lama setelah logout
    header("Cache-Control: no-store, no-cache, must-revalidate");

    if (!sudah_login()) {                 // kalau BELUM login...
        header("Location: login.php");    // ...arahkan ke halaman login
        exit;                             // WAJIB: hentikan PHP di sini, jangan lanjut baca kode di bawahnya
    }
}

// ------------------------------------------------------------
// FUNGSI 5: wajib_admin()
// Untuk halaman khusus admin (misal: tambah admin baru)
// ------------------------------------------------------------
function wajib_admin() {
    wajib_login();                        // pertama: harus login dulu
    if (!adalah_admin()) {                // kedua: kalau login tapi BUKAN admin...
        http_response_code(403);          // kode 403 = "Dilarang masuk"
        die("Akses ditolak. Halaman ini khusus admin.");
    }
}

// ------------------------------------------------------------
// FUNGSI 6: buat_csrf_token()
// Membuat "cap rahasia" untuk ditempel di formulir
// ------------------------------------------------------------
function buat_csrf_token() {
    // Kalau belum punya token di session, buat yang baru
    if (!isset($_SESSION['csrf_token'])) {
        // random_bytes = angka acak yang tidak bisa ditebak, bin2hex = ubah jadi huruf/angka
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];       // kembalikan token untuk dipasang di form
}

// ------------------------------------------------------------
// FUNGSI 7: cek_csrf_token($token_dari_form)
// Mencocokkan cap di formulir dengan cap yang disimpan server
// ------------------------------------------------------------
function cek_csrf_token($token_dari_form) {
    // Kalau server tidak punya token sama sekali, langsung tolak
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    // hash_equals = pembanding aman: true kalau KEDUA token sama persis
    return hash_equals($_SESSION['csrf_token'], (string) $token_dari_form);
}

// ------------------------------------------------------------
// Otomatis jalankan session begitu file ini di-require
// ------------------------------------------------------------
mulai_session();