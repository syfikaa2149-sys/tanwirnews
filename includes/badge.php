<?php
// ============================================================
// includes/badge.php
// Tugas: menghitung komentar yang MENUNGGU moderasi.
// Dipakai semua halaman admin untuk badge di sidebar & lonceng,
// supaya angkanya selalu sama (hitungnya hanya di satu tempat).
// ============================================================

function hitung_komentar_menunggu($koneksi) {
    $hasil = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM comments WHERE status = 'menunggu'");
    $row = mysqli_fetch_assoc($hasil);
    return (int) $row['total'];
}