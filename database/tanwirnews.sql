-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2026 at 05:19 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tanwirnews`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `aksi` enum('login','logout','tambah','ubah','hapus') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_tabel` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `record_id` int UNSIGNED DEFAULT NULL,
  `keterangan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `aksi`, `nama_tabel`, `record_id`, `keterangan`, `created_at`) VALUES
(1, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-23 12:11:52'),
(2, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 02:06:25'),
(3, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 02:06:41'),
(4, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 02:09:17'),
(5, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 02:13:07'),
(6, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 02:13:51'),
(7, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 06:12:11'),
(8, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 06:16:25'),
(9, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 06:30:09'),
(10, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 06:33:26'),
(11, NULL, 'ubah', 'users', 1, 'Ganti password', '2026-11-24 06:36:03'),
(12, NULL, 'tambah', 'users', 2, 'Tambah akun admin: admin2', '2026-11-24 06:38:15'),
(13, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 06:44:46'),
(14, NULL, 'tambah', 'users', 3, 'Tambah akun admin: admin3', '2026-11-24 12:55:59'),
(15, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-24 13:05:14'),
(16, NULL, 'login', 'users', 1, 'Login berhasil', '2026-11-25 00:07:12'),
(17, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-25 00:09:26'),
(18, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-26 00:31:55'),
(19, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-26 23:44:21'),
(20, NULL, 'tambah', 'categories', 1, 'Tambah kategori: Akademik', '2026-11-27 01:01:52'),
(21, NULL, 'ubah', 'categories', 1, 'Ubah kategori: Akademik', '2026-11-27 01:02:55'),
(22, NULL, 'hapus', 'categories', 1, 'Hapus kategori: Akademik', '2026-11-27 01:04:09'),
(23, NULL, 'tambah', 'categories', 2, 'Tambah kategori: Akademik', '2026-11-27 01:08:18'),
(24, NULL, 'tambah', 'categories', 3, 'Tambah kategori: Olahraga', '2026-11-27 01:09:54'),
(25, NULL, 'tambah', 'news', 1, 'Tambah berita: Akreditasi Pondok Pesantren Tanwirussunnah', '2026-11-27 01:23:53'),
(26, NULL, 'tambah', 'categories', 4, 'Tambah kategori: Libur', '2026-11-27 01:32:23'),
(27, NULL, 'tambah', 'categories', 5, 'Tambah kategori: Ta\'lim', '2026-11-27 01:34:26'),
(28, NULL, 'ubah', 'categories', 5, 'Ubah kategori: Ta\'lim', '2026-11-27 01:34:39'),
(29, NULL, 'tambah', 'categories', 6, 'Tambah kategori: Event', '2026-11-27 01:36:32'),
(30, NULL, 'tambah', 'categories', 7, 'Tambah kategori: Pembangunan', '2026-11-27 01:37:20'),
(31, NULL, 'ubah', 'comments', 1, 'Komentar #1 menjadi disetujui', '2026-11-27 05:45:11'),
(32, NULL, 'tambah', 'gallery', 1, 'Upload foto galeri #1', '2026-11-27 05:58:16'),
(33, NULL, 'tambah', 'categories', 8, 'Tambah kategori: Pengumuman', '2026-11-27 11:12:54'),
(34, NULL, 'tambah', 'news', 2, 'Tambah berita: dear diary', '2026-11-27 11:13:56'),
(35, NULL, 'ubah', 'news', 2, 'Ubah berita: dear diary', '2026-11-27 11:15:25'),
(36, NULL, 'tambah', 'news', 3, 'Tambah berita: tes jadwal publis', '2026-11-27 12:21:57'),
(37, NULL, 'logout', 'users', 3, 'Logout', '2026-11-27 12:48:03'),
(38, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-27 12:52:28'),
(39, NULL, 'tambah', 'news', 4, 'Tambah berita: Penerimaan Santri Baru TA 2027/2028', '2026-11-27 12:58:46'),
(40, NULL, 'tambah', 'news', 5, 'Tambah berita: CALL FOR SPONSORSHIP!!!!', '2026-11-27 13:01:43'),
(41, NULL, 'tambah', 'news', 6, 'Tambah berita: Reminder Puasa Ayyamul Bidh', '2026-11-27 13:04:19'),
(42, NULL, 'tambah', 'news', 7, 'Tambah berita: CARITA – Ceramah Singkat dan Tanya Jawab Islami', '2026-11-27 13:06:28'),
(43, NULL, 'tambah', 'news', 8, 'Tambah berita: LIBUR BULANAN! Segera Jemput Buah Hati Anda~', '2026-11-27 13:11:11'),
(44, NULL, 'tambah', 'news', 9, 'Tambah berita: SANTRI TANWIRUSSUNNAH MERAIH KEJUARAAN DAERAH SE SULSEL METRO SCHOOL CUP IV ???!!!!!! Simak Berita Berikut~', '2026-11-27 13:16:10'),
(45, NULL, 'ubah', 'news', 6, 'Ubah berita: Reminder Puasa Ayyamul Bidh', '2026-11-27 13:17:22'),
(46, NULL, 'tambah', 'news', 10, 'Tambah berita: PENGUMUMAN SHOLAT ISTISQA’', '2026-11-27 13:18:42'),
(47, NULL, 'tambah', 'news', 11, 'Tambah berita: LIBUR BULANAN! Buah Hati Anda Menunggu~~', '2026-11-27 13:27:15'),
(48, NULL, 'tambah', 'news', 12, 'Tambah berita: PENERIMA PROGRAM BEASISWA LUAR NEGERI PEMERINTAH PROVINSI SULAWESI SELATAN TAHUN 2026', '2026-11-27 13:29:30'),
(49, NULL, 'tambah', 'news', 13, 'Tambah berita: Latihan Sore Ekstrakulikuler Shorinji Kempo', '2026-11-27 13:39:05'),
(50, NULL, 'tambah', 'news', 14, 'Tambah berita: HADIRILAH TAUSIAH UMUM', '2026-11-27 13:48:16'),
(51, NULL, 'tambah', 'news', 15, 'Tambah berita: Lomba Kebersihan Antar Blok, Mari bersama menjaga kebersihan untuk lingkungan yang nyaman dan harmonis.', '2026-11-27 13:51:55'),
(52, NULL, 'tambah', 'news', 16, 'Tambah berita: Libur Semester genap', '2026-11-27 13:57:23'),
(53, NULL, 'ubah', 'news', 13, 'Ubah berita: Latihan Sore Ekstrakulikuler Shorinji Kempo', '2026-11-27 13:57:40'),
(54, NULL, 'tambah', 'news', 17, 'Tambah berita: Penerimaan Rapor Semester genap', '2026-11-27 13:59:38'),
(55, NULL, 'tambah', 'news', 18, 'Tambah berita: KAJIAN RUTIN KITAB ’Umdatul Ahkam', '2026-11-27 14:04:09'),
(56, NULL, 'ubah', 'news', 3, 'Ubah berita: tes jadwal publis', '2026-11-27 14:06:17'),
(57, NULL, 'ubah', 'news', 3, 'Ubah berita: tes jadwal publis', '2026-11-27 14:06:46'),
(58, NULL, 'ubah', 'news', 3, 'Ubah berita: tes jadwal publis', '2026-11-27 14:07:31'),
(59, NULL, 'ubah', 'news', 2, 'Ubah berita: dear diary', '2026-11-27 14:14:00'),
(60, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-28 00:07:54'),
(61, NULL, 'ubah', 'comments', 2, 'Komentar #2 menjadi ditolak', '2026-11-28 00:45:54'),
(62, NULL, 'ubah', 'comments', 2, 'Komentar #2 menjadi disetujui', '2026-11-28 00:46:01'),
(63, NULL, 'ubah', 'settings', NULL, 'Ubah identitas portal', '2026-11-28 03:15:11'),
(64, NULL, 'ubah', 'comments', 3, 'Komentar #3 menjadi disetujui', '2026-11-28 03:20:09'),
(65, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-29 00:32:09'),
(66, NULL, 'login', 'users', 3, 'Login berhasil', '2026-11-29 12:46:17'),
(67, NULL, 'tambah', 'categories', 9, 'Tambah kategori: tes new categori', '2026-11-29 12:46:50'),
(68, NULL, 'ubah', 'comments', 4, 'Komentar #4 menjadi ditolak', '2026-11-29 13:11:52'),
(69, NULL, 'ubah', 'comments', 4, 'Komentar #4 menjadi disetujui', '2026-11-29 13:12:02'),
(70, NULL, 'ubah', 'news', 18, 'Berita #18 ditayangkan sekarang (dari jadwal)', '2026-11-29 13:13:56'),
(71, NULL, 'hapus', 'categories', 9, 'Hapus kategori: tes new categori', '2026-11-29 13:41:29'),
(72, NULL, 'tambah', 'users', 4, 'Tambah akun admin: AdminTanwir', '2026-11-29 13:44:41'),
(73, NULL, 'tambah', 'news', 19, 'Tambah berita: 📢 PENGUMUMAN LIBUR BULANAN 🏡✨', '2026-11-29 13:58:16'),
(74, NULL, 'ubah', 'news', 8, 'Ubah berita: 📢 PENGUMUMAN LIBUR BULANAN 🏡✨', '2026-11-29 14:04:26'),
(75, NULL, 'ubah', 'news', 11, 'Ubah berita: 📢 PENGUMUMAN LIBUR BULANAN 🏡✨', '2026-11-29 14:04:48'),
(76, NULL, 'ubah', 'news', 12, 'Ubah berita: PENERIMA PROGRAM BEASISWA LUAR NEGERI PEMERINTAH PROVINSI SULAWESI SELATAN TAHUN 2026', '2026-11-29 14:07:36'),
(77, NULL, 'ubah', 'news', 9, 'Ubah berita: SANTRI TANWIRUSSUNNAH MERAIH KEJUARAAN DAERAH SE SULSEL METRO SCHOOL CUP IV', '2026-11-29 14:08:00'),
(78, NULL, 'logout', 'users', 3, 'Logout', '2026-11-29 14:09:07'),
(79, 4, 'login', 'users', 4, 'Login berhasil', '2026-11-29 14:09:17'),
(80, 4, 'hapus', 'comments', 4, 'Hapus komentar #4', '2026-11-29 14:09:37'),
(81, 4, 'tambah', 'gallery', 2, 'Upload foto galeri #2', '2026-11-29 14:10:30'),
(82, 4, 'tambah', 'gallery', 3, 'Upload foto galeri #3', '2026-11-29 14:13:28'),
(83, 4, 'hapus', 'gallery', 1, 'Hapus foto galeri #1', '2026-11-29 14:16:12'),
(84, 4, 'tambah', 'gallery', 4, 'Upload foto galeri #4', '2026-11-29 14:18:33'),
(85, 4, 'tambah', 'news', 20, 'Tambah berita: PEMBANGUNAN MASJID AT-TANWIR KOMPLEKS PESANTREN ALAM TANWIRUSSUNNAH', '2026-11-29 14:20:32'),
(86, 4, 'tambah', 'news', 21, 'Tambah berita: DONASI PENYELESAIAN RUANG DALAM MASJID DARUL MUSTAFA Pondok Pesantren Tanwirussunnah', '2026-11-29 14:24:51'),
(87, 4, 'tambah', 'news', 22, 'Tambah berita: Santri SMK Tanwirussunnah Meraih Juara 3 pada Musabaqah Nasional Hifdzul Hadits  STDI Imam Syafi\'i Jember.', '2026-11-29 14:28:07'),
(88, 4, 'tambah', 'news', 23, 'Tambah berita: Siswa SD Islam Tanwirus Sunnah meraih prestasi dalam kejuaraan SULSEL TAEKWONDO CHAMPIONSHIP UNHAS OPEN 2026', '2026-11-29 14:38:23'),
(89, 4, 'hapus', 'news', 3, 'Hapus berita: tes jadwal publis', '2026-11-29 14:39:37'),
(90, 4, 'hapus', 'news', 2, 'Hapus berita: dear diary', '2026-11-29 14:39:45'),
(91, 4, 'hapus', 'comments', 3, 'Hapus komentar #3', '2026-11-29 14:39:58'),
(92, 4, 'hapus', 'comments', 1, 'Hapus komentar #1', '2026-11-29 14:40:00'),
(93, 4, 'ubah', 'news', 5, 'Ubah berita: CALL FOR SPONSORSHIP!!!!!', '2026-11-29 14:46:37'),
(94, 4, 'ubah', 'news', 5, 'Ubah berita: CALL FOR SPONSORSHIP!!!!!', '2026-11-29 14:47:24'),
(95, 4, 'ubah', 'news', 5, 'Ubah berita: CALL FOR SPONSORSHIP!!!!!', '2026-11-29 14:47:43'),
(96, 4, 'ubah', 'news', 5, 'Ubah berita: CALL FOR SPONSORSHIP PORSENI!!!!!', '2026-11-29 14:48:15'),
(97, 4, 'tambah', 'gallery', 5, 'Upload foto galeri #5', '2026-11-29 14:54:40'),
(98, 4, 'login', 'users', 4, 'Login berhasil', '2026-11-30 00:10:13'),
(99, 4, 'tambah', 'news', 24, 'Tambah berita: Taklim Rutin 📚 Pembahasan :  Kitab Tauhid (Karya Imam Muhammad bin Abdil Wahhab rahimahullah)', '2026-12-01 01:06:56'),
(100, 4, 'tambah', 'news', 25, 'Tambah berita: Taklim Rutin  📚 Pembahasan Kitab:  Shohihul Adab Al Islamiyah', '2026-12-01 01:09:47'),
(101, 4, 'tambah', 'news', 26, 'Tambah berita: Taklim Rutin   📚 Pembahasan :  Riyadhus Shalihin (Karya Imam Nawawi rahimahullah)', '2026-12-01 01:11:56'),
(102, 4, 'tambah', 'news', 27, 'Tambah berita: HUKUM MEMBERI HADIAH KEPADA GURU/PEGAWAI', '2026-12-01 01:25:09'),
(103, 4, 'ubah', 'news', 5, 'Ubah berita: CALL FOR SPONSORSHIP PORSENI!!!!', '2026-12-01 01:25:32'),
(104, 4, 'ubah', 'news', 5, 'Ubah berita: CALL FOR SPONSORSHIP PORSENI !!!!!', '2026-12-01 01:26:20'),
(105, 4, 'hapus', 'gallery', 2, 'Hapus foto galeri #2', '2026-12-01 01:27:34'),
(106, 4, 'tambah', 'gallery', 6, 'Upload foto galeri #6', '2026-12-01 01:27:47'),
(107, 4, 'logout', 'users', 4, 'Logout', '2026-12-01 13:05:33'),
(108, 4, 'login', 'users', 4, 'Login berhasil', '2026-12-02 00:18:49'),
(109, 4, 'tambah', 'news', 28, 'Tambah berita: SELAMAT & SUKSES Santri SMK Pesantren Tanwirus Sunnah Melanjutkan Studi ke Perguruan Tinggi - Tahun Pelajaran 2025/2026', '2026-12-02 03:02:05'),
(110, 4, 'login', 'users', 4, 'Login berhasil', '2026-12-02 04:10:34'),
(111, 4, 'logout', 'users', 4, 'Logout', '2026-12-02 04:10:48'),
(112, 4, 'login', 'users', 4, 'Login berhasil', '2026-12-02 05:22:58'),
(113, 4, 'logout', 'users', 4, 'Logout', '2026-12-02 05:29:18'),
(114, 4, 'login', 'users', 4, 'Login berhasil', '2026-12-02 05:36:53'),
(115, 4, 'tambah', 'news', 29, 'Tambah berita: cek publikasi', '2026-12-02 10:02:17'),
(116, 4, 'hapus', 'news', 29, 'Hapus berita: cek publikasi', '2026-12-02 10:12:27');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(2, 'Akademik', 'akademik', 'Kumpulan berita, artikel, dan informasi terkini seputar kegiatan belajar mengajar, kurikulum, serta prestasi akademik.', '2026-11-27 01:08:18'),
(3, 'Olahraga', 'olahraga', 'Informasi terkini mengenai turnamen, kegiatan ekstrakurikuler, dan prestasi bidang olahraga.', '2026-11-27 01:09:54'),
(4, 'Libur', 'libur', 'Informasi jadwal hari libur akademik, libur nasional, dan ketentuan operasional selama masa libur.', '2026-11-27 01:32:23'),
(5, 'Ta\'lim', 'talim', 'Informasi jadwal kajian rutin, kegiatan keagamaan, pembinaan rohani, serta materi keislaman.', '2026-11-27 01:34:26'),
(6, 'Event', 'event', 'Informasi lengkap mengenai berbagai acara, seminar, workshop, perlombaan, dan kegiatan spesial yang diselenggarakan oleh institusi.', '2026-11-27 01:36:32'),
(7, 'Pembangunan', 'pembangunan', 'Informasi terkini mengenai perkembangan proyek fisik, renovasi gedung, serta peningkatan sarana dan prasarana di lingkungan institusi.', '2026-11-27 01:37:20'),
(8, 'Pengumuman', 'pengumuman', '', '2026-11-27 11:12:54');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int UNSIGNED NOT NULL,
  `news_id` int UNSIGNED NOT NULL,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `moderated_by` int UNSIGNED DEFAULT NULL,
  `moderated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `news_id`, `nama`, `email`, `isi`, `status`, `moderated_by`, `moderated_at`, `created_at`) VALUES
(5, 22, 'Fulanah', NULL, '👍👍👍', 'menunggu', NULL, NULL, '2026-12-01 02:53:25');

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int UNSIGNED NOT NULL,
  `judul` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_by` int UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `judul`, `file_path`, `uploaded_by`, `created_at`) VALUES
(3, 'Casing (Ceramah Singkat) Santri', 'uploads/galeri/galeri_1795961608_3467bb3d.png', 4, '2026-11-29 14:13:28'),
(4, 'Suasana Tahfidz Shubuh', 'uploads/galeri/galeri_1795961913_7804e8d1.png', 4, '2026-11-29 14:18:33'),
(5, 'KEJURDA PELAJAR SHORINJI KEMPO', 'uploads/galeri/galeri_1795964080_3b124c56.png', 4, '2026-11-29 14:54:40'),
(6, 'Kegiatan Rutin kerjabakti Setiap hari Ahad Santri Ponpes Tamwirus Sunnah', 'uploads/galeri/galeri_1796088467_a313834f.png', 4, '2026-12-01 01:27:47');

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int UNSIGNED NOT NULL,
  `category_id` int UNSIGNED NOT NULL,
  `penulis_id` int UNSIGNED DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(220) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','published','scheduled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `category_id`, `penulis_id`, `created_by`, `title`, `slug`, `content`, `image`, `status`, `published_at`, `views`, `created_at`, `updated_at`) VALUES
(1, 2, NULL, NULL, 'Akreditasi Pondok Pesantren Tanwirussunnah', 'akreditasi-pondok-pesantren-tanwirussunnah', '🎉 Alhamdulillah! Kabar Gembira! 🎉\r\n\r\nSelamat dan sukses untuk SMK Pesantren Tanwirus Sunnah, khususnya pada Program Studi Rekayasa Perangkat Lunak (RPL), yang telah resmi meraih predikat Akreditasi \"B\" dari BAN-PDM! 🏆✨\r\n\r\nPencapaian ini (Berdasarkan SK NOMOR: 019/BAN-PDM/SK/2026) merupakan hasil kerja keras dan doa dari seluruh keluarga besar Yayasan Pondok Pesantren Tanwirussunnah, para asatidz, santri, dan dukungan masyarakat.\r\n\r\nSemoga hasil akreditasi ini semakin membawa keberkahan dan menjadi motivasi bagi kita semua untuk terus meningkatkan kualitas pendidikan yang unggul dan Islami. Jazaakumullahu khairan! 🙏', 'uploads/berita/berita_1795742633_5d80c737.png', 'published', '2026-11-27 09:23:00', 1, '2026-11-27 01:23:53', '2026-11-29 13:10:35'),
(4, 8, NULL, NULL, 'Penerimaan Santri Baru TA 2027/2028', 'penerimaan-santri-baru-ta-20272028', 'Daftar sekolah lebih awal, hematnya makin terasa!\r\nPendaftaran peserta didik baru Gelombang 1 resmi dibuka dengan berbagai diskon potongan biaya.\r\n\r\n​Mau tahu rincian biayanya? Bisa langsung chat nomor admin yang ada di brosur untuk dapatkan detail pembayaran lengkapnya.\r\nYuk, cek slide brosur di atas dan hubungi admin kami sekarang!\r\n\r\nPunya pertanyaan lain ? Langsung tulis di kolom komentar atau hubungi kami lewat media sosial resmi kami!', 'uploads/berita/berita_1795784326_e6581f31.png', 'published', '2026-11-27 20:58:00', 2, '2026-11-27 12:58:46', '2026-12-01 01:23:31'),
(5, 8, NULL, NULL, 'CALL FOR SPONSORSHIP PORSENI !!!!!', 'call-for-sponsorship', 'CALL FOR SPONSORSHIP | MARI BERKOLABORASI DALAM KEBAIKAN\r\n\r\nSetiap kebaikan yang kita dukung, insyaAllah dapat menjadi jalan hadirnya kebermanfaatan bagi banyak orang. 🌿\r\n\r\nKami membuka kesempatan kerja sama bagi perusahaan, brand, UMKM, komunitas, maupun para donatur untuk turut mengambil bagian dalam mendukung kegiatan kami.\r\n\r\n💙 Bersama kita bukan hanya menyukseskan sebuah kegiatan, tetapi juga menghadirkan ruang untuk silaturahmi, pembinaan, prestasi, dan kebermanfaatan bagi generasi muda.\r\n\r\n“Dan tolong-menolonglah kamu dalam (mengerjakan) kebajikan dan takwa.”\r\n(QS. Al-Ma’idah: 2)\r\n\r\nSemoga setiap dukungan yang diberikan menjadi amal jariyah dan keberkahan, serta membawa manfaat bagi kita semua. 🤲\r\n\r\n📞 Informasi & Kerja Sama:\r\n0898-0354-213\r\n0823-5344-7120\r\n\r\nMari bersama mengambil bagian dalam kebaikan.\r\n✨ Berkolaborasi dalam kebaikan, tumbuh dalam kebermanfaatan', 'uploads/berita/berita_1795784503_09738401.jpg', 'published', '2026-11-29 21:01:00', 3, '2026-11-27 13:01:43', '2026-12-02 05:12:32'),
(6, 8, NULL, NULL, 'Reminder Puasa Ayyamul Bidh', 'reminder-puasa-ayyamul-bidh', '✍️ Dari Ibnu Milhan Al Qoisiy, dari ayahnya, ia berkata :\r\nكَانَ رَسُولُ اللَّهِ -صلى الله عليه وسلم- يَأْمُرُنَا أَنْ نَصُومَ الْبِيضَ ثَلاَثَ عَشْرَةَ وَأَرْبَعَ عَشْرَةَ وَخَمْسَ عَشْرَةَ . وَقَالَ هُنَّ كَهَيْئَةِ الدَّهْرِ\r\n\r\n“Rosululloh ﷺ biasa memerintahkan pada kami untuk berpuasa pada ayyamul bidh yaitu\r\n13, 14 dan 15 (dari bulan Hijriyah).\r\n”Dan beliau bersabda,\r\n“Puasa ayyamul bidh itu seperti puasa setahun.”\r\n\r\n(HR. Abu Daud no. 2449 dan An Nasai no. 2434. Syaikh Al Albani mengatakan bahwa hadits ini shahih)\r\n\r\n*In syaa Allah jatuh pada hari dan tanggal:*\r\n\r\nSenin, 23 November 2026 (13 Jumadil Akhir 1448 H)\r\nSelasa, 24 November 2026 (14 Jumadil Akhir 1448 H)\r\nRabu, 25 November 2026 (15 Jumadil Akhir 1448 H)\r\n\r\n➖➖➖➖➖➖➖➖➖➖➖➖\r\nBagi yang ingin ikut serta meraih pahala jariyah melalui program Infaq & Sedekah, donasi dapat disalurkan melalui:\r\n\r\n💳 *BANK SYARIAH INDONESIA (BSI)*\r\n▶️ *242-400-3029*\r\nA.n. Infaq & Sedekah Tanwirussunnah\r\n\r\n▶️ *242-400-3037*\r\nA.n. Masjid At-Tanwir\r\n\r\n📱 *KONFIRMASI TRANSFER:*\r\n(Klik link di bawah ini untuk langsung terhubung ke WhatsApp)\r\n• Infaq Pesantren: 082188332234\r\n• Infaq Masjid: 081242709548', 'uploads/berita/berita_1795784659_ba4b2c2b.png', 'published', '2026-11-27 21:03:00', 0, '2026-11-27 13:04:19', '2026-11-27 13:17:22'),
(7, 6, NULL, NULL, 'CARITA – Ceramah Singkat dan Tanya Jawab Islami', 'carita-ceramah-singkat-dan-tanya-jawab-islami', '📢 CARITA – Ceramah Singkat dan Tanya Jawab Islami\r\n\r\n🌟 Bukan Remaja Rebahan: Waktu Adalah Aset, Yuk Investasi Ilmu Agama dari Sekarang!\r\n\r\nJangan biarkan kesempatan menuntut ilmu berlalu begitu saja.\r\n\r\nMari hadir bersama putra putri remaja kita untuk mengambil faedah yang insya Allah akan disampaikan oleh:\r\n\r\n🎙️ _Pemateri: Ustadz Abu Ubaidillah Bambang Hafizhahullah_\r\n\r\n📅 Ahad, 8 November 2026 ⏰ Pukul 05.50 WITA\r\n📍 Lapangan Tengah, Komp. Tanwirussunnah\r\n\r\nBarakallahu Fiikum 🌿', 'uploads/berita/berita_1795784788_b4bbd8a9.png', 'published', '2026-11-27 21:05:00', 0, '2026-11-27 13:06:28', '2026-11-27 13:06:28'),
(8, 4, NULL, NULL, '📢 PENGUMUMAN LIBUR BULANAN 🏡✨', 'libur-bulanan-segera-jemput-buah-hati-anda', 'Dengan ini kami sampaikan pengumuman terkait libur bulanan untuk santri Pondok Pesantren Tanwirussunnah, mulai dari tingkatan TK-SMK :\r\n\r\n1. Untuk Santri Asrama\r\n■ Santri Asrama bisa dijemput mulai Kamis, 05 November 2026, pukul 13.00 WITA.\r\n■ Santri wajib kembali ke pondok paling lambat pada: Ahad, 08 November 2026, pukul 17.00 WITA.\r\n\r\n2. Untuk Santri Non Asrama\r\n■ Libur kegiatan belajar mengajar akan dimulai pada Jum’at, 06 November 2026. (Jumat sudah tidak sekolah)\r\n■ Kembali masuk sekolah pada hari Senin, 09 November 2026, sesuai jadwal seperti biasa.\r\n\r\n🛑 Peraturan Penting\r\nKami mengingatkan kepada seluruh santri dan wali santri untuk mematuhi peraturan berikut:\r\n■ Tidak diperkenan untuk libur lebih awal , Kamis tetap sekolah\r\n■ Dilarang keras menambah durasi libur tanpa udzur dan seizin dari pihak pengurus\r\n■ Bagi santri yang terlambat kembali, akan dikenakan sanksi sesuai dengan tata tertib pondok.\r\n\r\nKami berharap seluruh santri dapat memanfaatkan waktu libur ini dengan baik untuk beristirahat, berkumpul bersama keluarga dan menjaga kesehatan.\r\nTetaplah menjaga nama baik pondok di mana pun kalian berada.', 'uploads/berita/berita_1795785071_eba8e74d.png', 'published', '2026-11-27 21:10:00', 0, '2026-11-27 13:11:11', '2026-11-29 14:04:26'),
(9, 3, NULL, NULL, 'SANTRI TANWIRUSSUNNAH MERAIH KEJUARAAN DAERAH SE SULSEL METRO SCHOOL CUP IV', 'santri-tanwirussunnah-meraih-kejuaraan-daerah-se-sulsel-metro-school-cup-iv-simak-berita-berikut', 'Assalamu’alaikum Warahmatullahi Wabarakatuh\r\n\r\nAlhamdulillah wa syukrulillah, keluarga besar Yayasan Pondok Pesantren Tanwirussunnah mengucapkan selamat dan rasa bangga atas prestasi luar biasa yang diraih oleh Para Santri\r\nSD Islam Tanwirus Sunnah\r\nSMP Islam Tanwirus Sunnah\r\nSMK Pesantren Tanwirussunnah\r\nYang telah berhasil meraih kemenangan dalam ajang\r\n*Kejuaraan Daerah Se-Sulsel Metro School Cup IV*\r\n\r\nBarakallahu fiikum. Semoga keberhasilan ini menjadi berkah, memotivasi seluruh santri, serta membawa kebanggaan bagi orang tua, agama dan pesantren.\r\n\r\nWassalamu’alaikum Warahmatullahi Wabarakatuh', 'uploads/berita/berita_1795785370_d5f30790.png', 'published', '2026-11-27 21:14:00', 2, '2026-11-27 13:16:10', '2026-11-29 14:10:35'),
(10, 8, NULL, NULL, 'PENGUMUMAN SHOLAT ISTISQA’', 'pengumuman-sholat-istisqa', 'بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ\r\n\r\nAssalamu’alaikum warahmatullahi wabarakatuh.\r\n\r\nKami mengundang kaum muslimin untuk menghadiri dan melaksanakan Sholat Istisqa’ yang insyaallah akan dilaksanakan pada:\r\n\r\n🗓️ Hari/Tanggal: Kamis, 29 Oktober 2026\r\n⏰ Waktu: Pukul 06.15 WITA\r\n📍 Tempat: Lapangan Tengah, Komp. Tanwirussunnah\r\n\r\n🎙️ Khatib: *Ustadz Lukman Jamal, Lc. hafizhahullah*\r\n🕌 Imam: *Ustadz Erman Firdaus, S.Pd.I., Gr.*\r\n\r\nMari kita hadir dengan penuh harap kepada Allah, memperbanyak istighfar, bertobat, dan berdoa agar Allah Subhanahu wa Ta’ala menurunkan hujan yang membawa keberkahan bagi kita semua.\r\n\r\nSemoga Allah mengabulkan doa kita dan melimpahkan rahmat serta keberkahan-Nya kepada kita semua.\r\n\r\nوَالسَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ وَبَرَكَاتُهُ', 'uploads/berita/berita_1795785522_5795010a.png', 'published', '2026-11-27 21:18:00', 1, '2026-11-27 13:18:42', '2026-12-02 05:13:21'),
(11, 4, NULL, NULL, '📢 PENGUMUMAN LIBUR BULANAN 🏡✨', 'libur-bulanan-buah-hati-anda-menunggu', 'Dengan ini kami sampaikan pengumuman terkait libur bulanan untuk santri Pondok Pesantren Tanwirussunnah, mulai dari tingkatan TK-SMK :\r\n\r\n1. Untuk Santri Asrama\r\n■ Santri Asrama bisa dijemput mulai Kamis, 08 Oktober 2026, pukul 13.00 WITA.\r\n■ Santri wajib kembali ke pondok paling lambat pada: Ahad, 11 Oktober 2026, pukul 17.00 WITA.\r\n\r\n2. Untuk Santri Non Asrama\r\n■ Libur kegiatan belajar mengajar akan dimulai pada Jum’at, 09 Oktober 2026. (Jumat sudah tidak sekolah)\r\n■ Kembali masuk sekolah pada hari Senin, 12 Oktober 2026, sesuai jadwal seperti biasa.\r\n\r\n🛑 Peraturan Penting\r\nKami mengingatkan kepada seluruh santri dan wali santri untuk mematuhi peraturan berikut:\r\n■ Tidak diperkenan untuk libur lebih awal , Kamis tetap sekolah\r\n■ Dilarang keras menambah durasi libur tanpa udzur dan seizin dari pihak pengurus\r\n■ Bagi santri yang terlambat kembali, akan dikenakan sanksi sesuai dengan tata tertib pondok.\r\n\r\nKami berharap seluruh santri dapat memanfaatkan waktu libur ini dengan baik untuk beristirahat, berkumpul bersama keluarga dan menjaga kesehatan.\r\nTetaplah menjaga nama baik pondok di mana pun kalian berada.', 'uploads/berita/berita_1795786035_613df062.png', 'published', '2026-11-27 21:27:00', 1, '2026-11-27 13:27:15', '2026-11-29 14:04:48'),
(12, 2, NULL, NULL, 'PENERIMA PROGRAM BEASISWA LUAR NEGERI PEMERINTAH PROVINSI SULAWESI SELATAN TAHUN 2026', 'penerima-program-beasiswa-luar-negeri-pemerintah-provinsi-sulawesi-selatan-tahun-2026', 'Assalamu’alaikum Warahmatullahi Wabarakatuh\r\n\r\nAlhamdulillah wa syukrulillah, keluarga besar Pondok Pesantren Tanwirussunnah mengucapkan selamat dan rasa bangga atas pelepasan alumni kita yang berhasil terpilih dalam program Beasiswa Luar Negeri Pemerintah Provinsi Sulawesi Selatan:\r\n1. Abdul Muhaimin Lukman (Alumni 2022)\r\n2. Muh. Farid Dzaki (Alumni 2024)\r\n3. Muhammad Saad (Alumni 2025)\r\nSemoga Allah subhanahu wa ta’ala senantiasa memberikan\r\nkemudahan, kelancaran, serta keberkahan bagi ananda bertiga dalam menuntut ilmu di luar negeri, dan menjadikan ilmu yang didapat bermanfaat bagi agama, masyarakat, dan bangsa.\r\nPencapaian ini menjadi motivasi dan penambah semangat bagi seluruh santri kita yang sedang menimba ilmu di\r\nPondok Pesantren Tanwirussunnah.\r\nBarakallahu fiikum.\r\nWassalamu’alaikum Warahmatullahi Wabarakatuh', 'uploads/berita/berita_1795786170_958ce1da.png', 'published', '2026-11-27 21:28:00', 2, '2026-11-27 13:29:30', '2026-11-30 01:31:24'),
(13, 2, NULL, NULL, 'Latihan Sore Ekstrakulikuler Shorinji Kempo', 'latihan-sore-ekstrakulikuler-shorinji-kempo', 'Latihan sore, Ekstrakurikuler (ekskul) Shorinji Kempo\r\nSantri Ponpes Tanwirus Sunnah', 'uploads/berita/berita_1795786745_c2e6f6f6.png', 'draft', NULL, 0, '2026-11-27 13:39:05', '2026-11-27 13:57:40'),
(14, 6, NULL, NULL, 'HADIRILAH TAUSIAH UMUM', 'hadirilah-tausiah-umum', '✨ HADIRILAH TAUSIAH UMUM ✨\r\n\r\nMari luangkan waktu untuk menuntut ilmu, menambah keimanan, dan menyegarkan hati dalam Tausiah Umum BKM Tanwirussunnah bersama:\r\n\r\n🎙️ Ustadz Lukman Jamal, Lc.\r\n\r\n📅 Ahad, 13 September 2026\r\n⏰ 06.00 WITA\r\n📍 Lapangan Tengah Tanwirussunnah\r\n📌 Komp. Tanwirussunnah Gowa\r\n\r\nSelain tausiah, akan dilaksanakan pula pengumuman pemenang Lomba Kebersihan Antar Blok sekaligus penyerahan hadiah kepada para pemenang. 🏆🌿\r\n\r\nMari hadir bersama keluarga dan warga Tanwirussunnah. Semoga majelis ini menjadi wasilah bertambahnya ilmu, iman, dan ukhuwah kita. 🤲🏻\r\n\r\nJangan lewatkan! Catat waktunya dan mari ramaikan bersama.', 'uploads/berita/berita_1795787296_bd40fe3f.png', 'published', '2026-11-27 21:48:00', 0, '2026-11-27 13:48:16', '2026-11-27 13:48:16'),
(15, 6, NULL, NULL, 'Lomba Kebersihan Antar Blok, Mari bersama menjaga kebersihan untuk lingkungan yang nyaman dan harmonis.', 'lomba-kebersihan-antar-blok-mari-bersama-menjaga-kebersihan-untuk-lingkungan-yang-nyaman-dan-harmonis', 'بِسْــــــــــــــــــمِ اللهِ الرَّحْمَنِ الرَّحِيْمِ\r\n🎯 𝖨𝖭𝖥𝖮 🇧 🇰 🇲 🇹 \r\n\r\n💡Alhamdulillah, Dengan alasan akan diadakannya acara penerimaan hadiah, maka jadwal pengumuman lomba kebersihan komp. Tanwirussunnah yang terjadwal tanggal 5 September 2026 dimundurkan hingga tanggal 13 September 2026 untuk persiapan acara. Demikian kami sampaikan untuk diketahui. Harap Maklum.\r\n\r\n_Barakallahu Fiikum_', 'uploads/berita/berita_1795787515_95f9d0f1.png', 'published', '2026-11-27 21:51:00', 2, '2026-11-27 13:51:55', '2026-12-02 05:15:14'),
(16, 4, NULL, NULL, 'Libur Semester genap', 'libur-semester-genap', '🔊🔊🔊🔊🔊🔊🔊🔊🔊🔊🔊\r\n\r\nبسم الله الرحمن الرحيم\r\nالسلام عليكم ورحمة الله وبركاته\r\n\r\n*Himbauan kepada orangtua/wali santri*\r\n\r\n1️⃣ Dalam rangka meningkatkan prestasi belajar santri dan menghindari terjadinya hal-hal negative atas pemanfaatan gadget (hp, laptop, tv dll ) dengan ini diberitahukan untuk mengontrol penggunaan gadget selama berada dirumah\r\n\r\n2️⃣ Segala ibadah dan kegiatan yang telah di terapkan di pondok, tetap dilaksanakan selama berada di rumah, agar ananda terbiasa dan istiqomah dalam menjalankan kebaikan (ibadah)\r\n\r\n3️⃣ Himbauan ini untuk semua tingakatan baik yang mondok maupun tidak mondok dari TK, SD, SMP, SMK dan Takhassus\r\n\r\n*Demikian pemberitahuan ini kami sampaikan, jazaakumullaahu khayran atas perhatian dan kerja samanya*\r\n🔹🔸🔹🔸🔹🔸🔹🔸🔹🔸🔹🔸🔹🔸', 'uploads/berita/berita_1795787843_0102d1a3.png', 'scheduled', '2026-12-17 21:56:00', 0, '2026-11-27 13:57:23', '2026-11-27 13:57:23'),
(17, 2, NULL, NULL, 'Penerimaan Rapor Semester genap', 'penerimaan-rapor-semester-genap', 'PENGUMUMAN\r\n\r\nPENERIMAAN RAPOR\r\nSEMESTER GENAP\r\n\r\nDiberitahukan kepada seluruh murid\r\ndan orang tua/wali murid bahwa\r\npelaksanaan Penerimaan Rapor akan\r\nberlangsung pada :\r\n\r\n27 Juni 2026\r\n09.00 Wita\r\n\r\nMasjid Darul Mustafa\r\nPonpes\r\nTanwirussunnah\r\n\r\nPengambilan rapor harus diwakili oleh orangtua/wali murid', 'uploads/berita/berita_1795787978_ec671d70.png', 'scheduled', '2026-12-19 21:59:00', 0, '2026-11-27 13:59:38', '2026-11-27 13:59:38'),
(18, 5, NULL, NULL, 'KAJIAN RUTIN KITAB ’Umdatul Ahkam', 'kajian-rutin-kitab-umdatul-ahkam', '🌙 KAJIAN RUTIN KITAB ’Umdatul Ahkam 📖\r\n\r\nMari luangkan waktu untuk menghadiri majelis ilmu, karena di dalamnya terdapat keberkahan, ketenangan hati, dan jalan menuju pemahaman agama yang benar.\r\n\r\n📚 Kitab: ’Umdatul Ahkam\r\n🎙️ Pemateri: Ustadz Asri, S.Sos. حفظه الله\r\n🗓️ Setiap Rabu Malam\r\n🕡 Pukul 18.45 WITA s.d. selesai\r\n📍 Masjid Darul Mustafa Tanwirussunnah\r\nJl. Hamzah Dg. Tompo, Kec. Bontomarannu, Kab. Gowa, Sulawesi Selatan.\r\n\r\n“Barang siapa menempuh jalan untuk mencari ilmu, maka Allah akan mudahkan baginya jalan menuju surga.” (HR. Muslim)\r\n\r\nMari hadir dan ajak keluarga, sahabat, serta kerabat untuk meraih keberkahan bersama.', 'uploads/berita/berita_1795788249_a6581e72.png', 'published', '2026-11-29 13:13:56', 2, '2026-11-27 14:04:09', '2026-11-30 01:23:36'),
(19, 4, NULL, NULL, '📢 PENGUMUMAN LIBUR BULANAN 🏡✨', 'pengumuman-libur-bulanan', 'Assalamu’alaikum warahmatullahi wabarakatuh.\r\n\r\nDiberitahukan kepada seluruh santri Pondok Pesantren Tanwirussunnah beserta wali santri bahwa akan dilaksanakan libur bulanan dengan ketentuan sebagai berikut:\r\n\r\n🏠 Santri Asrama\r\n📅 Dijemput: Kamis, 03 September 2026 pukul 13.00 WITA\r\n📅 Kembali ke pondok paling lambat: Ahad, 06 September 2026 pukul 17.00 WITA\r\n\r\n🏡 Santri Non-Asrama\r\n📅 Libur kegiatan belajar mengajar: Jum’at, 04 September 2026\r\n📚 Kembali masuk sekolah: Senin, 07 September 2026 sesuai jadwal.\r\n\r\n⚠️ Perhatian:\r\n• Tidak diperkenankan mengambil libur lebih awal.\r\n• Dilarang menambah durasi libur tanpa izin pengurus.\r\n• Santri yang terlambat kembali akan dikenakan sanksi sesuai tata tertib pondok.\r\n\r\nManfaatkan waktu libur dengan sebaik-baiknya untuk beristirahat, berkumpul bersama keluarga, serta tetap menjaga adab dan nama baik pondok di mana pun berada. 🤍\r\n\r\nجزاكم الله خيرًا وبارك الله فيكم\r\n\r\nPondok Pesantren Tanwirussunnah\r\n📍 Tetap menjaga nama baik pondok di mana pun kalian berada.', 'uploads/berita/berita_1795960696_7287a0c2.png', 'published', '2026-11-29 21:58:00', 3, '2026-11-29 13:58:16', '2026-12-02 04:11:39'),
(20, 7, NULL, 4, 'PEMBANGUNAN MASJID AT-TANWIR KOMPLEKS PESANTREN ALAM TANWIRUSSUNNAH', 'pembangunan-masjid-at-tanwir-kompleks-pesantren-alam-tanwirussunnah', 'Bismillah\r\nBagi yang ingin berdonasi untuk Pembangunan Masjid At- Tanwir , Kompleks Pesantren Alam Tanwirus Sunnah dapat mengirimkan Donasi nya melalui Rekening :\r\n1. BSI 2424-00-3018 a.n Masjid At-Tanwiir\r\n2. Bank Sulselbar 131-202-000006961-6\r\nAtas Nama :\r\nMasjid Jami\' At-Tanwir\r\n\r\nSumbangan dapat berupa uang ( 1 paket = Rp 100 rb ) dan material.\r\nSilahkan mengisi list berikut ..\r\n\r\n567. dr Zatriani Rp 500k\r\n568. Hmba Allah Rp 50k\r\n569. Hamba Allah Rahimahullah Rp 250k\r\n570. H. Maderis Rahimahullah Rp 100k\r\n571. Ibnah Muhammad Rp 100k\r\n572. Hmba Allah Rp 500k\r\n573. Hamba Allah Rp 1 jt\r\n574. Hamba Allah Rp 100k\r\n575. Hamba Allah Rp 50k\r\n576. M. Jabir Rp 500k\r\n577. Ahmadi Rp 100k\r\n578. Hamba Allah Rp 200k\r\n579. Hamba Allah Rp 100k\r\n580. Hamba Allah Rp 100k\r\n581. Alm H. Mile & Almh Hj. Masita Rp 100k\r\n582. Hamba Allah Rp 500k\r\n583. Hamba Allah Rp 500k\r\n584. Hamba Allah Rp 100k\r\n585. Hamba Allah Rp 50k\r\n586. Ilham Rp 250k\r\n587. Ahmadi Rp 100k\r\n588. Hamba Allah Rp 100k\r\n589. Hamba Allah Rp 30 jt\r\n590. Guru & Sataf Tanwir Tp 3.6 jt\r\n591. Ahmadi Rp 100k\r\n592. Afifah N Rp 50k\r\n593. Alm H.Mile & Hj Masita Rp 100k\r\n594. Ahmadi Rp 100k\r\n595. Rahimahumaallah Rp 1 jt\r\n596. Ahmadi Rp 100k\r\n597. Alm H Mile , Hj Masita, Sudarmin dan Sunardi Rp 100k\r\n598. Ahmadi 100k\r\n599. Muh. AlBasir Rp 200k\r\n600. Afifah N Rp 50k\r\n601. Ahmadi Rp 100k\r\n602. Karmila Arman Rp 250k\r\n603. Rahimahumaallah Rp 1 jt\r\n604. Guru staf Tanwir Rp 3.6 jt\r\n605. Hamba Allah Rp 250k\r\n606. Afifah Rp 50k\r\n607. Ahmadi Rp 100k\r\n608. Misykah Syafinah Rp 300k\r\n609. Ahmadi Rp 100k\r\n610. Ahmadi Rp 100k\r\n611. Sumarni Rp 50k\r\n612. H. Mile & Hj. Masita Sudarmin, Sunardi Rahimahumallah Rp 100k\r\n613. Ust Sufirman Rp 2.5 jt\r\n614. Hijrah Rp 100k\r\n615. Rosnadi Rp 200k\r\n616. Hamba Allah Rp 100k\r\n617. Guru/staf Tanwir Rp 3.6 jt\r\n618. Aisyah A Rp 50k\r\n619. Wali santri Rp 200k\r\n620. Ahmadi Rp 100k\r\n621. Rahimahumaallah Rp 1 jt\r\n622. Risman Rp 250k\r\n\r\nTotal Donasi\r\n1. Uang masuk Rp 378.149.000\r\n2. Pengeluaran Rp 371.829.000\r\n3. Saldo Rp 6.230.000\r\n\r\nKebutuhan Dana Tahap 1 sebesar Rp 875.000.000\r\n\r\nSilahkan dilanjut\r\n\r\nHarap konfirmasi ke nomor WA berikut :\r\n1. 0823-9647-2651\r\n2. 0812-4270-9548\r\n\r\nJazaakumullahu Khairan atas partisipasinya.\r\nBaarakallahu fiikum.', 'uploads/berita/berita_1795962032_ac99f32a.png', 'published', '2026-11-29 22:20:00', 2, '2026-11-29 14:20:32', '2026-11-30 01:33:08'),
(21, 7, NULL, 4, 'DONASI PENYELESAIAN RUANG DALAM MASJID DARUL MUSTAFA Pondok Pesantren Tanwirussunnah', 'donasi-penyelesaian-ruang-dalam-masjid-darul-mustafa-pondok-pesantren-tanwirussunnah', 'Bismillahirrahmanirrahim\r\nMohon teman-teman warga Tanwirus Sunnah bantu finishing dinding depan Masjid kita, jumlah KK di Tanwir ada sekitar 130-an, dengan menyisihkan Rp.100rb saja per KK (Tahap 1 Bulan Januari, Tahap 2 Bulan Februari) Insya Allah dengan pertolongan Allah, kita bisa selesaikan.\r\n\r\n21. Hamba Allah 200k\r\n22. Hamba Allah 200k\r\n23. Agussalam 100k\r\n24. Haspiyadi 150k\r\n25. Hamba Allah 350k\r\n26. Hamba Allah 200k\r\n27. Hamba Allah 1jt\r\n28. Hamba Allah 200k\r\n29. Abu resky 200k\r\n30. Hamba Allah 50k\r\n31. Hartanto 50k\r\n32. Hamba Allah 1jt\r\n33. Hamba Allah 50k\r\n34. Hamba Allah 100k\r\n35. Hamba Allah 200k\r\n36. Hamba Allah 100k\r\n37. Hamba Allah 100k\r\n38. Hamba Allah 200k\r\n39. Abu Reza Firmansyah 1jt\r\n40. ..\r\n41. ..\r\n42. ..\r\n43. ..\r\n44. ..\r\n45. ..\r\nLanjutkan\r\n\r\nTransfer:\r\n*BSI 7272373439*\r\nAn. Masjid Darul Mustafa', 'uploads/berita/berita_1795962291_59af159d.png', 'published', '2026-11-29 22:24:00', 1, '2026-11-29 14:24:51', '2026-12-01 09:41:47'),
(22, 2, NULL, 4, 'Santri SMK Tanwirussunnah Meraih Juara 3 pada Musabaqah Nasional Hifdzul Hadits  STDI Imam Syafi\'i Jember.', 'santri-smk-tanwirussunnah-meraih-juara-3-pada-musabaqah-nasional-hifdzul-hadits-stdi-imam-syafii-jember', 'Alhamdulillahi bini\'matihi tatimmush shalihat\r\n\r\nAnanda Abdullah Yusuf\r\nSantri kelas 11 SMK Ponpes Tanwirussunnah kab. Gowa meraih juara 3 Musabaqah Nasional Hifdzul Hadits (Matan Umdatul Ahkam) di Kampus STDI Imam Syafi\'i Jember.', 'uploads/berita/berita_1795962487_5ec688b8.png', 'published', '2026-11-29 22:27:00', 3, '2026-11-29 14:28:07', '2026-12-02 04:11:15'),
(23, 3, NULL, 4, 'Siswa SD Islam Tanwirus Sunnah meraih prestasi dalam kejuaraan SULSEL TAEKWONDO CHAMPIONSHIP UNHAS OPEN 2026', 'siswa-sd-islam-tanwirus-sunnah-meraih-prestasi-dalam-kejuaraan-sulsel-taekwondo-championship-unhas-open-2026', 'Assalamu’alaikum Warahmatullahi Wabarakatuh\r\n\r\nAlhamdulillah wa syukrulillah, keluarga besar Yayasan Pondok Pesantren Tanwirussunnah mengucapkan selamat dan rasa bangga atas prestasi luar biasa yang diraih oleh Para Santri\r\nSD Islam Tanwirus Sunnah\r\n\r\nYang telah berhasil meraih prestasi  dalam ajang SULSEL TAEKWONDO CHAMPIONSHIP UNHAS OPEN 2026 yang diselenggarakan pada 22–25 Oktober 2026 di GOR UNHAS.\r\n\r\nBarakallahu fiikum. Semoga keberhasilan ini menjadi berkah, memotivasi seluruh santri, serta membawa kebanggaan bagi orang tua, agama dan pesantren.\r\n\r\nWassalamu’alaikum Warahmatullahi Wabarakatuh', 'uploads/berita/berita_1795963103_a848d3a0.jpg', 'published', '2026-11-29 22:38:00', 2, '2026-11-29 14:38:23', '2026-12-02 05:16:05'),
(24, 5, NULL, 4, 'Taklim Rutin 📚 Pembahasan :  Kitab Tauhid (Karya Imam Muhammad bin Abdil Wahhab rahimahullah)', 'taklim-rutin-pembahasan-kitab-tauhid-karya-imam-muhammad-bin-abdil-wahhab-rahimahullah', '🎥 LIVE | Taklim Rutin\r\n \r\n📚 Pembahasan : \r\nKitab Tauhid\r\n(Karya Imam Muhammad bin Abdil Wahhab rahimahullah) \r\n\r\n🎙 Pemateri : \r\nAl-Ustadz Abu Yahya Asri Al-Buthony hafizhahullah\r\n\r\n🕕 Waktu : \r\nSetiap Hari Ahad\r\n(Ba\'da Maghrib - Selesai) \r\n\r\n🕌 Tempat : \r\nMasjid Darul Mustafa\r\nJl. Hamzah Dg. Tompo, Tanwirussunnah Gowa\r\n\r\nLive Streaming \r\nFacebook:\r\nhttps://www.facebook.com/ponpes.tanwi...\r\n\r\nYoutube:\r\n   / @ponpestanwirussunnah', 'uploads/berita/berita_1796087216_7113939b.png', 'published', '2026-12-01 09:06:00', 2, '2026-12-01 01:06:56', '2026-12-02 09:39:05'),
(25, 5, NULL, 4, 'Taklim Rutin  📚 Pembahasan Kitab:  Shohihul Adab Al Islamiyah', 'taklim-rutin-pembahasan-kitab-shohihul-adab-al-islamiyah', '🎥 LIVE | Taklim Rutin\r\n \r\n📚 Pembahasan Kitab: \r\nShohihul Adab Al Islamiyah\r\n\r\n🎙 Pemateri : \r\nAl-Ustadz Yusrin Al-Buthony hafizhahullah\r\n\r\n🕕 Waktu : \r\nSetiap Hari Kamis\r\n(Ba\'da Maghrib - Selesai) \r\n\r\n🕌 Tempat : \r\nMasjid Darul Mustafa\r\nJl. Hamzah Dg. Tompo, Tanwirussunnah Gowa\r\n\r\nLive Streaming \r\n\r\nYoutube:\r\n   / @ponpestanwirussunnah', 'uploads/berita/berita_1796087387_9b12e40e.png', 'published', '2026-12-01 09:09:00', 1, '2026-12-01 01:09:47', '2026-12-02 05:12:43'),
(26, 5, NULL, 4, 'Taklim Rutin   📚 Pembahasan :  Riyadhus Shalihin (Karya Imam Nawawi rahimahullah)', 'taklim-rutin-pembahasan-riyadhus-shalihin-karya-imam-nawawi-rahimahullah', '🎥 LIVE | Taklim Rutin\r\n \r\n📚 Pembahasan : \r\nRiyadhus Shalihin\r\n(Karya Imam Nawawi rahimahullah) \r\n\r\n🎙 Pemateri : \r\nAl-Ustadz Lukman Jamal, Lc hafizhahullah\r\n\r\n🕖 Waktu : \r\nSetiap Hari Selasa\r\n(Ba\'da Maghrib - Selesai) \r\n\r\n🕌 Tempat : \r\nMasjid Darul Mustafa\r\nJl. Hamzah Dg. Tompo, Tanwirussunnah Gowa\r\n\r\n🎥 Live Streaming \r\n🔵 Facebook:\r\nhttps://www.facebook.com/ponpes.tanwi...\r\n\r\n🔴 Youtube:\r\n   / @ponpestanwirussunnah', 'uploads/berita/berita_1796087516_27025ca3.png', 'published', '2026-12-01 09:11:00', 1, '2026-12-01 01:11:56', '2026-12-02 05:14:48'),
(27, 8, NULL, 4, 'HUKUM MEMBERI HADIAH KEPADA GURU/PEGAWAI', 'hukum-memberi-hadiah-kepada-gurupegawai', 'بسم الله......\r\nالسلام عليكم ورحمه الله وبركاته..\r\n\r\nDalam riwayat lain disebutkan, Rasulullah shallallahu ‘alaihi wa sallam bersabda,\r\nهَدَايَا الْعُمَّالِ غُلُولٌ\r\n\r\n“Hadiah bagi pejabat (pegawai) adalah ghulul (khianat).” (HR. Ahmad 5: 424. Syaikh Al Albani menshohihkan hadits ini sebagaimana disebutkan dalam Irwa’ul Gholil no. 2622)\r\n\r\nDari ‘Abdullah bin Buraidah, dari bapaknya, Nabi shallallahu ‘alaihi wa sallam bersabda,\r\n\r\nمَنِ اسْتَعْمَلْنَاهُ عَلَى عَمَلٍ فَرَزَقْنَاهُ رِزْقًا فَمَا أَخَذَ بَعْدَ ذَلِكَ فَهُوَ غُلُولٌ\r\n\r\n“Siapa saja yang dipekerjakan dalam suatu amalan lantas ia mendapatkan gaji dari pekerjaan tersebut kemudian ia mendapatkan tambahan lain dari pekerjaan itu, maka itu adalah ghulul (hadiah khianat).” (HR. Abu Daud no. 2943. Syaikh Al Albani mengatakan bahwa hadits ini shahih)', 'uploads/berita/berita_1796088309_cbf8009c.png', 'published', '2026-12-01 09:24:00', 2, '2026-12-01 01:25:09', '2026-12-02 10:38:06'),
(28, 2, NULL, 4, 'SELAMAT & SUKSES Santri SMK Pesantren Tanwirus Sunnah Melanjutkan Studi ke Perguruan Tinggi - Tahun Pelajaran 2025/2026', 'selamat-sukses-santri-smk-pesantren-tanwirus-sunnah-melanjutkan-studi-ke-perguruan-tinggi---tahun-pelajaran-20252026', 'Assalamu\'alaikum Warahmatullahi Wabarakatuh\r\n\r\nBapak/Ibu yang dirahmati Allah,\r\nAlhamdulillah, Kami segenap keluarga besar Yayasan Pondok Pesantren Tanwirus Sunnah mengucapkan Selamat & Sukses kepada para santri SMK Pesantren Tanwirus Sunnah yang telah dinyatakan lulus dan berhasil melanjutkan studi ke Perguruan Tinggi untuk Tahun Pelajaran 2025/2026.\r\n\r\nBarakallahu fiikum. Semoga pencapaian ini menjadi awal yang berkah, dan ilmu yang dituntut senantiasa membawa kebaikan bagi agama, keluarga, serta umat.\r\nKami juga mengucapkan terima kasih yang sebesar-besarnya kepada Bapak/Ibu atas doa, dukungan, dan sinergi yang luar biasa selama ini dalam mendidik putra-putri kita. Bagi santri lainnya, semoga ini menjadi motivasi besar untuk terus berprestasi.\r\n\r\nWassalamu\'alaikum Warahmatullahi Wabarakatuh', 'uploads/berita/berita_1796180525_043cc56e.png', 'published', '2026-12-02 11:01:00', 2, '2026-12-02 03:02:05', '2026-12-02 06:01:57');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('posts_per_page', '6'),
('site_name', 'TanwirNews'),
('site_tagline', 'Berita • Informasi • Inspirasi');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','editor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'editor',
  `status` enum('aktif','nonaktif') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `nama_lengkap`, `role`, `status`, `created_at`, `updated_at`) VALUES
(4, 'AdminTanwir', 'admintanwir@tanwirnews.local', '$2y$10$0QOq7Nz6nlCFZhymP1GcP.qznT1O/N8ZWsi9UkNuOyhNVyhPf8cdi', 'Admin TanwirNews imut', 'admin', 'aktif', '2026-11-29 13:44:41', '2026-11-29 13:44:41');

-- --------------------------------------------------------

--
-- Table structure for table `visits`
--

CREATE TABLE `visits` (
  `id` int UNSIGNED NOT NULL,
  `news_id` int UNSIGNED NOT NULL,
  `visited_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `visits`
--

INSERT INTO `visits` (`id`, `news_id`, `visited_at`) VALUES
(1, 11, '2026-11-29 13:01:59'),
(2, 1, '2026-11-29 13:10:35'),
(3, 9, '2026-11-29 13:10:54'),
(4, 18, '2026-11-29 13:14:04'),
(5, 12, '2026-11-29 13:16:03'),
(6, 4, '2026-11-29 13:18:03'),
(7, 9, '2026-11-29 14:10:35'),
(8, 20, '2026-11-29 14:20:46'),
(9, 15, '2026-11-30 01:11:05'),
(10, 18, '2026-11-30 01:23:36'),
(11, 12, '2026-11-30 01:31:24'),
(12, 22, '2026-11-30 01:31:46'),
(13, 5, '2026-11-30 01:32:56'),
(14, 20, '2026-11-30 01:33:08'),
(15, 23, '2026-11-30 05:41:10'),
(16, 19, '2026-11-30 05:43:55'),
(17, 19, '2026-12-01 00:57:46'),
(18, 4, '2026-12-01 01:23:31'),
(19, 5, '2026-12-01 01:25:19'),
(20, 22, '2026-12-01 02:52:47'),
(21, 27, '2026-12-01 03:10:48'),
(22, 21, '2026-12-01 09:41:47'),
(23, 22, '2026-12-02 04:11:15'),
(24, 19, '2026-12-02 04:11:39'),
(25, 5, '2026-12-02 05:12:33'),
(26, 25, '2026-12-02 05:12:43'),
(27, 24, '2026-12-02 05:13:06'),
(28, 10, '2026-12-02 05:13:21'),
(29, 28, '2026-12-02 05:13:58'),
(30, 26, '2026-12-02 05:14:48'),
(31, 15, '2026-12-02 05:15:14'),
(32, 23, '2026-12-02 05:16:05'),
(33, 28, '2026-12-02 06:01:57'),
(34, 24, '2026-12-02 09:39:05'),
(35, 27, '2026-12-02 10:38:06');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_user` (`user_id`,`created_at`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_name` (`name`),
  ADD UNIQUE KEY `uq_categories_slug` (`slug`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_comments_news_status` (`news_id`,`status`),
  ADD KEY `idx_comments_status` (`status`,`created_at`),
  ADD KEY `fk_comments_moderator` (`moderated_by`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gallery_user` (`uploaded_by`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_news_slug` (`slug`),
  ADD KEY `idx_news_category` (`category_id`),
  ADD KEY `idx_news_penulis` (`penulis_id`),
  ADD KEY `idx_news_status_pub` (`status`,`published_at`),
  ADD KEY `idx_news_views` (`views`),
  ADD KEY `fk_news_creator` (`created_by`);
ALTER TABLE `news` ADD FULLTEXT KEY `ft_news_search` (`title`,`content`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- Indexes for table `visits`
--
ALTER TABLE `visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `news_id` (`news_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `visits`
--
ALTER TABLE `visits`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `fk_comments_moderator` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_comments_news` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `gallery`
--
ALTER TABLE `gallery`
  ADD CONSTRAINT `fk_gallery_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `fk_news_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_news_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_news_penulis` FOREIGN KEY (`penulis_id`) REFERENCES `penulis` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `visits`
--
ALTER TABLE `visits`
  ADD CONSTRAINT `visits_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
