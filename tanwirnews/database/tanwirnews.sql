-- =====================================================================
--  TanwirNews - Database (MySQL 8.0.16+ / MariaDB 10.5+, InnoDB, utf8mb4)
--  Bagian Database: tabel, relasi, integritas data, query
--  Nama tabel/kolom mengikuti frontend admin (tanwir2) dan proses_login.php /
--  proses_register.php: users, categories, news (+ comments, dll.)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS tanwirnews
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tanwirnews;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs, gallery, settings, comments, news, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users : akun admin/editor (dipakai proses_login.php & proses_register.php)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(100) NOT NULL,
  password      VARCHAR(255) NOT NULL,              -- hasil password_hash() (bcrypt/argon)
  nama_lengkap  VARCHAR(100) NOT NULL,
  role          ENUM('admin','editor') NOT NULL DEFAULT 'editor',
  status        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT ck_users_username_len CHECK (CHAR_LENGTH(username) >= 4)   -- sama dgn validasi PHP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. categories : kategori berita (form kategori: name, description; kolom slug)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(80)  NOT NULL,
  slug        VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. news : berita (form berita: title, slug, content, category_id, status,
--           published_at, image)
-- ---------------------------------------------------------------------
CREATE TABLE news (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id   INT UNSIGNED NOT NULL,
  created_by    INT UNSIGNED NULL,                   -- akun admin yang menginput
  title         VARCHAR(200) NOT NULL,
  slug          VARCHAR(220) NOT NULL,
  content       MEDIUMTEXT   NOT NULL,
  image         VARCHAR(255) NULL,                   -- path file, bukan blob
  status        ENUM('draft','published','scheduled') NOT NULL DEFAULT 'draft',
  published_at  DATETIME NULL,
  views         INT UNSIGNED NOT NULL DEFAULT 0,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_news_slug (slug),
  KEY idx_news_category (category_id),
  KEY idx_news_status_pub (status, published_at),
  KEY idx_news_views (views),
  FULLTEXT KEY ft_news_search (title, content),     -- untuk pencarian.html
  CONSTRAINT fk_news_category FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,            -- kategori berisi berita tidak boleh dihapus
  CONSTRAINT fk_news_creator FOREIGN KEY (created_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT ck_news_scheduled CHECK (status <> 'scheduled' OR published_at IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. comments : komentar pengunjung, dimoderasi admin
--    (tab Menunggu / Disetujui / Ditolak)
-- ---------------------------------------------------------------------
CREATE TABLE comments (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  news_id       INT UNSIGNED NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NULL,
  isi           TEXT NOT NULL,
  status        ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  moderated_by  INT UNSIGNED NULL,
  moderated_at  DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_comments_news_status (news_id, status),
  KEY idx_comments_status (status, created_at),
  CONSTRAINT fk_comments_news FOREIGN KEY (news_id) REFERENCES news(id)
    ON DELETE CASCADE ON UPDATE CASCADE,             -- berita dihapus -> komentarnya ikut hilang
  CONSTRAINT fk_comments_moderator FOREIGN KEY (moderated_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT ck_comments_isi CHECK (CHAR_LENGTH(TRIM(isi)) > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. gallery : galeri foto pondok (menu Galeri)
-- ---------------------------------------------------------------------
CREATE TABLE gallery (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  judul       VARCHAR(150) NOT NULL,
  file_path   VARCHAR(255) NOT NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_gallery_user FOREIGN KEY (uploaded_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. settings : pengaturan portal (nama portal, tagline, jumlah berita/halaman)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  setting_key   VARCHAR(50)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. activity_logs : riwayat aktivitas admin (menu Riwayat)
-- ---------------------------------------------------------------------
CREATE TABLE activity_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  aksi        ENUM('login','tambah','ubah','hapus') NOT NULL,
  nama_tabel  VARCHAR(50) NULL,
  record_id   INT UNSIGNED NULL,
  keterangan  VARCHAR(255) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_user (user_id, created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
--  INTEGRITAS TAMBAHAN: TRIGGER
-- =====================================================================
DELIMITER $$

-- Berita langsung "published" tanpa tanggal -> isi tanggal sekarang
CREATE TRIGGER trg_news_bi BEFORE INSERT ON news FOR EACH ROW
BEGIN
  IF NEW.status = 'published' AND NEW.published_at IS NULL THEN
    SET NEW.published_at = NOW();
  END IF;
END$$

CREATE TRIGGER trg_news_bu BEFORE UPDATE ON news FOR EACH ROW
BEGIN
  IF NEW.status = 'published' AND NEW.published_at IS NULL THEN
    SET NEW.published_at = NOW();
  END IF;
END$$

-- Isi moderated_at otomatis saat status komentar berubah dari 'menunggu'
CREATE TRIGGER trg_comments_bu BEFORE UPDATE ON comments FOR EACH ROW
BEGIN
  IF OLD.status = 'menunggu' AND NEW.status <> 'menunggu' AND NEW.moderated_at IS NULL THEN
    SET NEW.moderated_at = NOW();
  END IF;
END$$

DELIMITER ;

-- Publikasi otomatis berita terjadwal (butuh: SET GLOBAL event_scheduler = ON;)
CREATE EVENT IF NOT EXISTS ev_publish_scheduled
  ON SCHEDULE EVERY 1 MINUTE
  DO UPDATE news SET status = 'published'
     WHERE status = 'scheduled' AND published_at <= NOW();

-- =====================================================================
--  VIEW untuk halaman pengunjung
-- =====================================================================
CREATE OR REPLACE VIEW v_berita_publik AS
SELECT n.id, n.title, n.slug, n.content, n.image, n.views, n.published_at,
       c.id AS category_id, c.name AS kategori, c.slug AS kategori_slug,
       (SELECT COUNT(*) FROM comments k WHERE k.news_id = n.id AND k.status = 'disetujui') AS jml_komentar
FROM news n
JOIN categories c ON c.id = n.category_id
WHERE n.status = 'published' AND n.published_at <= NOW();

-- =====================================================================
--  DATA AWAL (seed)
-- =====================================================================
INSERT INTO settings (setting_key, setting_value) VALUES
 ('nama_portal','TanwirNews'),
 ('tagline','Berita • Informasi • Inspirasi'),
 ('berita_per_halaman','9');

INSERT INTO categories (name, slug, description) VALUES
 ('Akademik','akademik','Informasi kegiatan belajar, ujian, dan prestasi akademik'),
 ('Olahraga','olahraga','Kegiatan dan prestasi olahraga santri'),
 ('Libur','libur','Pengumuman jadwal libur'),
 ('Ta''lim','talim','Kajian dan kegiatan ta''lim'),
 ('Event','event','Acara dan kegiatan pondok'),
 ('Pembangunan','pembangunan','Perkembangan pembangunan fasilitas pondok');

-- Ganti hash ini dengan password_hash() dari PHP (atau daftar lewat register.php)
INSERT INTO users (username, email, password, nama_lengkap, role) VALUES
 ('admin','admin@tanwirnews.local','GANTI_DENGAN_PASSWORD_HASH','Admin TanwirNews','admin');

-- Pemetaan kategori ini contoh; sesuaikan dengan isi berita sebenarnya
INSERT INTO news (category_id, created_by, title, slug, content, status, published_at) VALUES
 (1,1,'Ujian Semester','ujian-semester','(isi berita)','published',NOW()),
 (3,1,'Libur Semester','libur-semester','(isi berita)','published',NOW()),
 (2,1,'Juara Kempo','juara-kempo','(isi berita)','published',NOW()),
 (1,1,'Beasiswa','beasiswa','(isi berita)','published',NOW()),
 (5,1,'Kemah','kemah','(isi berita)','published',NOW()),
 (5,1,'Kerja Bakti','kerja-bakti','(isi berita)','published',NOW()),
 (6,1,'Pembangunan Perumahan','pembangunan-perumahan','(isi berita)','published',NOW()),
 (6,1,'Pembangunan Tanwir 2','pembangunan-tanwir-2','(isi berita)','published',NOW()),
 (5,1,'Pergantian OSIS','pergantian-osis','(isi berita)','published',NOW()),
 (1,1,'Ekstrakurikuler','ekstrakurikuler','(isi berita)','published',NOW()),
 (1,1,'UKK','ukk','(isi berita)','published',NOW()),
 (1,1,'TKA','tka','(isi berita)','published',NOW()),
 (5,1,'Best Of The Week Gamelab','best-of-the-week-gamelab','(isi berita)','published',NOW()),
 (1,1,'Magang Gamelab','magang-gamelab','(isi berita)','published',NOW()),
 (1,1,'Akreditasi Sekolah','akreditasi-sekolah','(isi berita)','published',NOW()),
 (4,1,'CARITA','carita','(isi berita)','published',NOW()),
 (5,1,'Lomba Kebersihan Kompleks','lomba-kebersihan-kompleks','(isi berita)','published',NOW());

INSERT INTO comments (news_id, nama, isi, status) VALUES
 (1,'Pengunjung','Semoga lancar ujiannya.','disetujui'),
 (1,'Santri','Mohon info jadwalnya.','menunggu');

-- =====================================================================
--  QUERY (sesuai kebutuhan halaman; tanda ? = parameter prepared statement)
-- =====================================================================

-- Q1. Beranda / berita.html: berita terbaru + kategori (paginasi)
SELECT id, title, slug, image, kategori, published_at, views
FROM v_berita_publik ORDER BY published_at DESC LIMIT 9 OFFSET 0;

-- Q2. Halaman kategori (akademik.html, olahraga.html, dst.)
SELECT * FROM v_berita_publik WHERE kategori_slug = 'akademik'
ORDER BY published_at DESC LIMIT 9 OFFSET 0;

-- Q3. detail-berita.html: satu berita + jumlah komentar
SELECT * FROM v_berita_publik WHERE slug = 'ujian-semester' LIMIT 1;

-- Q4. Tambah views saat berita dibuka
UPDATE news SET views = views + 1 WHERE slug = 'ujian-semester' AND status = 'published';

-- Q5. Komentar yang tampil di detail berita (hanya yang disetujui)
SELECT nama, isi, created_at FROM comments
WHERE news_id = 1 AND status = 'disetujui' ORDER BY created_at DESC;

-- Q6. Pengunjung mengirim komentar (masuk status 'menunggu')
INSERT INTO comments (news_id, nama, email, isi) VALUES (1, 'Nama', 'a@b.com', 'Isi komentar');

-- Q7. Berita terkait (kategori sama, bukan berita ini)
SELECT id, title, slug, published_at FROM v_berita_publik
WHERE category_id = 1 AND id <> 1 ORDER BY published_at DESC LIMIT 3;

-- Q8. pencarian.html (FULLTEXT)
SELECT n.id, n.title, n.slug, c.name AS kategori, n.published_at,
       MATCH(n.title, n.content) AGAINST ('ujian' IN NATURAL LANGUAGE MODE) AS skor
FROM news n JOIN categories c ON c.id = n.category_id
WHERE n.status = 'published' AND n.published_at <= NOW()
  AND MATCH(n.title, n.content) AGAINST ('ujian' IN NATURAL LANGUAGE MODE)
ORDER BY skor DESC;

-- Q9. Admin kategori.html: nama, slug, jumlah berita (termasuk kategori kosong)
SELECT c.id, c.name, c.slug, COUNT(n.id) AS jumlah_berita
FROM categories c LEFT JOIN news n ON n.category_id = c.id
GROUP BY c.id, c.name, c.slug ORDER BY c.name;

-- Q10. Admin berita.html: daftar berita dengan filter kategori (opsional)
SELECT n.id, n.image, n.title, c.name AS kategori, n.status, COALESCE(n.published_at, n.created_at) AS tanggal
FROM news n JOIN categories c ON c.id = n.category_id
WHERE (? IS NULL OR n.category_id = ?)
ORDER BY n.created_at DESC;

-- Q11. Admin komentar.html: moderasi + hitung per tab
SELECT k.id, k.nama, k.isi, n.title AS pada_berita, k.status
FROM comments k JOIN news n ON n.id = k.news_id ORDER BY k.created_at DESC;
SELECT status, COUNT(*) AS jumlah FROM comments GROUP BY status;
UPDATE comments SET status = 'disetujui', moderated_by = 1 WHERE id = 2;

-- Q12. Dashboard: total berita, komentar, berita terjadwal
SELECT (SELECT COUNT(*) FROM news)                                    AS total_berita,
       (SELECT COUNT(*) FROM comments)                                AS total_komentar,
       (SELECT COUNT(*) FROM news WHERE status = 'scheduled')        AS berita_terjadwal;

-- Q13. Dashboard: berita terpopuler
SELECT title, views FROM news WHERE status = 'published' ORDER BY views DESC LIMIT 5;

-- Q14. jadwal.html: berita terjadwal
SELECT id, title, published_at FROM news WHERE status = 'scheduled' ORDER BY published_at;

-- Q15. Cek integritas: berita tanpa kategori valid / komentar yatim (harus 0 baris)
SELECT n.id FROM news n LEFT JOIN categories c ON c.id = n.category_id WHERE c.id IS NULL;
SELECT k.id FROM comments k LEFT JOIN news n ON n.id = k.news_id WHERE n.id IS NULL;
