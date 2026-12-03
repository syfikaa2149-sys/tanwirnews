<?php
require "includes/config.php"; // koneksi database -> $koneksi
require "includes/auth.php";   // penjaga pintu (sekaligus menyalakan session)
wajib_login();                 // belum login? langsung diusir ke login.php

// Jumlah komentar yang menunggu moderasi (untuk badge sidebar & lonceng)
require_once "includes/badge.php";
$komentar_menunggu = hitung_komentar_menunggu($koneksi);

// ------------------------------------------------------------
// BACKEND 2: data untuk halaman Form Berita (tambah / ubah)
// ------------------------------------------------------------

// Token CSRF untuk form (dicek ulang di proses-berita.php)
$csrf_token = buat_csrf_token();

// Pesan flash dari proses-berita.php (tampil sekali, lalu dihapus)
$pesan_sukses = isset($_SESSION['pesan_sukses']) ? $_SESSION['pesan_sukses'] : '';
$pesan_error  = isset($_SESSION['pesan_error'])  ? $_SESSION['pesan_error']  : '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_error']);

// Mencegah XSS saat menampilkan data
function h($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Daftar kategori (untuk filter / dropdown)
$daftar_kategori = [];
$hasil_kat = mysqli_query($koneksi, "SELECT id, name FROM categories ORDER BY name ASC");
while ($row = mysqli_fetch_assoc($hasil_kat)) {
    $daftar_kategori[] = $row;
}

// ------------------------------------------------------------
// Mode tambah (tanpa ?id) atau mode ubah (?id=5)
// ------------------------------------------------------------
$news_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$data = [
    'title'        => '',
    'slug'         => '',
    'content'      => '',
    'category_id'  => 0,
    'status'       => 'draft',
    'published_at' => '',
    'image'        => '',
];

// Mode tambah dari halaman lain (mis. tombol "Buat Pengumuman"): kategori terpilih otomatis
if ($news_id === 0 && isset($_GET['kategori'])) {
    $data['category_id'] = (int) $_GET['kategori'];
}

if ($news_id > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT title, slug, content, category_id, status, published_at, image
                                      FROM news WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $news_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        $_SESSION['pesan_error'] = "Berita tidak ditemukan.";
        header("Location: berita.php");
        exit;
    }

    $data = [
        'title'        => $row['title'],
        'slug'         => $row['slug'],
        'content'      => $row['content'],
        'category_id'  => (int) $row['category_id'],
        'status'       => $row['status'],
        // format yang dimengerti <input type="datetime-local">
        'published_at' => $row['published_at'] ? date('Y-m-d\TH:i', strtotime($row['published_at'])) : '',
        'image'        => (string) $row['image'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TanwirNews</title>
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 Free -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- External Stylesheet -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- ==========================================
         ADMIN SHELL UTAMA
         ========================================== -->
    <div id="admin-app" class="app-wrapper">
        <!-- Mobile Sidebar Overlay -->
        <div id="sidebar-overlay" class="sidebar-overlay" onclick="toggleSidebar(false)"></div>

        <!-- SIDEBAR -->
        <aside id="sidebar" class="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon">
                    <i class="fa-solid fa-fire-flame-curved"></i>
                </div>
                <div class="brand-info">
                    <h1>TanwirNews</h1>
                    <span>Berita • Informasi • Inspirasi</span>
                </div>
            </div>

            <nav class="sidebar-menu">
                <button class="nav-item" data-target="page-dashboard" onclick="navigateTo('page-dashboard', this)">
                    <span class="nav-left"><i class="fa-solid fa-house"></i> Dashboard</span>
                </button>

                <!-- Kelola Berita + Submenu -->
                <div>
                    <button class="nav-item" id="btn-menu-berita" class="nav-item active open" onclick="toggleSubmenu('submenu-berita', this)">
                        <span class="nav-left"><i class="fa-solid fa-newspaper"></i> Kelola Berita</span>
                        <i class="fa-solid fa-chevron-down chevron"></i>
                    </button>
                    <div id="submenu-berita" class="submenu open">
                        <button class="submenu-item" data-target="page-berita" onclick="navigateTo('page-berita', this)">
                            <i class="fa-solid fa-circle-dot"></i> Daftar Berita
                        </button>
                        <button class="submenu-item active" data-target="page-form-berita" onclick="bukaFormBerita()">
                            <i class="fa-solid fa-circle-dot"></i> Tambah Berita Baru
                        </button>
                    </div>
                </div>

                <button class="nav-item" data-target="page-kategori" onclick="navigateTo('page-kategori', this)">
                    <span class="nav-left"><i class="fa-solid fa-folder-open"></i> Kelola Kategori</span>
                </button>

                <button class="nav-item" data-target="page-komentar" onclick="navigateTo('page-komentar', this)">
                    <span class="nav-left"><i class="fa-solid fa-comments"></i> Komentar</span>
                    <span class="nav-badge" id="sidebar-komentar-badge"><?= (int) $komentar_menunggu ?></span>
                </button>

                <button class="nav-item" data-target="page-galeri" onclick="navigateTo('page-galeri', this)">
                    <span class="nav-left"><i class="fa-solid fa-images"></i> Galeri Foto</span>
                </button>

                <button class="nav-item" data-target="page-pengumuman" onclick="navigateTo('page-pengumuman', this)">
                    <span class="nav-left"><i class="fa-solid fa-bullhorn"></i> Pengumuman</span>
                </button>

                <button class="nav-item" data-target="page-jadwal" onclick="navigateTo('page-jadwal', this)">
                    <span class="nav-left"><i class="fa-solid fa-calendar-days"></i> Jadwal Publikasi</span>
                </button>

                <!-- Manajemen Akun + Submenu -->
                <div>
                    <button class="nav-item" onclick="toggleSubmenu('submenu-akun', this)">
                        <span class="nav-left"><i class="fa-solid fa-user-gear"></i> Manajemen Akun</span>
                        <i class="fa-solid fa-chevron-down chevron"></i>
                    </button>
                    <div id="submenu-akun" class="submenu">
                        <button class="submenu-item" data-target="page-akun" onclick="navigateTo('page-akun', this)">
                            <i class="fa-solid fa-circle-dot"></i> Daftar Admin
                        </button>
                        <button class="submenu-item" onclick="bukaModalAdmin()">
                            <i class="fa-solid fa-circle-dot"></i> Tambah Akun Admin
                        </button>
                    </div>
                </div>

                <button class="nav-item" data-target="page-riwayat" onclick="navigateTo('page-riwayat', this)">
                    <span class="nav-left"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</span>
                </button>

                <button class="nav-item" data-target="page-backup" onclick="navigateTo('page-backup', this)">
                    <span class="nav-left"><i class="fa-solid fa-database"></i> Backup Database</span>
                </button>

                <!-- Pengaturan + Submenu -->
                <div>
                    <button class="nav-item" onclick="toggleSubmenu('submenu-pengaturan', this)">
                        <span class="nav-left"><i class="fa-solid fa-gear"></i> Pengaturan</span>
                        <i class="fa-solid fa-chevron-down chevron"></i>
                    </button>
                    <div id="submenu-pengaturan" class="submenu">
                        <button class="submenu-item" data-target="page-pengaturan" onclick="navigateTo('page-pengaturan', this)">
                            <i class="fa-solid fa-circle-dot"></i> Identitas Portal
                        </button>
                    </div>
                </div>

                <button class="nav-item" data-target="page-password" onclick="navigateTo('page-password', this)">
                    <span class="nav-left"><i class="fa-solid fa-lock"></i> Ganti Password</span>
                </button>

                <button class="nav-item" onclick="bukaModalLogout()" style="margin-top: 6px; color: #FFD6D6;">
                    <span class="nav-left"><i class="fa-solid fa-right-from-bracket"></i> Logout</span>
                </button>
            </nav>

            <!-- Siluet Masjid di Dasar Sidebar -->
            <div class="sidebar-mosque-art" aria-hidden="true">
                <svg viewBox="0 0 300 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                    <!-- Menara Kiri -->
                    <rect x="28" y="34" width="12" height="86" fill="#000000"/>
                    <path d="M26 34 L34 14 L42 34 Z" fill="#000000"/>
                    <circle cx="34" cy="11" r="2.5" fill="#000000"/>
                    <rect x="25" y="54" width="18" height="3" fill="#000000"/>
                    <rect x="25" y="78" width="18" height="3" fill="#000000"/>
                    <!-- Kubah Kiri Kecil -->
                    <path d="M55 72 C55 52, 95 52, 95 72 Z" fill="#000000"/>
                    <rect x="52" y="72" width="46" height="48" fill="#000000"/>
                    <!-- Kubah Utama Tengah -->
                    <path d="M100 66 C100 22, 200 22, 200 66 Z" fill="#000000"/>
                    <rect x="148" y="12" width="4" height="14" fill="#000000"/>
                    <circle cx="150" cy="10" r="3.5" fill="#000000"/>
                    <rect x="94" y="66" width="112" height="54" fill="#000000"/>
                    <!-- Kubah Kanan Kecil -->
                    <path d="M205 72 C205 52, 245 52, 245 72 Z" fill="#000000"/>
                    <rect x="202" y="72" width="46" height="48" fill="#000000"/>
                    <!-- Menara Kanan -->
                    <rect x="260" y="34" width="12" height="86" fill="#000000"/>
                    <path d="M258 34 L266 14 L274 34 Z" fill="#000000"/>
                    <circle cx="266" cy="11" r="2.5" fill="#000000"/>
                    <rect x="257" y="54" width="18" height="3" fill="#000000"/>
                    <rect x="257" y="78" width="18" height="3" fill="#000000"/>
                    <!-- Pintu Lengkungan Utama -->
                    <path d="M136 120 L136 92 C136 80, 164 80, 164 92 L164 120 Z" fill="#680000"/>
                    <path d="M68 120 L68 98 C68 90, 82 90, 82 98 L82 120 Z" fill="#680000"/>
                    <path d="M218 120 L218 98 C218 90, 232 90, 232 98 L232 120 Z" fill="#680000"/>
                </svg>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="main-area">
            <!-- TOP NAVBAR -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="hamburger-btn" id="hamburger-btn" aria-label="Buka Menu" onclick="toggleSidebar(true)">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <form class="global-search" onsubmit="handleGlobalSearch(event)">
                        <input type="text" id="global-search-input" placeholder="Cari berita, kategori, atau penulis..." autocomplete="off">
                        <button type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </form>
                </div>

                <div class="topbar-right">
                    <!-- Notifikasi -->
                    <button class="notif-btn" title="Notifikasi Sistem" onclick="showToast('Tidak ada notifikasi baru dari server.', 'info')">
                        <i class="fa-regular fa-bell"></i>
                        <span class="notif-badge" id="topbar-notif-badge"><?= (int) $komentar_menunggu ?></span>
                    </button>

                    <!-- Profil Admin -->
                    <div class="profile-dropdown-wrap">
                        <div class="profile-trigger" onclick="toggleProfileDropdown()">
                            <div class="profile-avatar">
                                <i class="fa-solid fa-user-tie"></i>
                            </div>
                            <div class="profile-meta">
                                <div class="name">Admin <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left: 2px;"></i></div>
                                <div class="role">Super Admin</div>
                            </div>
                        </div>

                        <div id="profile-dropdown" class="dropdown-menu">
                            <button onclick="navigateTo('page-akun'); toggleProfileDropdown();">
                                <i class="fa-solid fa-user-shield"></i> Profil & Akun
                            </button>
                            <button onclick="navigateTo('page-password'); toggleProfileDropdown();">
                                <i class="fa-solid fa-key"></i> Ganti Password
                            </button>
                            <div class="dropdown-divider"></div>
                            <button class="danger" onclick="toggleProfileDropdown(); bukaModalLogout();">
                                <i class="fa-solid fa-right-from-bracket"></i> Logout
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- CONTENT BODY -->
            <main class="content-body">

                <!-- ==========================================
                     VIEW 3: FORM TAMBAH / EDIT BERITA
                     ========================================== -->
                <section id="page-form-berita" class="page-section active">
                    <div class="page-header-row">
                        <div class="page-title-box">
                            <h2 id="form-berita-heading"><?= $news_id > 0 ? 'Ubah Berita' : 'Tambah Berita Baru' ?></h2>
                            <p>Lengkapi informasi berita. Berita berstatus <strong>Draft</strong> tidak akan tampil di halaman publik.</p>
                        </div>
                        <button class="btn btn-outline" onclick="navigateTo('page-berita')">
                            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar
                        </button>
                    </div>

                    <!-- Form dengan atribut name & enctype siap untuk PHP Backend 2 -->
                    <form id="form-kelola-berita" action="proses-berita.php" method="POST" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                        <input type="hidden" name="aksi" value="simpan">
                        <input type="hidden" name="news_id" id="input-news-id" value="<?= $news_id > 0 ? $news_id : '' ?>">

                        <div class="form-layout-grid">
                            <!-- Kolom Kiri: Judul & Konten Utama -->
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                        <span>Konten Artikel Berita</span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label" for="judul_berita">Judul Berita <span class="req">*</span></label>
                                        <input type="text" id="judul_berita" name="title" class="form-control" placeholder="Contoh: Kajian Rutin Kitab Kuning Akhir Pekan di Masjid Pondok..." value="<?= h($data['title']) ?>" maxlength="200" required>
                                        <div class="error-text" id="err-judul">Judul berita wajib diisi minimal 5 karakter.</div>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="slug_berita">Slug URL (Otomatis)</label>
                                        <input type="text" id="slug_berita" name="slug" class="form-control" placeholder="kajian-rutin-kitab-kuning-akhir-pekan" value="<?= h($data['slug']) ?>" readonly style="background: #F8FAFC; color: var(--text-muted);">
                                        <div class="form-hint">Digunakan untuk URL ramah SEO pada halaman detail berita pengunjung.</div>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label class="form-label" for="isi_berita">Isi Berita <span class="req">*</span></label>
                                        <!-- Simple Formatting Toolbar -->
                                        <div style="display: flex; gap: 6px; padding: 8px; background: #F8FAFC; border: 1px solid var(--border-color); border-bottom: none; border-radius: 8px 8px 0 0; flex-wrap: wrap;">
                                            <button type="button" class="btn btn-outline btn-sm" onclick="formatTeks('bold')" title="Tebal"><i class="fa-solid fa-bold"></i></button>
                                            <button type="button" class="btn btn-outline btn-sm" onclick="formatTeks('italic')" title="Miring"><i class="fa-solid fa-italic"></i></button>
                                            <button type="button" class="btn btn-outline btn-sm" onclick="formatTeks('heading')" title="Subjudul"><i class="fa-solid fa-heading"></i></button>
                                            <button type="button" class="btn btn-outline btn-sm" onclick="formatTeks('quote')" title="Kutipan"><i class="fa-solid fa-quote-right"></i></button>
                                            <button type="button" class="btn btn-outline btn-sm" onclick="formatTeks('list')" title="Daftar Poin"><i class="fa-solid fa-list-ul"></i></button>
                                        </div>
                                        <textarea id="isi_berita" name="content" class="form-control" style="border-radius: 0 0 8px 8px; min-height: 290px;" placeholder="Tuliskan isi lengkap berita, pengumuman, atau liputan kegiatan pondok di sini..." required><?= h($data['content']) ?></textarea>
                                        <div class="error-text" id="err-isi">Isi berita tidak boleh kosong.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan: Pengaturan Publikasi, Relasi Kategori & Upload Gambar -->
                            <div style="display: flex; flex-direction: column; gap: 18px;">
                                <!-- Card Publikasi -->
                                <div class="card">
                                    <div class="card-header">
                                        <div class="card-title">
                                            <i class="fa-solid fa-paper-plane"></i>
                                            <span>Pengaturan Publikasi</span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label class="form-label" for="kategori_berita">Kategori Berita (FK) <span class="req">*</span></label>
                                            <select id="kategori_berita" name="category_id" class="form-control" required>
                                                <option value="">-- Pilih Kategori --</option>
                                                <!-- Backend 2: Populate dari tabel categories (id, name) -->
                                                <?php if (empty($daftar_kategori)): ?>
                                                <option value="" disabled>Belum ada kategori di database (Isi di menu Kelola Kategori)</option>
                                                <?php else: ?>
                                                <?php foreach ($daftar_kategori as $kat): ?>
                                                <option value="<?= (int) $kat['id'] ?>" <?= $data['category_id'] === (int) $kat['id'] ? 'selected' : '' ?>><?= h($kat['name']) ?></option>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                            <div class="error-text" id="err-kategori">Silakan pilih kategori berita.</div>
                                            <div class="form-hint">Relasi ke tabel <code>categories</code>. <a href="javascript:void(0)" onclick="navigateTo('page-kategori')" style="color: var(--primary-red); font-weight: 600;">+ Tambah kategori</a></div>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label" for="status_berita">Status Publikasi <span class="req">*</span></label>
                                            <select id="status_berita" name="status" class="form-control" onchange="toggleJadwalInput()">
                                                <option value="draft"<?= $data['status'] === 'draft' ? ' selected' : '' ?>>Draft (Simpan Sementara - Tidak Tampil Publik)</option>
                                                <option value="published"<?= $data['status'] === 'published' ? ' selected' : '' ?>>Dipublikasikan (Tampil di Halaman Pengunjung)</option>
                                                <option value="scheduled"<?= $data['status'] === 'scheduled' ? ' selected' : '' ?>>Terjadwal (Publikasi Otomatis)</option>
                                            </select>
                                        </div>

                                        <div class="form-group" id="group-tanggal-publikasi">
                                            <label class="form-label" for="tanggal_publikasi">Tanggal & Waktu</label>
                                            <input type="datetime-local" id="tanggal_publikasi" name="published_at" class="form-control" value="<?= h($data['published_at']) ?>">
                                        </div>

                                        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 16px;">
                                            <button type="button" class="btn btn-outline" style="width: 100%; justify-content: center;" onclick="bukaPreviewBerita()">
                                                <i class="fa-regular fa-eye"></i> Preview Tampilan Berita
                                            </button>
                                            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">
                                                <i class="fa-solid fa-floppy-disk"></i> Simpan Berita
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Upload Gambar Berita -->
                                <div class="card">
                                    <div class="card-header">
                                        <div class="card-title">
                                            <i class="fa-regular fa-image"></i>
                                            <span>Gambar Utama Berita</span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($data['image'] !== ''): ?>
                                        <div style="margin-bottom: 12px;">
                                            <div class="form-hint" style="margin-bottom: 6px;">Gambar saat ini</div>
                                            <img src="<?= h($data['image']) ?>" alt="Gambar berita saat ini" style="width: 100%; max-height: 180px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-color);">
                                            <div class="form-hint" style="margin-top: 6px;">Pilih gambar baru di bawah hanya jika ingin menggantinya.</div>
                                        </div>
                                        <?php endif; ?>
                                        <div class="upload-dropzone" id="upload-dropzone" onclick="document.getElementById('gambar_berita').click()">
                                            <input type="file" id="gambar_berita" name="image" accept="image/jpeg,image/png,image/webp" style="display: none;" onchange="handleImageUpload(event)">
                                            <div id="upload-placeholder">
                                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                                <p style="font-size: 13px; font-weight: 600; color: var(--text-dark);">Klik untuk pilih gambar berita</p>
                                                <span>Format: JPG, PNG, WEBP (Maks. 2MB)</span>
                                            </div>
                                            <div id="upload-preview-wrap" class="upload-preview-wrap">
                                                <img id="upload-preview-img" src="" alt="Preview Gambar Berita">
                                                <div style="margin-top: 8px; display: flex; justify-content: space-between; align-items: center;">
                                                    <span id="upload-file-name" style="font-size: 11px; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 170px;"></span>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="hapusGambarUpload(event)">Hapus</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="error-text" id="err-gambar">Format file tidak didukung atau ukuran melebihi 2MB.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </section>

            </main>

            <!-- FOOTER MARUN GELAP -->
<footer class="admin-footer">
    <div><strong>TanwirNews</strong> &copy; 2026. Semua Hak Cipta Dilindungi.</div>
    <div class="footer-links">
        <a href="tentang.php">Tentang</a>
        <a href="bantuan.php">Bantuan</a>
        <a href="keamanan.php">Keamanan</a>
        <a href="kontak.php">Kontak</a>
    </div>
</footer>
        </div>
    </div>

    <!-- ==========================================
         MODAL 1: PREVIEW BERITA SEBELUM PUBLIKASI
         ========================================== -->
    <div id="modal-preview" class="modal-backdrop">
        <div class="modal-box" style="max-width: 680px;">
            <div class="modal-header">
                <h3><i class="fa-regular fa-eye" style="color: var(--primary-red); margin-right: 6px;"></i> Preview Tampilan Pengunjung</h3>
                <button class="modal-close" onclick="tutupModal('modal-preview')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="margin-bottom: 10px; display: flex; gap: 8px; align-items: center;">
                    <span id="prev-status-badge" class="badge badge-draft">Draft</span>
                    <span id="prev-kategori" style="font-size: 12px; font-weight: 600; color: var(--primary-red);">Kategori Umum</span>
                    <span style="font-size: 12px; color: var(--text-muted);">&bull; Admin TanwirNews</span>
                </div>
                <h2 id="prev-judul" style="font-size: 20px; margin-bottom: 12px; line-height: 1.35;">Judul Berita Akan Tampil di Sini</h2>
                <div id="prev-img-container" style="display: none; margin-bottom: 14px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border-color);">
                    <img id="prev-img" src="" alt="Preview" style="width: 100%; max-height: 280px; object-fit: cover;">
                </div>
                <div id="prev-isi" style="font-size: 14px; line-height: 1.7; color: #334155; white-space: pre-line;">Isi berita belum ditulis...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupModal('modal-preview')">Tutup Preview</button>
            </div>
        </div>
    </div>

    <!-- ==========================================
         MODAL 2: KONFIRMASI LOGOUT
         ========================================== -->
    <div id="modal-logout" class="modal-backdrop">
        <div class="modal-box" style="max-width: 400px;">
            <div class="modal-header">
                <h3>Konfirmasi Logout</h3>
                <button class="modal-close" onclick="tutupModal('modal-logout')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="font-size: 13.5px; color: var(--text-muted); line-height: 1.5;">
                    Apakah Anda yakin ingin keluar dari sesi Dashboard Admin TanwirNews? Session aktif akan dihapus.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupModal('modal-logout')">Batal</button>
                <button type="button" class="btn btn-primary" onclick="prosesLogout()">
                    <i class="fa-solid fa-right-from-bracket"></i> Ya, Logout
                </button>
            </div>
        </div>
    </div>

    <!-- ==========================================
         MODAL 3: TAMBAH AKUN ADMIN
         ========================================== -->
    <div id="modal-admin" class="modal-backdrop">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Tambah Akun Admin</h3>
                <button class="modal-close" onclick="tutupModal('modal-admin')">&times;</button>
            </div>
            <form action="proses_admin.php" method="POST" onsubmit="event.preventDefault(); tutupModal('modal-admin'); showToast('Form siap dikirim ke Backend (tabel users).', 'success');">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" name="full_name" class="form-control" placeholder="Nama pengelola..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username <span class="req">*</span></label>
                        <input type="text" name="username" class="form-control" placeholder="Username login..." required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Password Awal <span class="req">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Password..." required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="tutupModal('modal-admin')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TOAST CONTAINER -->
    <div id="toast-container" class="toast-container"></div>

        <!-- ==========================================
         JAVASCRIPT INTERAKTIVITAS & VALIDASI FRONTEND 2
         ========================================== -->
    <script>
        const PAGE_ROUTES = {
            'page-dashboard': 'index.php',
            'page-berita': 'berita.php',
            'page-form-berita': 'form-berita.php',
            'page-kategori': 'kategori.php',
            'page-komentar': 'komentar.php',
            'page-galeri': 'galeri.php',
            'page-pengumuman': 'pengumuman.php',
            'page-jadwal': 'jadwal.php',
            'page-akun': 'akun.php',
            'page-riwayat': 'riwayat.php',
            'page-backup': 'backup.php',
            'page-pengaturan': 'pengaturan.php',
            'page-password': 'password.php'
        };

        // 1. Live Tanggal & Waktu WITA pada Header Dashboard
        function updateClockWITA() {
            const now = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Makassar' }));
            const hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            
            const hari = hariList[now.getDay()];
            const tgl = now.getDate();
            const bulan = bulanList[now.getMonth()];
            const tahun = now.getFullYear();
            const jam = String(now.getHours()).padStart(2, '0');
            const menit = String(now.getMinutes()).padStart(2, '0');

            const el = document.getElementById('live-clock-text');
            if (el) {
                el.textContent = `${hari}, ${tgl} ${bulan} ${tahun} • ${jam}:${menit} WITA`;
            }
        }
        updateClockWITA();
        setInterval(updateClockWITA, 30000);

        // 2. Navigasi Multi-Halaman
        function navigateTo(pageId, triggerEl) {
            if (PAGE_ROUTES[pageId]) {
                window.location.href = PAGE_ROUTES[pageId];
            }
        }

        // 3. Submenu Accordion Sidebar
        function toggleSubmenu(submenuId, btnEl) {
            const sub = document.getElementById(submenuId);
            const isOpen = sub.classList.contains('open');
            sub.classList.toggle('open', !isOpen);
            btnEl.classList.toggle('open', !isOpen);
        }

        // 4. Responsive Sidebar Mobile Drawer
        function toggleSidebar(show) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if (!sidebar || !overlay) return;
            if (show) {
                sidebar.classList.add('open');
                overlay.classList.add('show');
            } else {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            }
        }

        // 5. Dropdown Profil Topbar
        function toggleProfileDropdown() {
            const dd = document.getElementById('profile-dropdown');
            if (dd) dd.classList.toggle('show');
        }
        document.addEventListener('click', function(e) {
            const wrap = document.querySelector('.profile-dropdown-wrap');
            const dd = document.getElementById('profile-dropdown');
            if (wrap && dd && !wrap.contains(e.target)) {
                dd.classList.remove('show');
            }
        });

        // 6. Alur Login & Logout (Simulasi Flowchart)
        const toggleLoginPassBtn = document.getElementById('toggle-login-pass');
        if (toggleLoginPassBtn) {
            toggleLoginPassBtn.addEventListener('click', function() {
                const passInput = document.getElementById('login_password');
                const icon = this.querySelector('i');
                if (passInput.type === 'password') {
                    passInput.type = 'text';
                    icon.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    passInput.type = 'password';
                    icon.classList.replace('fa-eye-slash', 'fa-eye');
                }
            });
        }

        const adminLoginForm = document.getElementById('admin-login-form');
        if (adminLoginForm) {
            adminLoginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const user = document.getElementById('login_username').value.trim();
                const pass = document.getElementById('login_password').value.trim();
                const alertBox = document.getElementById('login-alert');

                if (!user || !pass) {
                    alertBox.classList.add('show');
                    return;
                }
                alertBox.classList.remove('show');
                masukDashboardLangsung();
            });
        }

        function masukDashboardLangsung() {
            window.location.href = 'index.php';
        }

        function bukaModalLogout() {
            const modal = document.getElementById('modal-logout');
            if (modal) modal.classList.add('show');
        }

        function prosesLogout() {
            tutupModal('modal-logout');
            window.location.href = 'login.php';
        }

        // 7. Buka Form Berita & Auto-Slug
        function bukaFormBerita() {
            window.location.href = 'form-berita.php';
        }

        const judulBeritaInput = document.getElementById('judul_berita');
        if (judulBeritaInput) {
            judulBeritaInput.addEventListener('input', function() {
                // Mode ubah: slug lama dipertahankan supaya alamat berita tidak berubah
                if (document.getElementById('input-news-id').value) return;
                const slug = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .trim()
                    .replace(/\s+/g, '-');
                document.getElementById('slug_berita').value = slug;
            });
        }

        // 8. Toolbar Format Teks Sederhana pada Textarea
        function formatTeks(type) {
            const textarea = document.getElementById('isi_berita');
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selected = textarea.value.substring(start, end) || 'Teks';
            let replacement = selected;

            if (type === 'bold') replacement = `**${selected}**`;
            if (type === 'italic') replacement = `_${selected}_`;
            if (type === 'heading') replacement = `\n### ${selected}\n`;
            if (type === 'quote') replacement = `\n> "${selected}"\n`;
            if (type === 'list') replacement = `\n- ${selected}`;

            textarea.setRangeText(replacement, start, end, 'end');
            textarea.focus();
        }

        // 9. Upload & Preview Gambar Berita (Validasi Tipe & Ukuran Maks 2MB)
        let currentImageDataURL = '';

        function handleImageUpload(event) {
            const file = event.target.files[0];
            const errEl = document.getElementById('err-gambar');
            errEl.classList.remove('show');

            if (!file) return;

            const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
                errEl.classList.add('show');
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                currentImageDataURL = e.target.result;
                document.getElementById('upload-preview-img').src = currentImageDataURL;
                document.getElementById('upload-file-name').textContent = file.name;
                document.getElementById('upload-placeholder').style.display = 'none';
                document.getElementById('upload-preview-wrap').style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        function hapusGambarUpload(e) {
            if (e) e.stopPropagation();
            currentImageDataURL = '';
            const inp = document.getElementById('gambar_berita');
            if (inp) inp.value = '';
            const prevImg = document.getElementById('upload-preview-img');
            if (prevImg) prevImg.src = '';
            const ph = document.getElementById('upload-placeholder');
            if (ph) ph.style.display = 'block';
            const pw = document.getElementById('upload-preview-wrap');
            if (pw) pw.style.display = 'none';
        }

        // 10. Validasi Form Berita & Preview Modal
        const formKelolaBerita = document.getElementById('form-kelola-berita');
        if (formKelolaBerita) {
            formKelolaBerita.addEventListener('submit', function(e) {
                let valid = true;

                const judul = document.getElementById('judul_berita');
                const isi = document.getElementById('isi_berita');
                const kategori = document.getElementById('kategori_berita');
                const status = document.getElementById('status_berita');
                const tanggal = document.getElementById('tanggal_publikasi');

                if (judul.value.trim().length < 5) {
                    judul.classList.add('is-invalid');
                    document.getElementById('err-judul').classList.add('show');
                    valid = false;
                } else {
                    judul.classList.remove('is-invalid');
                    document.getElementById('err-judul').classList.remove('show');
                }

                if (isi.value.trim().length === 0) {
                    isi.classList.add('is-invalid');
                    document.getElementById('err-isi').classList.add('show');
                    valid = false;
                } else {
                    isi.classList.remove('is-invalid');
                    document.getElementById('err-isi').classList.remove('show');
                }

                if (!kategori.value) {
                    kategori.classList.add('is-invalid');
                    document.getElementById('err-kategori').classList.add('show');
                    valid = false;
                } else {
                    kategori.classList.remove('is-invalid');
                    document.getElementById('err-kategori').classList.remove('show');
                }

                if (status.value === 'scheduled' && !tanggal.value) {
                    tanggal.classList.add('is-invalid');
                    showToast('Status Terjadwal wajib memiliki tanggal & waktu publikasi.', 'error');
                    valid = false;
                } else {
                    tanggal.classList.remove('is-invalid');
                }

                if (!valid) {
                    e.preventDefault(); // hanya dihentikan kalau tidak valid
                    showToast('Periksa kembali isian form yang ditandai merah.', 'error');
                }
                // valid -> form dikirim ke proses-berita.php, validasi akhir tetap di server
            });
        }

        // Draft tidak butuh tanggal, jadi kolomnya disembunyikan
        function toggleJadwalInput() {
            const status = document.getElementById('status_berita').value;
            const grup = document.getElementById('group-tanggal-publikasi');
            if (grup) grup.style.display = (status === 'draft') ? 'none' : '';
        }
        toggleJadwalInput();

        function bukaPreviewBerita() {
            const judul = document.getElementById('judul_berita').value.trim() || 'Judul Berita Belum Diisi';
            const isi = document.getElementById('isi_berita').value.trim() || 'Isi berita belum ditulis...';
            const status = document.getElementById('status_berita').value;

            document.getElementById('prev-judul').textContent = judul;
            document.getElementById('prev-isi').textContent = isi;

            const badge = document.getElementById('prev-status-badge');
            badge.className = 'badge';
            if (status === 'published') {
                badge.classList.add('badge-published');
                badge.textContent = 'Dipublikasikan';
            } else if (status === 'scheduled') {
                badge.classList.add('badge-scheduled');
                badge.textContent = 'Terjadwal';
            } else {
                badge.classList.add('badge-draft');
                badge.textContent = 'Draft';
            }

            const imgCont = document.getElementById('prev-img-container');
            if (currentImageDataURL) {
                document.getElementById('prev-img').src = currentImageDataURL;
                imgCont.style.display = 'block';
            } else {
                imgCont.style.display = 'none';
            }

            document.getElementById('modal-preview').classList.add('show');
        }

        // 11. Validasi Form Kategori & Ganti Password
        const formKelolaKategori = document.getElementById('form-kelola-kategori');
        if (formKelolaKategori) {
            formKelolaKategori.addEventListener('submit', function(e) {
                e.preventDefault();
                const nama = document.getElementById('nama_kategori');
                if (!nama.value.trim()) {
                    nama.classList.add('is-invalid');
                    document.getElementById('err-kategori-nama').classList.add('show');
                    return;
                }
                nama.classList.remove('is-invalid');
                document.getElementById('err-kategori-nama').classList.remove('show');
                showToast('Validasi Kategori lolos! Siap disimpan ke tabel categories.', 'success');
                this.reset();
            });
        }

        const formGantiPassword = document.getElementById('form-ganti-password');
        if (formGantiPassword) {
            formGantiPassword.addEventListener('submit', function(e) {
                e.preventDefault();
                const lama = document.getElementById('pass_lama').value;
                const baru = document.getElementById('pass_baru').value;
                const konf = document.getElementById('pass_konfirmasi').value;

                if (!lama || baru.length < 8 || baru !== konf) {
                    showToast('Pastikan password lama diisi, password baru min. 8 karakter, dan konfirmasi cocok.', 'error');
                    return;
                }
                showToast('Validasi Password lolos! Siap diproses Backend.', 'success');
                this.reset();
            });
        }

        // 12. Utilitas UI Lainnya
        function tutupModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('show');
        }

        function bukaModalAdmin() {
            const modal = document.getElementById('modal-admin');
            if (modal) modal.classList.add('show');
        }

        function setChartFilter(btn) {
            btn.parentElement.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
        }

        function filterStatusTab(btn, statusName) {
            btn.parentElement.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            showToast(`Filter status: ${statusName} (Menunggu data dari Backend)`, 'info');
        }

        function handleGlobalSearch(e) {
            e.preventDefault();
            const q = document.getElementById('global-search-input').value.trim();
            if (!q) return;
            window.location.href = 'berita.php';
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            let icon = 'fa-circle-info';
            if (type === 'success') icon = 'fa-circle-check';
            if (type === 'error') icon = 'fa-circle-exclamation';

            toast.innerHTML = `<i class="fa-solid ${icon}"></i><span>${message}</span>`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                toast.style.transition = 'all 0.25s ease';
                setTimeout(() => toast.remove(), 260);
            }, 3400);
        }

        // Pesan dari server (hasil proses-berita.php)
        <?php if ($pesan_sukses !== ''): ?>
        showToast(<?= json_encode($pesan_sukses, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, 'success');
        <?php endif; ?>
        <?php if ($pesan_error !== ''): ?>
        showToast(<?= json_encode($pesan_error, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, 'error');
        <?php endif; ?>
    </script>
</body>
</html>