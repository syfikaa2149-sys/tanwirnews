<?php
// ============================================================
// buat_admin.php  --  FILE SEMENTARA! HAPUS SETELAH DIPAKAI!
// Tugas: memasang password untuk akun 'admin' di database
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)

// >>> GANTI tulisan di dalam tanda kutip dengan password pilihanmu (minimal 8 karakter)
$password_asli = "tanwirnews2026";

if ($password_asli === "ISI_PASSWORD_PILIHANMU" || strlen($password_asli) < 8) {
    die("Ganti dulu password di baris \$password_asli (minimal 8 karakter), lalu muat ulang halaman ini.");
}

// Acak password (jadi hash)
$hash = password_hash($password_asli, PASSWORD_DEFAULT);

// Pasang hash itu ke akun 'admin' di database
$sql  = "UPDATE users SET password = ? WHERE username = 'admin1'";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "s", $hash);
mysqli_stmt_execute($stmt);
$jumlah = mysqli_stmt_affected_rows($stmt);   // berapa baris yang berubah
mysqli_stmt_close($stmt);

// Tampilkan hasilnya
if ($jumlah === 1) {
    echo "BERHASIL! Password akun admin sudah dipasang. Sekarang HAPUS file buat_admin.php.";
} else {
    echo "GAGAL: akun 'admin' tidak ditemukan. Cek apakah database ISI_PASSWORD_PILIHANMU sudah diimpor.";
}