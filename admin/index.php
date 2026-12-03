<?php
require "includes/auth.php";   // pinjam penjaga pintu (sekaligus menyalakan session)
wajib_login();                 // belum punya gelang? langsung diusir ke login.php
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
                    <span class="nav-badge" id="sidebar-komentar-badge">0</span>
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
                        <span class="notif-badge" id="topbar-notif-badge">0</span>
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
                     VIEW 1: DASHBOARD UTAMA
                     ========================================== -->
                <section id="page-dashboard" class="page-section active">
                    <div class="page-header-row">
                        <div class="page-title-box">
                            <h2>Dashboard</h2>
                            <p>Selamat datang kembali, Admin TanwirNews!</p>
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
                                    <div class="value" id="stat-total-berita">0</div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> Belum ada data</span>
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
                                    <div class="value" id="stat-total-pengunjung">0</div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> Menunggu integrasi</span>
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
                                    <div class="value" id="stat-total-komentar">0</div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> Belum ada data</span>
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
                                    <div class="value" id="stat-berita-terjadwal">0</div>
                                    <span class="trend"><i class="fa-solid fa-minus"></i> Belum ada jadwal</span>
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
                                    <button class="filter-pill" onclick="setChartFilter(this)">7 Hari</button>
                                    <button class="filter-pill active" onclick="setChartFilter(this)">30 Hari</button>
                                    <button class="filter-pill" onclick="setChartFilter(this)">3 Bulan</button>
                                    <button class="filter-pill" onclick="setChartFilter(this)">1 Tahun</button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-skeleton-box">
                                    <svg viewBox="0 0 600 180" style="width: 100%; height: 185px;">
                                        <!-- Grid Lines -->
                                        <line x1="45" y1="20" x2="585" y2="20" stroke="#E2E8F0" stroke-dasharray="4"/>
                                        <line x1="45" y1="55" x2="585" y2="55" stroke="#E2E8F0" stroke-dasharray="4"/>
                                        <line x1="45" y1="90" x2="585" y2="90" stroke="#E2E8F0" stroke-dasharray="4"/>
                                        <line x1="45" y1="125" x2="585" y2="125" stroke="#E2E8F0" stroke-dasharray="4"/>
                                        <line x1="45" y1="155" x2="585" y2="155" stroke="#CBD5E1" stroke-width="1.5"/>
                                        
                                        <!-- Y Axis Labels -->
                                        <text x="35" y="24" text-anchor="end" font-size="10" fill="#94A3B8">100</text>
                                        <text x="35" y="59" text-anchor="end" font-size="10" fill="#94A3B8">75</text>
                                        <text x="35" y="94" text-anchor="end" font-size="10" fill="#94A3B8">50</text>
                                        <text x="35" y="129" text-anchor="end" font-size="10" fill="#94A3B8">25</text>
                                        <text x="35" y="158" text-anchor="end" font-size="10" fill="#94A3B8">0</text>

                                        <!-- Baseline Flat Line (0 Data) -->
                                        <line x1="55" y1="155" x2="575" y2="155" stroke="#C40000" stroke-width="2.5"/>
                                        <circle cx="55" cy="155" r="3.5" fill="#C40000"/>
                                        <circle cx="185" cy="155" r="3.5" fill="#C40000"/>
                                        <circle cx="315" cy="155" r="3.5" fill="#C40000"/>
                                        <circle cx="445" cy="155" r="3.5" fill="#C40000"/>
                                        <circle cx="575" cy="155" r="3.5" fill="#C40000"/>

                                        <!-- X Axis Labels -->
                                        <text x="55" y="172" text-anchor="middle" font-size="10" fill="#94A3B8">Minggu 1</text>
                                        <text x="185" y="172" text-anchor="middle" font-size="10" fill="#94A3B8">Minggu 2</text>
                                        <text x="315" y="172" text-anchor="middle" font-size="10" fill="#94A3B8">Minggu 3</text>
                                        <text x="445" y="172" text-anchor="middle" font-size="10" fill="#94A3B8">Minggu 4</text>
                                        <text x="575" y="172" text-anchor="middle" font-size="10" fill="#94A3B8">Hari Ini</text>
                                    </svg>
                                    <div class="chart-empty-badge">
                                        <i class="fa-solid fa-chart-line" style="color: var(--primary-red); margin-right: 4px;"></i>
                                        Grafik siap dihubungkan ke data statistik pengunjung (Backend)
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
                                <div class="empty-state" style="padding: 36px 16px;">
                                    <div class="empty-icon"><i class="fa-solid fa-ranking-star"></i></div>
                                    <h4>Belum Ada Peringkat Berita</h4>
                                    <p>Daftar berita dengan jumlah pembaca tertinggi akan muncul otomatis setelah artikel diterbitkan.</p>
                                </div>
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
                            <div class="card-body">
                                <div class="empty-state" style="padding: 32px 14px;">
                                    <div class="empty-icon"><i class="fa-regular fa-folder-open"></i></div>
                                    <h4>Belum Ada Berita</h4>
                                    <p>Data berita dari tabel <code>news</code> belum tersedia.</p>
                                    <button class="btn btn-primary btn-sm" onclick="bukaFormBerita()">
                                        <i class="fa-solid fa-plus"></i> Tulis Berita
                                    </button>
                                </div>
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
                            <div class="card-body">
                                <div class="empty-state" style="padding: 32px 14px;">
                                    <div class="empty-icon"><i class="fa-regular fa-comment-dots"></i></div>
                                    <h4>Belum Ada Komentar</h4>
                                    <p>Komentar pengunjung yang menunggu moderasi akan tampil di panel ini.</p>
                                </div>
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
</body>
</php>
