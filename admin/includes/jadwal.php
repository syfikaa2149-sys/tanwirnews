<?php
// ============================================================
// includes/jadwal.php
// Tugas: menayangkan berita TERJADWAL yang waktunya sudah tiba.
//
// Cara kerja: tidak memakai cron. Fungsi ini dipanggil setiap kali halaman
// admin Jadwal dibuka (dan nanti juga di halaman publik), lalu mengubah
// status 'scheduled' -> 'published' untuk berita yang published_at-nya
// sudah lewat. Perbandingan waktu dilakukan di PHP (bukan NOW() MySQL)
// supaya memakai zona waktu yang sama dengan waktu yang diketik admin.
// ============================================================

function tayangkan_berita_terjadwal($koneksi) {
    $sekarang = date('Y-m-d H:i:s');
    $stmt = mysqli_prepare($koneksi, "UPDATE news
                                      SET status = 'published'
                                      WHERE status = 'scheduled'
                                        AND published_at IS NOT NULL
                                        AND published_at <= ?");
    mysqli_stmt_bind_param($stmt, "s", $sekarang);
    mysqli_stmt_execute($stmt);
    $jumlah = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return (int) $jumlah;
}