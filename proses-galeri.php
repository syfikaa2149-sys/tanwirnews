<?php
// ============================================================
// proses-galeri.php
// Tugas Backend 2: Upload foto baru / hapus foto galeri
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu (session + CSRF)

// Hanya admin/pengelola yang sudah login yang boleh mengelola galeri
wajib_login();

// Halaman ini hanya menerima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: galeri.php");
    exit;
}

// Alamat tujuan setelah selesai (kembali ke halaman yang sama)
$halaman_kembali = isset($_POST['page']) ? max(1, (int) $_POST['page']) : 1;
$url_kembali = "galeri.php" . ($halaman_kembali > 1 ? "?page=" . $halaman_kembali : "");

// Kalau file lebih besar dari post_max_size, PHP mengosongkan $_POST dan $_FILES sama sekali
if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
    $_SESSION['pesan_error'] = "Ukuran file melebihi batas server. Gunakan foto maksimal 2 MB.";
    header("Location: galeri.php");
    exit;
}

// ------------------------------------------------------------
// 1. Periksa token CSRF
// ------------------------------------------------------------
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['pesan_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: " . $url_kembali);
    exit;
}

$aksi    = isset($_POST['aksi']) ? trim($_POST['aksi']) : '';
$user_id = (int) $_SESSION['user_id'];

// Folder penyimpanan foto
$folder_upload = __DIR__ . '/uploads/galeri';

// Fungsi kecil untuk mencatat log (kegagalan log tidak boleh membatalkan proses utama)
function catat_log($koneksi, $user_id, $aksi, $record_id, $keterangan) {
    try {
        $sql = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                VALUES (?, ?, 'gallery', ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "isis", $user_id, $aksi, $record_id, $keterangan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        error_log("proses-galeri.php (log): " . $e->getMessage());
    }
}

// ============================================================
// AKSI HAPUS FOTO
// ============================================================
if ($aksi === 'hapus') {
    $gallery_id = isset($_POST['gallery_id']) ? (int) $_POST['gallery_id'] : 0;

    if ($gallery_id <= 0) {
        $_SESSION['pesan_error'] = "ID foto tidak valid.";
        header("Location: " . $url_kembali);
        exit;
    }

    try {
        // Ambil path file dulu supaya bisa dihapus dari folder
        $stmt = mysqli_prepare($koneksi, "SELECT file_path FROM gallery WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $gallery_id);
        mysqli_stmt_execute($stmt);
        $foto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$foto) {
            $_SESSION['pesan_error'] = "Foto tidak ditemukan (mungkin sudah dihapus).";
            header("Location: " . $url_kembali);
            exit;
        }

        $stmt = mysqli_prepare($koneksi, "DELETE FROM gallery WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $gallery_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Hapus file fisiknya. basename() memastikan yang terhapus hanya file di dalam
        // folder uploads/galeri, apa pun isi kolom file_path.
        $path_file = $folder_upload . '/' . basename((string) $foto['file_path']);
        if (is_file($path_file)) {
            @unlink($path_file);
        }

        catat_log($koneksi, $user_id, 'hapus', $gallery_id, "Hapus foto galeri #" . $gallery_id);
        $_SESSION['pesan_sukses'] = "Foto berhasil dihapus.";
    } catch (mysqli_sql_exception $e) {
        error_log("proses-galeri.php: " . $e->getMessage());
        $_SESSION['pesan_error'] = "Terjadi kesalahan saat menghapus foto. Silakan coba lagi.";
    }

    header("Location: " . $url_kembali);
    exit;
}

// ============================================================
// AKSI SIMPAN (UPLOAD FOTO BARU)
// ============================================================
if ($aksi !== 'simpan') {
    $_SESSION['pesan_error'] = "Aksi tidak dikenal.";
    header("Location: " . $url_kembali);
    exit;
}

$judul  = isset($_POST['judul']) ? trim($_POST['judul']) : '';
$errors = [];

// --- Validasi judul ---
if ($judul === '') {
    $errors[] = "Judul foto wajib diisi.";
} elseif (mb_strlen($judul) > 150) {
    $errors[] = "Judul foto maksimal 150 karakter.";
}

// --- Validasi file ---
$file = isset($_FILES['foto']) ? $_FILES['foto'] : null;
$mime = '';

if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = "Pilih file foto yang akan diunggah.";
} elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
    $errors[] = "Ukuran foto melebihi batas. Gunakan foto maksimal 2 MB.";
} elseif ($file['error'] !== UPLOAD_ERR_OK) {
    $errors[] = "Gagal mengunggah foto.";
} else {
    $max_size = 2 * 1024 * 1024; // 2 MB
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        $errors[] = "Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP.";
    } elseif (@getimagesize($file['tmp_name']) === false) {
        $errors[] = "File tersebut bukan gambar yang valid.";
    } elseif ($file['size'] > $max_size) {
        $errors[] = "Ukuran foto melebihi 2 MB.";
    }
}

if (!empty($errors)) {
    $_SESSION['pesan_error'] = implode(' ', $errors);
    header("Location: " . $url_kembali);
    exit;
}

// --- Simpan file ke folder (hanya setelah semua validasi lolos) ---
if (!is_dir($folder_upload)) {
    mkdir($folder_upload, 0755, true);
}

$ext = match ($mime) {
    'image/png'  => 'png',
    'image/webp' => 'webp',
    default      => 'jpg',
};
$nama_file = 'galeri_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$tujuan    = $folder_upload . '/' . $nama_file;

if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
    $_SESSION['pesan_error'] = "Gagal menyimpan file foto ke server.";
    header("Location: " . $url_kembali);
    exit;
}
$file_path = 'uploads/galeri/' . $nama_file;

// --- Simpan ke database ---
$tersimpan = false;
try {
    $stmt = mysqli_prepare($koneksi, "INSERT INTO gallery (judul, file_path, uploaded_by) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssi", $judul, $file_path, $user_id);
    mysqli_stmt_execute($stmt);
    $new_id = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);
    $tersimpan = true;

    catat_log($koneksi, $user_id, 'tambah', $new_id, "Upload foto galeri #" . $new_id);
    $_SESSION['pesan_sukses'] = "Foto berhasil diunggah.";
} catch (mysqli_sql_exception $e) {
    error_log("proses-galeri.php: " . $e->getMessage());
    // Kalau database gagal, file yang baru disimpan dibuang supaya tidak jadi file yatim
    if (!$tersimpan && is_file($tujuan)) {
        @unlink($tujuan);
    }
    $_SESSION['pesan_error'] = "Terjadi kesalahan saat menyimpan foto. Silakan coba lagi.";
}

header("Location: galeri.php");
exit;