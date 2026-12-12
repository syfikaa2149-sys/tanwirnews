<?php
require "includes/config.php"; // koneksi database -> $koneksi
require "includes/auth.php";   // pinjam penjaga pintu (sekaligus menyalakan session)
wajib_login();                 // belum punya gelang? langsung diusir ke login.php

// Jumlah komentar yang menunggu moderasi (untuk badge sidebar & lonceng)
require_once "includes/badge.php";
$komentar_menunggu = hitung_komentar_menunggu($koneksi);

// ------------------------------------------------------------
// BACKEND 2: data untuk halaman Pengumuman
// Pengumuman = berita yang kategorinya "Pengumuman" (tidak ada tabel khusus)
// ------------------------------------------------------------

// Token CSRF untuk form hapus (dicek ulang di proses-berita.php)
$csrf_token = buat_csrf_token();

// Pesan flash (tampil sekali, lalu dihapus)
$pesan_sukses = isset($_SESSION['pesan_sukses']) ? $_SESSION['pesan_sukses'] : '';
$pesan_error  = isset($_SESSION['pesan_error'])  ? $_SESSION['pesan_error']  : '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_error']);

// Mencegah XSS saat menampilkan data
function h($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Cari kategori "Pengumuman" (dikenali dari slug-nya)
$kategori_pengumuman = null;
$hasil_kat = mysqli_query($koneksi, "SELECT id, name FROM categories WHERE slug = 'pengumuman' LIMIT 1");
if ($hasil_kat) {
    $kategori_pengumuman = mysqli_fetch_assoc($hasil_kat);
}
$id_kategori = $kategori_pengumuman ? (int) $kategori_pengumuman['id'] : 0;

// Filter, pencarian, pagination (dari URL: ?status=&q=&page=)
$per_halaman   = 10;
$status_valid  = ['published', 'draft', 'scheduled'];
$filter_status = (isset($_GET['status']) && in_array($_GET['status'], $status_valid, true)) ? $_GET['status'] : '';
$cari          = isset($_GET['q']) ? trim($_GET['q']) : '';
$halaman       = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

$jumlah           = ['semua' => 0, 'published' => 0, 'draft' => 0, 'scheduled' => 0];
$daftar_pengumuman = [];
$total_hasil      = 0;
$total_halaman    = 1;
$offset           = 0;

if ($id_kategori > 0) {
    // Jumlah pengumuman per status (untuk angka di tombol filter)
    $stmt = mysqli_prepare($koneksi, "SELECT status, COUNT(*) AS total FROM news WHERE category_id = ? GROUP BY status");
    mysqli_stmt_bind_param($stmt, "i", $id_kategori);
    mysqli_stmt_execute($stmt);
    $hasil_jml = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($hasil_jml)) {
        $jumlah[$row['status']] = (int) $row['total'];
        $jumlah['semua'] += (int) $row['total'];
    }
    mysqli_stmt_close($stmt);

    // WHERE dinamis: selalu dibatasi ke kategori Pengumuman
    $where = ["n.category_id = ?"];
    $tipe  = 'i';
    $nilai = [$id_kategori];
    if ($filter_status !== '') {
        $where[] = "n.status = ?";
        $tipe   .= 's';
        $nilai[] = $filter_status;
    }
    if ($cari !== '') {
        $where[] = "n.title LIKE ?";
        $tipe   .= 's';
        $nilai[] = '%' . addcslashes($cari, '%_\\') . '%';
    }
    $sql_where = 'WHERE ' . implode(' AND ', $where);

    // Total hasil -> jumlah halaman
    $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM news n $sql_where");
    mysqli_stmt_bind_param($stmt, $tipe, ...$nilai);
    mysqli_stmt_execute($stmt);
    $total_hasil = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    mysqli_stmt_close($stmt);

    $total_halaman = max(1, (int) ceil($total_hasil / $per_halaman));
    if ($halaman > $total_halaman) {
        $halaman = $total_halaman;
    }
    $offset = ($halaman - 1) * $per_halaman;

    // Ambil satu halaman pengumuman
    $stmt = mysqli_prepare($koneksi, "SELECT n.id, n.title, n.slug, n.status, n.published_at, n.created_at
                                      FROM news n
                                      $sql_where
                                      ORDER BY n.created_at DESC, n.id DESC
                                      LIMIT ? OFFSET ?");
    mysqli_stmt_bind_param($stmt, $tipe . 'ii', ...array_merge($nilai, [$per_halaman, $offset]));
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($hasil)) {
        $daftar_pengumuman[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$ada_filter = ($filter_status !== '' || $cari !== '');

// Membuat alamat pengumuman.php dengan filter yang sedang aktif (+ perubahan tertentu)
function url_pengumuman(array $ubah = []) {
    global $filter_status, $cari, $halaman;
    $q = array_merge(['status' => $filter_status, 'q' => $cari, 'page' => $halaman], $ubah);
    $q = array_filter($q, function ($v) { return $v !== '' && $v !== null; });
    return 'pengumuman.php' . ($q ? '?' . http_build_query($q) : '');
}

// Label & kelas badge untuk tiap status
$label_status = [
    'published' => ['Dipublikasikan', 'badge-published'],
    'scheduled' => ['Terjadwal',      'badge-scheduled'],
    'draft'     => ['Draft',          'badge-draft'],
];

// Tujuan tombol "Buat Pengumuman": form berita dengan kategori sudah terpilih
$url_buat = $id_kategori > 0 ? 'form-berita.php?kategori=' . $id_kategori : 'kategori.php';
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
                    <button class="nav-item" id="btn-menu-berita" onclick="toggleSubmenu('submenu-berita', this)">
                        <span class="nav-left"><i class="fa-solid fa-newspaper"></i> Kelola Berita</span>
                        <i class="fa-solid fa-chevron-down chevron"></i>
                    </button>
                    <div id="submenu-berita" class="submenu">
                        <button class="submenu-item" data-target="page-berita" onclick="navigateTo('page-berita', this)">
                            <i class="fa-solid fa-circle-dot"></i> Daftar Berita
                        </button>
                        <button class="submenu-item" data-target="page-form-berita" onclick="bukaFormBerita()">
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

                <button class="nav-item active" data-target="page-pengumuman" onclick="navigateTo('page-pengumuman', this)">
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
                     VIEW 7: PENGUMUMAN
                     ========================================== -->
                <section id="page-pengumuman" class="page-section active">
                    <div class="page-header-row">
                        <div class="page-title-box">
                            <h2>Pengumuman Pondok</h2>
                            <p>Kelola informasi pengumuman penting dan edaran resmi pondok.</p>
                        </div>
                        <button class="btn btn-primary" onclick="location.href='<?= h($url_buat) ?>'">
                            <i class="fa-solid fa-bullhorn"></i> Buat Pengumuman
                        </button>
                    </div>

                    <div class="card">
                        <?php if ($id_kategori === 0): ?>
                        <div class="card-body">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fa-solid fa-bullhorn"></i></div>
                                <h4>Kategori Pengumuman Belum Ada</h4>
                                <p>Pengumuman adalah berita dengan kategori <strong>Pengumuman</strong>. Buat kategori tersebut dulu di menu Kelola Kategori.</p>
                                <button class="btn btn-primary" onclick="location.href='kategori.php'">
                                    <i class="fa-solid fa-tags"></i> Buka Kelola Kategori
                                </button>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="table-toolbar">
                            <div class="filter-pills">
                                <button type="button" class="filter-pill <?= $filter_status === '' ? 'active' : '' ?>" onclick="location.href='<?= h(url_pengumuman(['status' => '', 'page' => 1])) ?>'">Semua (<?= $jumlah['semua'] ?>)</button>
                                <button type="button" class="filter-pill <?= $filter_status === 'published' ? 'active' : '' ?>" onclick="location.href='<?= h(url_pengumuman(['status' => 'published', 'page' => 1])) ?>'">Dipublikasikan (<?= $jumlah['published'] ?>)</button>
                                <button type="button" class="filter-pill <?= $filter_status === 'draft' ? 'active' : '' ?>" onclick="location.href='<?= h(url_pengumuman(['status' => 'draft', 'page' => 1])) ?>'">Draft (<?= $jumlah['draft'] ?>)</button>
                                <button type="button" class="filter-pill <?= $filter_status === 'scheduled' ? 'active' : '' ?>" onclick="location.href='<?= h(url_pengumuman(['status' => 'scheduled', 'page' => 1])) ?>'">Terjadwal (<?= $jumlah['scheduled'] ?>)</button>
                            </div>
                            <form class="toolbar-controls" method="GET" action="pengumuman.php">
                                <input type="hidden" name="status" value="<?= h($filter_status) ?>">
                                <input type="text" class="input-control" name="q" value="<?= h($cari) ?>" placeholder="Cari judul pengumuman... (tekan Enter)">
                            </form>
                        </div>

                        <?php if (empty($daftar_pengumuman)): ?>
                        <div class="card-body">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fa-solid fa-bullhorn"></i></div>
                                <?php if ($ada_filter): ?>
                                <h4>Tidak Ada Pengumuman yang Cocok</h4>
                                <p>Coba ubah kata kunci atau status yang dipilih.</p>
                                <button class="btn btn-outline" onclick="location.href='pengumuman.php'">Hapus Filter</button>
                                <?php else: ?>
                                <h4>Belum Ada Pengumuman Aktif</h4>
                                <p>Gunakan form berita dengan kategori <strong>Pengumuman</strong> untuk menerbitkan informasi resmi.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">No</th>
                                        <th>Judul Pengumuman</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th style="width: 120px; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daftar_pengumuman as $i => $b): ?>
                                    <?php
                                        $st  = isset($label_status[$b['status']]) ? $label_status[$b['status']] : ['Draft', 'badge-draft'];
                                        $tgl = $b['published_at'] ? $b['published_at'] : $b['created_at'];
                                    ?>
                                    <tr>
                                        <td><?= $offset + $i + 1 ?></td>
                                        <td>
                                            <strong><?= h($b['title']) ?></strong>
                                            <div style="font-size: 11px; color: var(--text-muted);"><?= h($b['slug']) ?></div>
                                        </td>
                                        <td><span class="badge <?= h($st[1]) ?>"><?= h($st[0]) ?></span></td>
                                        <td><?= h(date('d M Y, H:i', strtotime($tgl))) ?></td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <button type="button" class="btn btn-outline" title="Ubah pengumuman" onclick="location.href='form-berita.php?id=<?= (int) $b['id'] ?>'">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="proses-berita.php" method="POST" style="display: inline;"
                                                  onsubmit="return confirm('Hapus pengumuman ini? Gambar ikut terhapus dan tindakan tidak bisa dibatalkan.');">
                                                <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="news_id" value="<?= (int) $b['id'] ?>">
                                                <button type="submit" class="btn btn-outline" style="color: #B91C1C;" title="Hapus pengumuman">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                        <div class="pagination-bar">
                            <span>Menampilkan <?= $total_hasil > 0 ? ($offset + 1) . '–' . min($offset + $per_halaman, $total_hasil) : 0 ?> dari <?= $total_hasil ?> pengumuman</span>
                            <div class="page-btns">
                                <?php if ($halaman > 1): ?>
                                <button type="button" class="page-btn" onclick="location.href='<?= h(url_pengumuman(['page' => $halaman - 1])) ?>'">&laquo; Sebelumnya</button>
                                <?php else: ?>
                                <button type="button" class="page-btn" disabled>&laquo; Sebelumnya</button>
                                <?php endif; ?>

                                <?php for ($hal = max(1, $halaman - 2); $hal <= min($total_halaman, $halaman + 2); $hal++): ?>
                                <button type="button" class="page-btn <?= $hal === $halaman ? 'active' : '' ?>" onclick="location.href='<?= h(url_pengumuman(['page' => $hal])) ?>'"><?= $hal ?></button>
                                <?php endfor; ?>

                                <?php if ($halaman < $total_halaman): ?>
                                <button type="button" class="page-btn" onclick="location.href='<?= h(url_pengumuman(['page' => $halaman + 1])) ?>'">Berikutnya &raquo;</button>
                                <?php else: ?>
                                <button type="button" class="page-btn" disabled>Berikutnya &raquo;</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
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
                e.preventDefault();
                let valid = true;

                const judul = document.getElementById('judul_berita');
                const isi = document.getElementById('isi_berita');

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

                if (!valid) {
                    showToast('Periksa kembali isian form yang ditandai merah.', 'error');
                    return;
                }

                showToast('Validasi Frontend lolos! Form siap diproses ke tabel news oleh Backend.', 'success');
            });
        }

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
            window.location.href = 'pengumuman.php?q=' + encodeURIComponent(q);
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

        // Pesan dari server
        <?php if ($pesan_sukses !== ''): ?>
        showToast(<?= json_encode($pesan_sukses, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, 'success');
        <?php endif; ?>
        <?php if ($pesan_error !== ''): ?>
        showToast(<?= json_encode($pesan_error, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, 'error');
        <?php endif; ?>
    </script>
</body>
</html>