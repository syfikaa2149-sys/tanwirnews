<?php
// ============================================================
// includes/config.php
// Tugas: membuka koneksi (pintu) ke database MySQL "tanwirnews"
// ============================================================

// --- 1. Data alamat "rumah" database (standar Laragon) ---
$db_host = "localhost";   // alamat server database (komputermu sendiri)
$db_user = "root";        // nama pengguna bawaan Laragon
$db_pass = "";            // password bawaan Laragon = kosong
$db_name = "tanwirnews";  // nama database yang kita pakai

// --- 2. Minta mysqli melaporkan error dengan jelas ---
// (supaya kalau salah, muncul pesan, bukan diam saja)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --- 3. Coba buka koneksi; kalau gagal, tangkap errornya ---
try {
    // mysqli_connect = "mengetuk pintu" database dengan alamat + kunci
    $koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

    // Atur bahasa/huruf agar karakter Indonesia & emoji tidak rusak
    mysqli_set_charset($koneksi, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    // Kalau gagal: tampilkan pesan SOPAN saja ke pengunjung.
    // Detail error asli (yang bisa membocorkan info) disimpan di log server.
    error_log("Koneksi database gagal: " . $e->getMessage());
    die("Maaf, sistem sedang bermasalah. Silakan coba beberapa saat lagi.");
}