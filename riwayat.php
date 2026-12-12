<?php
require "includes/auth.php";
require "includes/config.php";
wajib_login();

// Jumlah komentar yang menunggu moderasi (untuk badge sidebar & lonceng)
require_once "includes/badge.php";
$komentar_menunggu = hitung_komentar_menunggu($koneksi);

// Mencegah XSS saat menampilkan data
function h($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/* ============================================================
   BACKEND 2: QUERY ACTIVITY LOGS + FILTER AKSI + PENCARIAN + PAGINATION
   Parameter URL: ?aksi=&q=&hal=
   ============================================================ */

// Filter aksi (hanya nilai yang ada di enum database yang diterima)
$allowed_aksi = ['login', 'logout', 'tambah', 'ubah', 'hapus'];
$filter_aksi  = isset($_GET['aksi']) ? trim($_GET['aksi']) : '';
if ($filter_aksi !== '' && !in_array($filter_aksi, $allowed_aksi, true)) {
    $filter_aksi = '';
}

// Pencarian: keterangan, nama tabel, username, atau nama lengkap pengguna
$cari = isset($_GET['q']) ? trim($_GET['q']) : '';

$per_page = 15;
$halaman  = isset($_GET['hal']) ? max(1, (int) $_GET['hal']) : 1;

// Susun WHERE secara dinamis (tetap memakai prepared statement)
$where = [];
$tipe  = '';
$nilai = [];
if ($filter_aksi !== '') {
    $where[] = "al.aksi = ?";
    $tipe   .= 's';
    $nilai[] = $filter_aksi;
}
if ($cari !== '') {
    $where[] = "(al.keterangan LIKE ? OR al.nama_tabel LIKE ? OR u.username LIKE ? OR u.nama_lengkap LIKE ?)";
    $tipe   .= 'ssss';
    $like    = '%' . addcslashes($cari, '%_\\') . '%';
    array_push($nilai, $like, $like, $like, $like);
}
$sql_where = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Hitung total hasil -> jumlah halaman
$stmt_count = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total
                                        FROM activity_logs al
                                        LEFT JOIN users u ON al.user_id = u.id
                                        $sql_where");
if ($nilai) {
    mysqli_stmt_bind_param($stmt_count, $tipe, ...$nilai);
}
mysqli_stmt_execute($stmt_count);
$total_rows = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_count))['total'];
mysqli_stmt_close($stmt_count);

$total_halaman = max(1, (int) ceil($total_rows / $per_page));
if ($halaman > $total_halaman) {   // ?hal= melebihi batas -> pakai halaman terakhir
    $halaman = $total_halaman;
}
$offset = ($halaman - 1) * $per_page;

// Ambil satu halaman log (terbaru di atas; id dipakai sebagai pembeda kalau waktunya sama)
$stmt = mysqli_prepare($koneksi, "SELECT al.id, al.aksi, al.nama_tabel, al.record_id, al.keterangan, al.created_at,
                                         u.username, u.nama_lengkap
                                  FROM activity_logs al
                                  LEFT JOIN users u ON al.user_id = u.id
                                  $sql_where
                                  ORDER BY al.created_at DESC, al.id DESC
                                  LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, $tipe . 'ii', ...array_merge($nilai, [$per_page, $offset]));
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$logs = [];
while ($row = mysqli_fetch_assoc($hasil)) {
    $logs[] = $row;
}
mysqli_stmt_close($stmt);

$ada_filter = ($filter_aksi !== '' || $cari !== '');

// Membuat alamat riwayat.php dengan filter yang sedang aktif (+ perubahan tertentu)
function url_riwayat(array $ubah = []) {
    global $filter_aksi, $cari, $halaman;
    $q = array_merge(['aksi' => $filter_aksi, 'q' => $cari, 'hal' => $halaman], $ubah);
    $q = array_filter($q, function ($v) { return $v !== '' && $v !== null; });
    return 'riwayat.php' . ($q ? '?' . http_build_query($q) : '');
}

function badge_aksi($aksi) {
    switch ($aksi) {
        case 'login':  return 'badge-published';
        case 'tambah': return 'badge-scheduled';
        default:       return 'badge-draft';   // ubah, hapus, logout: pakai yang sudah ada di style.css
    }
}

// Warna tambahan supaya hapus dan logout mudah dibedakan dari "ubah"
function style_aksi($aksi) {
    switch ($aksi) {
        case 'hapus':  return 'background: #FEE2E2; color: #B91C1C;';
        case 'logout': return 'background: #E2E8F0; color: #475569;';
        default:       return '';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Aktivitas - TanwirNews</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div id="admin-app" class="app-wrapper">
    <div id="sidebar-overlay" class="sidebar-overlay" onclick="toggleSidebar(false)"></div>

    <!-- SIDEBAR -->
    <aside id="sidebar" class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="fa-solid fa-fire-flame-curved"></i></div>
            <div class="brand-info">
                <h1>TanwirNews</h1>
                <span>Berita • Informasi • Inspirasi</span>
            </div>
        </div>

        <nav class="sidebar-menu">
            <button class="nav-item" data-target="page-dashboard" onclick="navigateTo('page-dashboard', this)">
                <span class="nav-left"><i class="fa-solid fa-house"></i> Dashboard</span>
            </button>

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

            <button class="nav-item" data-target="page-pengumuman" onclick="navigateTo('page-pengumuman', this)">
                <span class="nav-left"><i class="fa-solid fa-bullhorn"></i> Pengumuman</span>
            </button>

            <button class="nav-item" data-target="page-jadwal" onclick="navigateTo('page-jadwal', this)">
                <span class="nav-left"><i class="fa-solid fa-calendar-days"></i> Jadwal Publikasi</span>
            </button>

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

            <button class="nav-item active" data-target="page-riwayat" onclick="navigateTo('page-riwayat', this)">
                <span class="nav-left"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</span>
            </button>

            <button class="nav-item" data-target="page-backup" onclick="navigateTo('page-backup', this)">
                <span class="nav-left"><i class="fa-solid fa-database"></i> Backup Database</span>
            </button>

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

        <div class="sidebar-mosque-art" aria-hidden="true">
            <svg viewBox="0 0 300 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <rect x="28" y="34" width="12" height="86" fill="#000000"/>
                <path d="M26 34 L34 14 L42 34 Z" fill="#000000"/>
                <circle cx="34" cy="11" r="2.5" fill="#000000"/>
                <rect x="25" y="54" width="18" height="3" fill="#000000"/>
                <rect x="25" y="78" width="18" height="3" fill="#000000"/>
                <path d="M55 72 C55 52, 95 52, 95 72 Z" fill="#000000"/>
                <rect x="52" y="72" width="46" height="48" fill="#000000"/>
                <path d="M100 66 C100 22, 200 22, 200 66 Z" fill="#000000"/>
                <rect x="148" y="12" width="4" height="14" fill="#000000"/>
                <circle cx="150" cy="10" r="3.5" fill="#000000"/>
                <rect x="94" y="66" width="112" height="54" fill="#000000"/>
                <path d="M205 72 C205 52, 245 52, 245 72 Z" fill="#000000"/>
                <rect x="202" y="72" width="46" height="48" fill="#000000"/>
                <rect x="260" y="34" width="12" height="86" fill="#000000"/>
                <path d="M258 34 L266 14 L274 34 Z" fill="#000000"/>
                <circle cx="266" cy="11" r="2.5" fill="#000000"/>
                <rect x="257" y="54" width="18" height="3" fill="#000000"/>
                <rect x="257" y="78" width="18" height="3" fill="#000000"/>
                <path d="M136 120 L136 92 C136 80, 164 80, 164 92 L164 120 Z" fill="#680000"/>
                <path d="M68 120 L68 98 C68 90, 82 90, 82 98 L82 120 Z" fill="#680000"/>
                <path d="M218 120 L218 98 C218 90, 232 90, 232 98 L232 120 Z" fill="#680000"/>
            </svg>
        </div>
    </aside>

    <!-- MAIN AREA -->
    <div class="main-area">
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
                <button class="notif-btn" title="Notifikasi Sistem" onclick="showToast('Tidak ada notifikasi baru dari server.', 'info')">
                    <i class="fa-regular fa-bell"></i>
                    <span class="notif-badge" id="topbar-notif-badge"><?= (int) $komentar_menunggu ?></span>
                </button>
                <div class="profile-dropdown-wrap">
                    <div class="profile-trigger" onclick="toggleProfileDropdown()">
                        <div class="profile-avatar"><i class="fa-solid fa-user-tie"></i></div>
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

        <main class="content-body">
            <section id="page-riwayat" class="page-section active">
                <div class="page-header-row">
                    <div class="page-title-box">
                        <h2>Riwayat Aktivitas Admin</h2>
                        <p>Log aktivitas login, penambahan, perubahan, dan penghapusan data.</p>
                    </div>
                </div>

                <!-- Filter Aksi + Pencarian -->
                <div class="filter-pills" style="margin-bottom: 18px;">
                    <a href="<?= h(url_riwayat(['aksi' => '', 'hal' => 1])) ?>" class="filter-pill <?= $filter_aksi === '' ? 'active' : '' ?>">Semua</a>
                    <a href="<?= h(url_riwayat(['aksi' => 'login', 'hal' => 1])) ?>" class="filter-pill <?= $filter_aksi === 'login' ? 'active' : '' ?>">Login</a>
                    <a href="<?= h(url_riwayat(['aksi' => 'logout', 'hal' => 1])) ?>" class="filter-pill <?= $filter_aksi === 'logout' ? 'active' : '' ?>">Logout</a>
                    <a href="<?= h(url_riwayat(['aksi' => 'tambah', 'hal' => 1])) ?>" class="filter-pill <?= $filter_aksi === 'tambah' ? 'active' : '' ?>">Tambah</a>
                    <a href="<?= h(url_riwayat(['aksi' => 'ubah', 'hal' => 1])) ?>" class="filter-pill <?= $filter_aksi === 'ubah' ? 'active' : '' ?>">Ubah</a>
                    <a href="<?= h(url_riwayat(['aksi' => 'hapus', 'hal' => 1])) ?>" class="filter-pill <?= $filter_aksi === 'hapus' ? 'active' : '' ?>">Hapus</a>
                </div>
                <form method="GET" action="riwayat.php" style="margin-bottom: 18px;">
                    <input type="hidden" name="aksi" value="<?= h($filter_aksi) ?>">
                    <input type="text" class="input-control" name="q" value="<?= h($cari) ?>" placeholder="Cari keterangan, tabel, atau pengguna... (tekan Enter)" style="width: 100%; max-width: 380px;">
                </form>

                <div class="card">
                    <?php if (empty($logs)): ?>
                        <div class="card-body">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                                <h4><?= $ada_filter ? 'Tidak Ada Log yang Cocok' : 'Belum Ada Catatan Aktivitas' ?></h4>
                                <p>
                                    <?php if ($ada_filter): ?>
                                        Coba ubah kata kunci atau jenis aksi yang dipilih.
                                        <a href="riwayat.php">Hapus filter</a>
                                    <?php else: ?>
                                        Log audit sistem akan tercatat secara otomatis setelah ada aktivitas.
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Waktu</th>
                                        <th>Pengguna</th>
                                        <th>Aksi</th>
                                        <th>Tabel</th>
                                        <th>ID</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = $offset + 1;
                                    foreach ($logs as $log):
                                        $nama = $log['nama_lengkap'] ?: ($log['username'] ?: 'Sistem');
                                        $username = $log['username'] ? '@' . $log['username'] : '-';
                                        $waktu = date('d M Y, H:i', strtotime($log['created_at']));
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td style="white-space: nowrap; font-size: 12.5px;"><?= $waktu ?></td>
                                        <td>
                                            <div style="font-weight: 600;"><?= htmlspecialchars($nama) ?></div>
                                            <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($username) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge <?= badge_aksi($log['aksi']) ?>" style="<?= style_aksi($log['aksi']) ?>">
                                                <?= htmlspecialchars(ucfirst($log['aksi'])) ?>
                                            </span>
                                        </td>
                                        <td style="font-size: 12.5px;"><?= htmlspecialchars($log['nama_tabel'] ?: '-') ?></td>
                                        <td><?= $log['record_id'] !== null ? (int)$log['record_id'] : '-' ?></td>
                                        <td>
                                            <div style="max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($log['keterangan'] ?? '') ?>">
                                                <?= htmlspecialchars($log['keterangan'] ?: '-') ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="pagination-bar">
                            <div>
                                Menampilkan <?= $total_rows > 0 ? ($offset + 1) . '–' . ($offset + count($logs)) : 0 ?> dari <?= $total_rows ?> log
                                <?php if ($filter_aksi !== ''): ?>
                                    (aksi: <strong><?= h($filter_aksi) ?></strong>)
                                <?php endif; ?>
                                <?php if ($cari !== ''): ?>
                                    (kata kunci: <strong><?= h($cari) ?></strong>)
                                <?php endif; ?>
                            </div>
                            <div class="page-btns">
                                <?php if ($halaman > 1): ?>
                                    <a class="page-btn" href="<?= h(url_riwayat(['hal' => $halaman - 1])) ?>">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </a>
                                <?php endif; ?>

                                <?php for ($i = max(1, $halaman - 2); $i <= min($total_halaman, $halaman + 2); $i++): ?>
                                    <a class="page-btn <?= $i === $halaman ? 'active' : '' ?>" href="<?= h(url_riwayat(['hal' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>

                                <?php if ($halaman < $total_halaman): ?>
                                    <a class="page-btn" href="<?= h(url_riwayat(['hal' => $halaman + 1])) ?>">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>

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

<!-- MODAL LOGOUT -->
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

<!-- MODAL TAMBAH ADMIN -->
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

<div id="toast-container" class="toast-container"></div>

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
        if (el) el.textContent = `${hari}, ${tgl} ${bulan} ${tahun} • ${jam}:${menit} WITA`;
    }
    updateClockWITA();
    setInterval(updateClockWITA, 30000);

    function navigateTo(pageId) {
        if (PAGE_ROUTES[pageId]) window.location.href = PAGE_ROUTES[pageId];
    }

    function toggleSubmenu(submenuId, btnEl) {
        const sub = document.getElementById(submenuId);
        const isOpen = sub.classList.contains('open');
        sub.classList.toggle('open', !isOpen);
        btnEl.classList.toggle('open', !isOpen);
    }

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

    function toggleProfileDropdown() {
        const dd = document.getElementById('profile-dropdown');
        if (dd) dd.classList.toggle('show');
    }
    document.addEventListener('click', function(e) {
        const wrap = document.querySelector('.profile-dropdown-wrap');
        const dd = document.getElementById('profile-dropdown');
        if (wrap && dd && !wrap.contains(e.target)) dd.classList.remove('show');
    });

    function bukaModalLogout() {
        const modal = document.getElementById('modal-logout');
        if (modal) modal.classList.add('show');
    }

    function prosesLogout() {
        tutupModal('modal-logout');
        window.location.href = 'logout.php';
    }

    function bukaFormBerita() {
        window.location.href = 'form-berita.php';
    }

    function tutupModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.remove('show');
    }

    function bukaModalAdmin() {
        const modal = document.getElementById('modal-admin');
        if (modal) modal.classList.add('show');
    }

    function handleGlobalSearch(e) {
        e.preventDefault();
        const q = document.getElementById('global-search-input').value.trim();
        if (!q) return;
        window.location.href = 'riwayat.php?q=' + encodeURIComponent(q);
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
</script>
</body>
</html>