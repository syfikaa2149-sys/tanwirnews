<?php
// ============================================================
// proses_kategori.php
// Tugas Backend 2: Tambah / Ubah / Hapus kategori berita
// ============================================================

require "includes/config.php";
require "includes/auth.php";

wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kategori.php");
    exit;
}

// 1. Periksa token CSRF
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['pesan_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: kategori.php");
    exit;
}

// 2. Tentukan aksi
$aksi = isset($_POST['aksi']) ? trim($_POST['aksi']) : 'simpan';

// ============================================================
// AKSI HAPUS KATEGORI
// ============================================================
if ($aksi === 'hapus') {
    $category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;

    if ($category_id <= 0) {
        $_SESSION['pesan_error'] = "ID kategori tidak valid.";
        header("Location: kategori.php");
        exit;
    }

    // Cek apakah kategori masih dipakai berita
    $sql_cek = "SELECT COUNT(*) AS total FROM news WHERE category_id = ?";
    $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
    mysqli_stmt_bind_param($stmt_cek, "i", $category_id);
    mysqli_stmt_execute($stmt_cek);
    $hasil_cek = mysqli_stmt_get_result($stmt_cek);
    $row_cek = mysqli_fetch_assoc($hasil_cek);
    mysqli_stmt_close($stmt_cek);

    if ($row_cek && (int) $row_cek['total'] > 0) {
        $_SESSION['pesan_error'] = "Kategori tidak bisa dihapus karena masih digunakan oleh " . $row_cek['total'] . " berita.";
        header("Location: kategori.php");
        exit;
    }

    // Ambil nama untuk log
    $sql_nama = "SELECT name FROM categories WHERE id = ? LIMIT 1";
    $stmt_nama = mysqli_prepare($koneksi, $sql_nama);
    mysqli_stmt_bind_param($stmt_nama, "i", $category_id);
    mysqli_stmt_execute($stmt_nama);
    $hasil_nama = mysqli_stmt_get_result($stmt_nama);
    $row_nama = mysqli_fetch_assoc($hasil_nama);
    mysqli_stmt_close($stmt_nama);

    if (!$row_nama) {
        $_SESSION['pesan_error'] = "Kategori tidak ditemukan.";
        header("Location: kategori.php");
        exit;
    }

    $sql_del = "DELETE FROM categories WHERE id = ?";
    $stmt_del = mysqli_prepare($koneksi, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "i", $category_id);
    $berhasil = mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);

    if ($berhasil) {
        $user_id = (int) $_SESSION['user_id'];
        $ket = "Hapus kategori: " . $row_nama['name'];
        $sql_log = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                    VALUES (?, 'hapus', 'categories', ?, ?)";
        $stmt_log = mysqli_prepare($koneksi, $sql_log);
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $category_id, $ket);
        mysqli_stmt_execute($stmt_log);
        mysqli_stmt_close($stmt_log);

        $_SESSION['pesan_sukses'] = "Kategori berhasil dihapus.";
    } else {
        $_SESSION['pesan_error'] = "Gagal menghapus kategori.";
    }

    header("Location: kategori.php");
    exit;
}

// ============================================================
// AKSI SIMPAN (TAMBAH / UBAH)
// ============================================================

$category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
$name        = isset($_POST['name']) ? trim($_POST['name']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

$errors = [];

if ($name === '') {
    $errors[] = "Nama kategori wajib diisi.";
} elseif (mb_strlen($name) > 80) {
    $errors[] = "Nama kategori maksimal 80 karakter.";
}

if (mb_strlen($description) > 255) {
    $errors[] = "Deskripsi maksimal 255 karakter.";
}

// Buat slug dari nama
$slug = strtolower($name);
$slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
$slug = preg_replace('/[\s-]+/', '-', trim($slug));
$slug = substr($slug, 0, 100);

if ($slug === '') {
    $errors[] = "Nama kategori menghasilkan slug yang tidak valid.";
}

// Cek unik
$sql_unik = "SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id != ? LIMIT 1";
$stmt_unik = mysqli_prepare($koneksi, $sql_unik);
mysqli_stmt_bind_param($stmt_unik, "ssi", $name, $slug, $category_id);
mysqli_stmt_execute($stmt_unik);
$hasil_unik = mysqli_stmt_get_result($stmt_unik);
if (mysqli_fetch_assoc($hasil_unik)) {
    $errors[] = "Nama atau slug kategori sudah digunakan.";
}
mysqli_stmt_close($stmt_unik);

if (!empty($errors)) {
    $_SESSION['pesan_error'] = implode(' ', $errors);
    header("Location: kategori.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if ($category_id > 0) {
    // UBAH
    $sql = "UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "sssi", $name, $slug, $description, $category_id);
    $berhasil = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if ($berhasil) {
        $ket = "Ubah kategori: " . $name;
        $sql_log = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                    VALUES (?, 'ubah', 'categories', ?, ?)";
        $stmt_log = mysqli_prepare($koneksi, $sql_log);
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $category_id, $ket);
        mysqli_stmt_execute($stmt_log);
        mysqli_stmt_close($stmt_log);

        $_SESSION['pesan_sukses'] = "Kategori berhasil diperbarui.";
    } else {
        $_SESSION['pesan_error'] = "Gagal memperbarui kategori.";
    }

} else {
    // TAMBAH
    $sql = "INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $name, $slug, $description);
    $berhasil = mysqli_stmt_execute($stmt);
    $new_id   = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    if ($berhasil) {
        $ket = "Tambah kategori: " . $name;
        $sql_log = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                    VALUES (?, 'tambah', 'categories', ?, ?)";
        $stmt_log = mysqli_prepare($koneksi, $sql_log);
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $new_id, $ket);
        mysqli_stmt_execute($stmt_log);
        mysqli_stmt_close($stmt_log);

        $_SESSION['pesan_sukses'] = "Kategori berhasil ditambahkan.";
    } else {
        $_SESSION['pesan_error'] = "Gagal menambahkan kategori.";
    }
}

header("Location: kategori.php");
exit;