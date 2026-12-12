<?php
// ============================================================
// BACKEND (Backend 2): Dashboard Admin
// Alur: cek login -> ambil data admin -> hitung statistik
//       -> ambil berita/komentar terbaru -> tampilkan di HTML
// Semua query di sini hanya MEMBACA data (SELECT).
// ============================================================
require "includes/config.php"; // membuka koneksi database -> variabel $koneksi
require "includes/auth.php";   // pinjam penjaga pintu (sekaligus menyalakan session)
wajib_login();                 // belum punya gelang? langsung diusir ke login.php

// Pengaman teks sebelum dicetak ke HTML (cegah XSS).
// function_exists: supaya tidak bentrok kalau fungsi h() dipindah ke file bersama nanti.
if (!function_exists('h')) {
    function h($teks) {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}

// Status berita -> [class badge, label] (class badge sudah dibuat Frontend 2)
function info_status($status) {
    if ($status === 'published') return ['badge-published', 'Dipublikasikan'];
    if ($status === 'scheduled') return ['badge-scheduled', 'Terjadwal'];
    return ['badge-draft', 'Draft'];
}

// Status komentar -> [class badge, label]
function info_status_komentar($status) {
    if ($status === 'disetujui') return ['badge-published', 'Disetujui'];
    if ($status === 'ditolak')   return ['badge-draft', 'Ditolak'];
    return ['badge-scheduled', 'Menunggu'];
}

// ------------------------------------------------------------
// 1. DATA ADMIN yang sedang login (untuk sapaan & profil di topbar)
// ------------------------------------------------------------
$uid  = (int) $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT nama_lengkap, role FROM users WHERE id = ? AND status = 'aktif'");
mysqli_stmt_bind_param($stmt, "i", $uid);
mysqli_stmt_execute($stmt);
$admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Akun sudah dihapus / dinonaktifkan tapi session masih hidup -> usir keluar
if (!$admin) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}
$nama_depan = explode(' ', trim($admin['nama_lengkap']))[0];
$label_role = ucfirst($admin['role']);   // 'admin' -> 'Admin', 'editor' -> 'Editor'

// ------------------------------------------------------------
// 2. STATISTIK untuk 4 kartu
//    COALESCE(..., 0) supaya hasilnya 0 (bukan NULL) saat tabel masih kosong
// ------------------------------------------------------------
$stat_berita = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*)                                   AS total,
            COALESCE(SUM(status = 'published'), 0)     AS terbit,
            COALESCE(SUM(status = 'draft'), 0)         AS draft,
            COALESCE(SUM(status = 'scheduled'), 0)     AS terjadwal,
            COALESCE(SUM(views), 0)                    AS dibaca
     FROM news"));

$stat_komentar = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*)                                   AS total,
            COALESCE(SUM(status = 'menunggu'), 0)      AS menunggu
     FROM comments"));

$total_berita      = (int) $stat_berita['total'];
$berita_terbit     = (int) $stat_berita['terbit'];
$berita_draft      = (int) $stat_berita['draft'];
$berita_terjadwal  = (int) $stat_berita['terjadwal'];
$total_dibaca      = (int) $stat_berita['dibaca'];   // jumlah views = "pengunjung" (belum ada tabel pengunjung)
$total_komentar    = (int) $stat_komentar['total'];
$komentar_menunggu = (int) $stat_komentar['menunggu'];

// ------------------------------------------------------------
// 3. DAFTAR untuk panel (masing-masing maksimal 5 baris)
// ------------------------------------------------------------
// Berita terpopuler: hanya yang sudah terbit, diurutkan dari views terbanyak
$berita_populer = mysqli_fetch_all(mysqli_query($koneksi,
    "SELECT n.id, n.title, n.views, c.name AS kategori
     FROM news n
     JOIN categories c ON c.id = n.category_id
     WHERE n.status = 'published'
     ORDER BY n.views DESC, n.created_at DESC
     LIMIT 3"), MYSQLI_ASSOC);

// Berita terbaru: semua status (admin boleh melihat draft)
$berita_terbaru = mysqli_fetch_all(mysqli_query($koneksi,
    "SELECT n.id, n.title, n.status, n.created_at, c.name AS kategori
     FROM news n
     JOIN categories c ON c.id = n.category_id
     ORDER BY n.created_at DESC
     LIMIT 5"), MYSQLI_ASSOC);

// Komentar terbaru beserta judul beritanya
$komentar_terbaru = mysqli_fetch_all(mysqli_query($koneksi,
    "SELECT cm.nama, cm.isi, cm.status, cm.created_at, n.title AS judul_berita
     FROM comments cm
     JOIN news n ON n.id = cm.news_id
     ORDER BY cm.created_at DESC
     LIMIT 5"), MYSQLI_ASSOC);

// ------------------------------------------------------------
// 4. KUNJUNGAN dari tabel `visits` (kolom: news_id, visited_at)
//    Satu baris = satu kali berita dibuka pengunjung
// ------------------------------------------------------------
date_default_timezone_set('Asia/Makassar');   // WITA, sama dengan jam di header dashboard

$total_kunjungan = (int) mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM visits"))[0];

// Jumlah kunjungan per tanggal untuk 365 hari terakhir (satu query saja)
$mulai = date('Y-m-d', strtotime('-364 days'));
$stmt  = mysqli_prepare($koneksi,
    "SELECT DATE(visited_at) AS tgl, COUNT(*) AS jml
     FROM visits
     WHERE visited_at >= ?
     GROUP BY DATE(visited_at)");
mysqli_stmt_bind_param($stmt, "s", $mulai);
mysqli_stmt_execute($stmt);
$hasil_visits = mysqli_stmt_get_result($stmt);
$harian = [];   // contoh: ['2026-11-28' => 14, '2026-11-27' => 9]
while ($baris = mysqli_fetch_assoc($hasil_visits)) {
    $harian[$baris['tgl']] = (int) $baris['jml'];
}
mysqli_stmt_close($stmt);

$kunjungan_hari_ini = $harian[date('Y-m-d')] ?? 0;

// Susun data per hari (dipakai untuk filter 7 hari & 30 hari)
function deret_harian($harian, $jumlah_hari) {
    $labels = []; $values = [];
    for ($i = $jumlah_hari - 1; $i >= 0; $i--) {
        $tgl      = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('d/m', strtotime($tgl));
        $values[] = $harian[$tgl] ?? 0;          // hari tanpa kunjungan = 0
    }
    return ['labels' => $labels, 'values' => $values];
}

// Susun data per minggu (filter 3 bulan = 13 minggu terakhir)
function deret_mingguan($harian, $jumlah_minggu) {
    $labels = []; $values = [];
    for ($w = $jumlah_minggu - 1; $w >= 0; $w--) {
        $total = 0;
        for ($d = 0; $d < 7; $d++) {
            $tgl    = date('Y-m-d', strtotime('-' . ($w * 7 + $d) . ' days'));
            $total += $harian[$tgl] ?? 0;
        }
        $labels[] = date('d/m', strtotime('-' . ($w * 7 + 6) . ' days'));   // tanggal awal minggu
        $values[] = $total;
    }
    return ['labels' => $labels, 'values' => $values];
}

// Susun data per bulan (filter 1 tahun = 12 bulan terakhir)
function deret_bulanan($harian, $jumlah_bulan) {
    $nama = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $labels = []; $values = [];
    for ($m = $jumlah_bulan - 1; $m >= 0; $m--) {
        $awal   = strtotime("first day of -$m months");
        $prefix = date('Y-m', $awal);
        $total  = 0;
        foreach ($harian as $tgl => $jml) {
            if (strpos($tgl, $prefix) === 0) $total += $jml;
        }
        $labels[] = $nama[(int) date('n', $awal) - 1] . ' ' . date('y', $awal);
        $values[] = $total;
    }
    return ['labels' => $labels, 'values' => $values];
}

$data_chart = [
    '7'   => deret_harian($harian, 7),
    '30'  => deret_harian($harian, 30),
    '90'  => deret_mingguan($harian, 13),
    '365' => deret_bulanan($harian, 12),
];
?>
<!DOCTYPE php>
<php lang="id">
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
    <style>
        /* Baris tengah: tinggi kartu mengikuti isinya (tidak ada ruang putih di bawah) */
        .mid-grid { align-items: start; }

        /* Baris bawah: tinggi baris mengikuti kartu "Aksi Cepat".
           Kartu Berita Terbaru & Komentar Terbaru tidak memanjang, isinya di-scroll. */
        .bottom-grid { align-items: stretch; }
        .bottom-grid > .card { display: flex; flex-direction: column; }
        .bottom-grid > .card > .card-body.scroll-body {
            flex: 1 1 0;
            min-height: 240px;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: #d1d5db transparent;
        }
        .scroll-body::-webkit-scrollbar { width: 6px; }
        .scroll-body::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 6px; }
        .scroll-body::-webkit-scrollbar-track { background: transparent; }

        /* Kartu Aksi Cepat: pas dengan isinya */
        .bottom-grid > .card > .card-body:not(.scroll-body) { flex: 0 0 auto; }
    </style>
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
                <button class="nav-item active" data-target="page-dashboard" onclick="navigateTo('page-dashboard', this)">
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
                    <span class="nav-badge" id="sidebar-komentar-badge"><?= $komentar_menunggu ?></span>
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
                        <span class="notif-badge" id="topbar-notif-badge"><?= $komentar_menunggu ?></span>
                    </button>

                    <!-- Profil Admin -->
                    <div class="profile-dropdown-wrap">
                        <div class="profile-trigger" onclick="toggleProfileDropdown()">
                            <div class="profile-avatar">
                                <i class="fa-solid fa-user-tie"></i>
                            </div>
                            <div class="profile-meta">
                                <div class="name"><?= h($nama_depan) ?> <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left: 2px;"></i></div>
                                <div class="role"><?= h($label_role) ?></div>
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
                     VIEW 1: DASHBOARD UTAMA
                     ========================================== -->
                <section id="page-dashboard" class="page-section active">
                    <div class="page-header-row">
                        <div class="page-title-box">
                            <h2>Dashboard</h2>
                            <p>Selamat datang kembali, <?= h($nama_depan) ?>!</p>
                        </div>
                        <div class="date-pill" id="live-date-pill">
                            <i class="fa-regular fa-calendar-days"></i>
                            <span id="live-clock-text">Memuat waktu...</span>
                        </div>
                    </div>

                    <!-- 4 Kartu Statistik (Nilai 0 / Kosong siap di-bind PHP) -->
                    <div class="stats-grid">
                        <div class="stat-card red">
                            <div class="stat-top">
                                <div class="stat-icon"><i class="fa-solid fa-file-lines"></i></div>
                                <div class="stat-info">
                                    <span class="label">Total Berita</span>
                                    <div class="value" id="stat-total-berita"><?= number_format($total_berita, 0, ',', '.') ?></div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> <?= $total_berita === 0 ? 'Belum ada data' : $berita_terbit . ' terbit, ' . $berita_draft . ' draft' ?></span>
                                </div>
                            </div>
                            <svg class="stat-wave" viewBox="0 0 200 40" preserveAspectRatio="none">
                                <path d="M0 30 Q 50 10, 100 25 T 200 15 L 200 40 L 0 40 Z" fill="#C40000"/>
                            </svg>
                        </div>

                        <div class="stat-card blue">
                            <div class="stat-top">
                                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                                <div class="stat-info">
                                    <span class="label">Total Pengunjung</span>
                                    <div class="value" id="stat-total-pengunjung"><?= number_format($total_kunjungan, 0, ',', '.') ?></div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> <?= number_format($kunjungan_hari_ini, 0, ',', '.') ?> hari ini</span>
                                </div>
                            </div>
                            <svg class="stat-wave" viewBox="0 0 200 40" preserveAspectRatio="none">
                                <path d="M0 28 Q 60 12, 120 26 T 200 12 L 200 40 L 0 40 Z" fill="#2563EB"/>
                            </svg>
                        </div>

                        <div class="stat-card orange">
                            <div class="stat-top">
                                <div class="stat-icon"><i class="fa-solid fa-comment-dots"></i></div>
                                <div class="stat-info">
                                    <span class="label">Total Komentar</span>
                                    <div class="value" id="stat-total-komentar"><?= number_format($total_komentar, 0, ',', '.') ?></div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> <?= $komentar_menunggu === 0 ? 'Tidak ada yang menunggu' : $komentar_menunggu . ' menunggu moderasi' ?></span>
                                </div>
                            </div>
                            <svg class="stat-wave" viewBox="0 0 200 40" preserveAspectRatio="none">
                                <path d="M0 32 Q 55 15, 110 28 T 200 14 L 200 40 L 0 40 Z" fill="#EA580C"/>
                            </svg>
                        </div>

                        <div class="stat-card purple">
                            <div class="stat-top">
                                <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                                <div class="stat-info">
                                    <span class="label">Berita Terjadwal</span>
                                    <div class="value" id="stat-berita-terjadwal"><?= number_format($berita_terjadwal, 0, ',', '.') ?></div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> <?= $berita_terjadwal === 0 ? 'Belum ada jadwal' : 'Menunggu waktu tayang' ?></span>
                                </div>
                            </div>
                            <svg class="stat-wave" viewBox="0 0 200 40" preserveAspectRatio="none">
                                <path d="M0 25 Q 50 35, 110 18 T 200 22 L 200 40 L 0 40 Z" fill="#7C3AED"/>
                            </svg>
                        </div>
                    </div>

                    <!-- Baris Tengah: Statistik Pengunjung & Berita Terpopuler -->
                    <div class="mid-grid">
                        <!-- Chart Skeleton -->
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fa-solid fa-chart-column"></i>
                                    <span>Statistik Pengunjung</span>
                                </div>
                                <div class="filter-pills">
                                    <button class="filter-pill" onclick="setChartFilter(this, '7')">7 Hari</button>
                                    <button class="filter-pill active" onclick="setChartFilter(this, '30')">30 Hari</button>
                                    <button class="filter-pill" onclick="setChartFilter(this, '90')">3 Bulan</button>
                                    <button class="filter-pill" onclick="setChartFilter(this, '365')">1 Tahun</button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-skeleton-box">
                                    <svg id="chart-visits" viewBox="0 0 600 180" style="width: 100%; height: 185px;"></svg>
                                    <div class="chart-empty-badge" id="chart-empty" style="display: none;">
                                        <i class="fa-solid fa-chart-line" style="color: var(--primary-red); margin-right: 4px;"></i>
                                        Belum ada kunjungan pada periode ini
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Berita Terpopuler -->
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fa-solid fa-star"></i>
                                    <span>Berita Terpopuler</span>
                                </div>
                                <button class="link-action" onclick="navigateTo('page-berita')">
                                    Lihat Semua <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (empty($berita_populer)): ?>
                                <div class="empty-state" style="padding: 36px 16px;">
                                    <div class="empty-icon"><i class="fa-solid fa-ranking-star"></i></div>
                                    <h4>Belum Ada Peringkat Berita</h4>
                                    <p>Daftar berita dengan jumlah pembaca tertinggi akan muncul otomatis setelah artikel diterbitkan.</p>
                                </div>
                                <?php else: ?>
                                <ol style="list-style: none; margin: 0; padding: 0;">
                                    <?php foreach ($berita_populer as $no => $b): ?>
                                    <li style="display: flex; gap: 12px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                                        <span style="font-weight: 700; color: var(--primary-red); width: 20px;"><?= $no + 1 ?></span>
                                        <div style="flex: 1; min-width: 0;">
                                            <div style="font-size: 13.5px; font-weight: 600; line-height: 1.35;"><?= h($b['title']) ?></div>
                                            <div style="font-size: 12px; color: var(--text-muted);"><?= h($b['kategori']) ?></div>
                                        </div>
                                        <span style="font-size: 12px; color: var(--text-muted); white-space: nowrap;">
                                            <i class="fa-regular fa-eye"></i> <?= number_format((int) $b['views'], 0, ',', '.') ?>
                                        </span>
                                    </li>
                                    <?php endforeach; ?>
                                </ol>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Baris Bawah: Berita Terbaru, Komentar Terbaru, Aksi Cepat -->
                    <div class="bottom-grid">
                        <!-- Card Header Merah: Berita Terbaru -->
                        <div class="card">
                            <div class="card-header-red">
                                <div class="title">
                                    <i class="fa-regular fa-newspaper"></i>
                                    <span>Berita Terbaru</span>
                                </div>
                                <button class="link-white" onclick="navigateTo('page-berita')">
                                    Lihat Semua <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                            <div class="card-body scroll-body">
                                <?php if (empty($berita_terbaru)): ?>
                                <div class="empty-state" style="padding: 32px 14px;">
                                    <div class="empty-icon"><i class="fa-regular fa-folder-open"></i></div>
                                    <h4>Belum Ada Berita</h4>
                                    <p>Data berita dari tabel <code>news</code> belum tersedia.</p>
                                    <button class="btn btn-primary btn-sm" onclick="bukaFormBerita()">
                                        <i class="fa-solid fa-plus"></i> Tulis Berita
                                    </button>
                                </div>
                                <?php else: ?>
                                <ul style="list-style: none; margin: 0; padding: 0;">
                                    <?php foreach ($berita_terbaru as $b): ?>
                                    <?php [$kelas_badge, $label_badge] = info_status($b['status']); ?>
                                    <li style="display: flex; gap: 12px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                                        <div style="flex: 1; min-width: 0;">
                                            <a href="form-berita.php?id=<?= (int) $b['id'] ?>" style="font-size: 13.5px; font-weight: 600; line-height: 1.35; color: inherit; text-decoration: none;"><?= h($b['title']) ?></a>
                                            <div style="font-size: 12px; color: var(--text-muted);">
                                                <?= h($b['kategori']) ?> &bull; <?= h(date('d/m/Y H:i', strtotime($b['created_at']))) ?>
                                            </div>
                                        </div>
                                        <span class="badge <?= $kelas_badge ?>"><?= $label_badge ?></span>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Card Header Merah: Komentar Terbaru -->
                        <div class="card">
                            <div class="card-header-red">
                                <div class="title">
                                    <i class="fa-regular fa-comments"></i>
                                    <span>Komentar Terbaru</span>
                                </div>
                                <button class="link-white" onclick="navigateTo('page-komentar')">
                                    Lihat Semua <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                            <div class="card-body scroll-body">
                                <?php if (empty($komentar_terbaru)): ?>
                                <div class="empty-state" style="padding: 32px 14px;">
                                    <div class="empty-icon"><i class="fa-regular fa-comment-dots"></i></div>
                                    <h4>Belum Ada Komentar</h4>
                                    <p>Komentar pengunjung yang menunggu moderasi akan tampil di panel ini.</p>
                                </div>
                                <?php else: ?>
                                <ul style="list-style: none; margin: 0; padding: 0;">
                                    <?php foreach ($komentar_terbaru as $k): ?>
                                    <?php [$kelas_badge, $label_badge] = info_status_komentar($k['status']); ?>
                                    <li style="display: flex; gap: 12px; align-items: flex-start; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                                        <div style="flex: 1; min-width: 0;">
                                            <div style="font-size: 13.5px; font-weight: 600;"><?= h($k['nama']) ?></div>
                                            <div style="font-size: 13px; line-height: 1.4;"><?= h(mb_strimwidth($k['isi'], 0, 80, '...', 'UTF-8')) ?></div>
                                            <div style="font-size: 12px; color: var(--text-muted);">pada <?= h(mb_strimwidth($k['judul_berita'], 0, 40, '...', 'UTF-8')) ?></div>
                                        </div>
                                        <span class="badge <?= $kelas_badge ?>"><?= $label_badge ?></span>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Card Header Merah: Aksi Cepat -->
                        <div class="card">
                            <div class="card-header-red">
                                <div class="title">
                                    <i class="fa-solid fa-bolt"></i>
                                    <span>Aksi Cepat</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="quick-actions-grid">
                                    <button class="qa-btn red" onclick="bukaFormBerita()">
                                        <div class="qa-icon"><i class="fa-solid fa-file-circle-plus"></i></div>
                                        <span>Tambah Berita</span>
                                    </button>
                                    <button class="qa-btn amber" onclick="navigateTo('page-kategori')">
                                        <div class="qa-icon"><i class="fa-solid fa-folder-plus"></i></div>
                                        <span>Kelola Kategori</span>
                                    </button>
                                    <button class="qa-btn blue" onclick="navigateTo('page-komentar')">
                                        <div class="qa-icon"><i class="fa-solid fa-comments"></i></div>
                                        <span>Lihat Komentar</span>
                                    </button>
                                    <button class="qa-btn green" onclick="navigateTo('page-galeri')">
                                        <div class="qa-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                                        <span>Upload Foto</span>
                                    </button>
                                    <button class="qa-btn purple" onclick="navigateTo('page-jadwal')">
                                        <div class="qa-icon"><i class="fa-solid fa-calendar-check"></i></div>
                                        <span>Jadwal Publikasi</span>
                                    </button>
                                    <button class="qa-btn cyan" onclick="navigateTo('page-backup')">
                                        <div class="qa-icon"><i class="fa-solid fa-server"></i></div>
                                        <span>Backup Database</span>
                                    </button>
                                </div>
                            </div>
                        </div>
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
    window.location.href = 'logout.php';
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

        function setChartFilter(btn, range) {
            btn.parentElement.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            renderChart(range);   // gambar ulang grafik sesuai periode yang dipilih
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

            toast.innerphp = `<i class="fa-solid ${icon}"></i><span>${message}</span>`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                toast.style.transition = 'all 0.25s ease';
                setTimeout(() => toast.remove(), 260);
            }, 3400);
        }
    </script>

    <!-- ==========================================
         BACKEND: Data & penggambar grafik statistik pengunjung
         Data berasal dari tabel `visits` (dihitung di bagian atas file ini)
         ========================================== -->
    <script>
        const DATA_CHART = <?= json_encode($data_chart, JSON_UNESCAPED_UNICODE) ?>;

        // Pembulatan sumbu Y ke angka "rapi" (1, 2, 5, 10, 20, 50, ...)
        function niceMax(v) {
            if (v <= 4) return 4;
            const pangkat = Math.pow(10, Math.floor(Math.log10(v)));
            for (const k of [1, 2, 5, 10]) {
                if (v <= k * pangkat) return k * pangkat;
            }
            return 10 * pangkat;
        }

        function renderChart(range) {
            const svg = document.getElementById('chart-visits');
            const emptyBadge = document.getElementById('chart-empty');
            const data = DATA_CHART[range];
            if (!svg || !data) return;

            const labels = data.labels, values = data.values, n = values.length;
            const total = values.reduce((a, b) => a + b, 0);
            const maks = niceMax(Math.max(...values));
            const X0 = 55, X1 = 575, Y0 = 155, TINGGI = 135;   // area gambar di dalam viewBox 600x180

            const x = i => n === 1 ? (X0 + X1) / 2 : X0 + (X1 - X0) * i / (n - 1);
            const y = v => Y0 - (v / maks) * TINGGI;

            let out = '';

            // Garis bantu horizontal + angka sumbu Y (0, 25%, 50%, 75%, 100%)
            for (let g = 0; g <= 4; g++) {
                const nilai = maks * g / 4;
                const yy = y(nilai);
                out += `<line x1="45" y1="${yy}" x2="585" y2="${yy}" stroke="${g === 0 ? '#CBD5E1' : '#E2E8F0'}" ${g === 0 ? 'stroke-width="1.5"' : 'stroke-dasharray="4"'}/>`;
                out += `<text x="35" y="${yy + 4}" text-anchor="end" font-size="10" fill="#94A3B8">${Math.round(nilai)}</text>`;
            }

            // Area + garis data
            const titik = values.map((v, i) => `${x(i)},${y(v)}`).join(' ');
            out += `<polygon points="${x(0)},${Y0} ${titik} ${x(n - 1)},${Y0}" fill="#C40000" opacity="0.08"/>`;
            out += `<polyline points="${titik}" fill="none" stroke="#C40000" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>`;

            // Titik data + tooltip saat kursor diarahkan
            values.forEach((v, i) => {
                const kecil = n <= 14;
                out += `<circle cx="${x(i)}" cy="${y(v)}" r="${kecil ? 3.5 : 6}" fill="${kecil ? '#C40000' : 'transparent'}"><title>${labels[i]}: ${v} kunjungan</title></circle>`;
            });

            // Label sumbu X: tampilkan maksimal ~7 label supaya tidak bertumpuk
            const langkah = Math.max(1, Math.ceil(n / 7));
            labels.forEach((lb, i) => {
                if (i % langkah === 0 || i === n - 1) {
                    out += `<text x="${x(i)}" y="172" text-anchor="middle" font-size="10" fill="#94A3B8">${lb}</text>`;
                }
            });

            svg.innerHTML = out;
            if (emptyBadge) emptyBadge.style.display = total === 0 ? '' : 'none';
        }

        renderChart('30');   // tampilan awal = filter "30 Hari" (yang aktif)
    </script>
</body>
</php>