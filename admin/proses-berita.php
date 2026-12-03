<?php
// ============================================================
// proses_berita.php
// Tugas Backend 2: Tambah / Ubah / Hapus berita + upload gambar
// ============================================================

require "includes/config.php";   // pinjam kunci database ($koneksi)
require "includes/auth.php";     // pinjam penjaga pintu (session + CSRF)

// Hanya admin/pengelola yang sudah login yang boleh mengakses
wajib_login();

// Halaman ini hanya menerima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: berita.php");
    exit;
}

// ------------------------------------------------------------
// 1. Periksa token CSRF
// ------------------------------------------------------------
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!cek_csrf_token($token)) {
    $_SESSION['pesan_error'] = "Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.";
    header("Location: berita.php");
    exit;
}

// ------------------------------------------------------------
// 2. Tentukan aksi: simpan (tambah/ubah) atau hapus
// ------------------------------------------------------------
$aksi = isset($_POST['aksi']) ? trim($_POST['aksi']) : 'simpan';

// ============================================================
// AKSI HAPUS BERITA
// ============================================================
if ($aksi === 'hapus') {
    $news_id = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;

    if ($news_id <= 0) {
        $_SESSION['pesan_error'] = "ID berita tidak valid.";
        header("Location: berita.php");
        exit;
    }

    // Ambil path gambar dulu (supaya bisa dihapus dari folder)
    $sql_img = "SELECT image, title FROM news WHERE id = ? LIMIT 1";
    $stmt_img = mysqli_prepare($koneksi, $sql_img);
    mysqli_stmt_bind_param($stmt_img, "i", $news_id);
    mysqli_stmt_execute($stmt_img);
    $hasil_img = mysqli_stmt_get_result($stmt_img);
    $row_img = mysqli_fetch_assoc($hasil_img);
    mysqli_stmt_close($stmt_img);

    if (!$row_img) {
        $_SESSION['pesan_error'] = "Berita tidak ditemukan.";
        header("Location: berita.php");
        exit;
    }

    // Hapus record dari database
    $sql_del = "DELETE FROM news WHERE id = ?";
    $stmt_del = mysqli_prepare($koneksi, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "i", $news_id);
    $berhasil = mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);

    if ($berhasil) {
        // Hapus file gambar lama (kalau ada)
        if (!empty($row_img['image'])) {
            $path_gambar = __DIR__ . '/' . $row_img['image'];
            if (is_file($path_gambar)) {
                @unlink($path_gambar);
            }
        }

        // Catat log aktivitas
        $user_id = (int) $_SESSION['user_id'];
        $ket = "Hapus berita: " . $row_img['title'];
        $sql_log = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                    VALUES (?, 'hapus', 'news', ?, ?)";
        $stmt_log = mysqli_prepare($koneksi, $sql_log);
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $news_id, $ket);
        mysqli_stmt_execute($stmt_log);
        mysqli_stmt_close($stmt_log);

        $_SESSION['pesan_sukses'] = "Berita berhasil dihapus.";
    } else {
        $_SESSION['pesan_error'] = "Gagal menghapus berita.";
    }

    header("Location: berita.php");
    exit;
}

// ============================================================
// AKSI SIMPAN (TAMBAH / UBAH)
// ============================================================

// --- 3. Ambil data dari form ---
$news_id      = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;
$title        = isset($_POST['title']) ? trim($_POST['title']) : '';
$slug         = isset($_POST['slug']) ? trim($_POST['slug']) : '';
$content      = isset($_POST['content']) ? trim($_POST['content']) : '';
$category_id  = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
$status       = isset($_POST['status']) ? trim($_POST['status']) : 'draft';
$published_at = isset($_POST['published_at']) ? trim($_POST['published_at']) : '';

// --- 4. Validasi input ---
$errors = [];

if (mb_strlen($title) < 5) {
    $errors[] = "Judul berita wajib diisi minimal 5 karakter.";
}

if ($content === '') {
    $errors[] = "Isi berita wajib diisi.";
}

if ($category_id <= 0) {
    $errors[] = "Kategori berita wajib dipilih.";
} else {
    // Pastikan kategorinya ada (mencegah error foreign key kalau ID dipalsukan)
    $stmt_kat = mysqli_prepare($koneksi, "SELECT id FROM categories WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_kat, "i", $category_id);
    mysqli_stmt_execute($stmt_kat);
    $kategori_ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_kat));
    mysqli_stmt_close($stmt_kat);
    if (!$kategori_ada) {
        $errors[] = "Kategori yang dipilih tidak ditemukan.";
    }
}

// Status hanya boleh salah satu dari tiga nilai ini
$status_valid = ['draft', 'published', 'scheduled'];
if (!in_array($status, $status_valid, true)) {
    $status = 'draft';
}

// Buat slug otomatis dari judul kalau kosong
if ($slug === '') {
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', trim($slug));
    $slug = substr($slug, 0, 200);
}

// Pastikan slug unik
$sql_slug = "SELECT id FROM news WHERE slug = ? AND id != ? LIMIT 1";
$stmt_slug = mysqli_prepare($koneksi, $sql_slug);
mysqli_stmt_bind_param($stmt_slug, "si", $slug, $news_id);
mysqli_stmt_execute($stmt_slug);
$hasil_slug = mysqli_stmt_get_result($stmt_slug);
if (mysqli_fetch_assoc($hasil_slug)) {
    $slug = $slug . '-' . time();
}
mysqli_stmt_close($stmt_slug);

// Atur published_at sesuai status
if ($status === 'draft') {
    $published_at = null;
} elseif ($status === 'published') {
    if ($published_at === '') {
        $published_at = date('Y-m-d H:i:s');
    } else {
        $published_at = str_replace('T', ' ', $published_at);
        if (strlen($published_at) === 16) {
            $published_at .= ':00';
        }
    }
} elseif ($status === 'scheduled') {
    if ($published_at === '') {
        $errors[] = "Tanggal publikasi wajib diisi untuk status Terjadwal.";
    } else {
        $published_at = str_replace('T', ' ', $published_at);
        if (strlen($published_at) === 16) {
            $published_at .= ':00';
        }
    }
}

// --- 5. Proses upload gambar (opsional) ---
$image_path = null;

// Gambar baru disimpan HANYA kalau semua validasi di atas sudah lolos,
// supaya tidak ada file yatim di folder uploads/ ketika berita ditolak.
if (empty($errors) && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Gagal mengunggah gambar.";
    } else {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $max_size = 2 * 1024 * 1024; // 2 MB

        if (!in_array($mime, $allowed_types, true)) {
            $errors[] = "Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.";
        } elseif ($file['size'] > $max_size) {
            $errors[] = "Ukuran gambar melebihi 2MB.";
        } else {
            $folder_upload = __DIR__ . '/uploads/berita';
            if (!is_dir($folder_upload)) {
                mkdir($folder_upload, 0755, true);
            }

            $ext = match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };
            $nama_file = 'berita_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $tujuan    = $folder_upload . '/' . $nama_file;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                $image_path = 'uploads/berita/' . $nama_file;
            } else {
                $errors[] = "Gagal menyimpan file gambar ke server.";
            }
        }
    }
}

// Kalau ada error validasi, kembalikan ke form
if (!empty($errors)) {
    $_SESSION['pesan_error'] = implode(' ', $errors);
    header("Location: form-berita.php" . ($news_id > 0 ? "?id=" . $news_id : ""));
    exit;
}

// --- 6. Simpan ke database ---
$user_id = (int) $_SESSION['user_id'];
$berita_tersimpan = false; // jadi true setelah INSERT/UPDATE berita sukses

try {

if ($news_id > 0) {
    // ========== UBAH BERITA ==========
    $gambar_lama = null;
    $sql_old = "SELECT image FROM news WHERE id = ? LIMIT 1";
    $stmt_old = mysqli_prepare($koneksi, $sql_old);
    mysqli_stmt_bind_param($stmt_old, "i", $news_id);
    mysqli_stmt_execute($stmt_old);
    $hasil_old = mysqli_stmt_get_result($stmt_old);
    $row_old = mysqli_fetch_assoc($hasil_old);
    mysqli_stmt_close($stmt_old);

    if ($row_old) {
        $gambar_lama = $row_old['image'];
    }

    if ($image_path !== null) {
        $sql = "UPDATE news
                SET category_id = ?, title = ?, slug = ?, content = ?,
                    image = ?, status = ?, published_at = ?, updated_at = NOW()
                WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "issssssi", $category_id, $title, $slug, $content, $image_path, $status, $published_at, $news_id);
    } else {
        $sql = "UPDATE news
                SET category_id = ?, title = ?, slug = ?, content = ?,
                    status = ?, published_at = ?, updated_at = NOW()
                WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "isssssi", $category_id, $title, $slug, $content, $status, $published_at, $news_id);
    }

    $berhasil = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $berita_tersimpan = $berhasil;

    if ($berhasil) {
        if ($image_path !== null && !empty($gambar_lama)) {
            $path_lama = __DIR__ . '/' . $gambar_lama;
            if (is_file($path_lama)) {
                @unlink($path_lama);
            }
        }

        $ket = "Ubah berita: " . $title;
        $sql_log = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                    VALUES (?, 'ubah', 'news', ?, ?)";
        $stmt_log = mysqli_prepare($koneksi, $sql_log);
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $news_id, $ket);
        mysqli_stmt_execute($stmt_log);
        mysqli_stmt_close($stmt_log);

        $_SESSION['pesan_sukses'] = "Berita berhasil diperbarui.";
    } else {
        $_SESSION['pesan_error'] = "Gagal memperbarui berita.";
    }

} else {
    // ========== TAMBAH BERITA BARU ==========
    $sql = "INSERT INTO news
            (category_id, created_by, title, slug, content, image, status, published_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "iissssss", $category_id, $user_id, $title, $slug, $content, $image_path, $status, $published_at);

    $berhasil = mysqli_stmt_execute($stmt);
    $new_id   = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);
    $berita_tersimpan = $berhasil;

    if ($berhasil) {
        $ket = "Tambah berita: " . $title;
        $sql_log = "INSERT INTO activity_logs (user_id, aksi, nama_tabel, record_id, keterangan)
                    VALUES (?, 'tambah', 'news', ?, ?)";
        $stmt_log = mysqli_prepare($koneksi, $sql_log);
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $new_id, $ket);
        mysqli_stmt_execute($stmt_log);
        mysqli_stmt_close($stmt_log);

        $_SESSION['pesan_sukses'] = "Berita berhasil ditambahkan.";
    } else {
        if ($image_path !== null) {
            $path_baru = __DIR__ . '/' . $image_path;
            if (is_file($path_baru)) {
                @unlink($path_baru);
            }
        }
        $_SESSION['pesan_error'] = "Gagal menambahkan berita.";
    }
}

} catch (mysqli_sql_exception $e) {
    // config.php memakai MYSQLI_REPORT_STRICT, jadi error database datang sebagai exception.
    error_log("proses-berita.php: " . $e->getMessage());

    // Gambar baru dibuang hanya jika berita belum sempat tersimpan
    // (kalau sudah tersimpan, gambar itu masih dipakai oleh record-nya).
    if (!$berita_tersimpan && $image_path !== null) {
        $path_baru = __DIR__ . '/' . $image_path;
        if (is_file($path_baru)) {
            @unlink($path_baru);
        }
    }

    $_SESSION['pesan_error'] = $berita_tersimpan
        ? "Berita tersimpan, tetapi pencatatan aktivitas gagal."
        : "Terjadi kesalahan saat menyimpan berita. Periksa isian lalu coba lagi.";
    header($berita_tersimpan
        ? "Location: berita.php"
        : "Location: form-berita.php" . ($news_id > 0 ? "?id=" . $news_id : ""));
    exit;
}

header("Location: berita.php");
exit;