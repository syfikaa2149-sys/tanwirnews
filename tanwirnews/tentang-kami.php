<?php
require_once __DIR__ . '/fungsi-publik.php';
kepala('Tentang Kami', 'tentang');

// ---------------------------------------------------------------
// DATA TIM PEMBENTUK  -> ISI/UBAH DI SINI (7 anggota)
//   nama  : nama lengkap anggota (kosong = tampil "Nama anggota")
//   kelas : mis. 'XII PPLG'
//   foto  : nama file foto di folder ini, mis. 'anggota-1.jpg' (boleh dikosongkan;
//           pakai foto hanya jika sudah ada izin, sesuai ketentuan etika proyek)
//   Peran & tugas mengikuti pembagian tanggung jawab di brief proyek.
// ---------------------------------------------------------------
$tim = [
    ['nama' => 'Qanita Isyka Syafika', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'Koordinator / Analis Sistem',
     'tugas' => 'Menyusun kebutuhan dan alur sistem, serta mengoordinasikan seluruh tim.'],
    ['nama' => 'Khosyiah Salim', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'Frontend 1',
     'tugas' => 'Membangun halaman publik: beranda, daftar berita, dan detail berita.'],
    ['nama' => 'Adilah Faizah Amelia', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'Frontend 2',
     'tugas' => 'Membangun dashboard admin, form berita, tabel, dan tampilan responsif.'],
    ['nama' => 'Aisy Mahfitah Marwazi', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'Backend 1',
     'tugas' => 'Mengerjakan autentikasi, session, dan proses utama aplikasi.'],
    ['nama' => 'Amira Balqis', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'Backend 2',
     'tugas' => 'Mengerjakan CRUD berita dan kategori, validasi, upload gambar, serta integrasi.'],
    ['nama' => 'Khaerunnisa', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'Database',
     'tugas' => 'Merancang ERD, tabel, relasi, query, dan menjaga integritas data.'],
    ['nama' => 'Anggrek Bulan Syifa Pewangi', 'kelas' => 'XII PPLG', 'foto' => '', 'peran' => 'QA / Dokumentasi',
     'tugas' => 'Menyusun test case, menguji aplikasi, mencatat bug, dan membuat dokumentasi.'],
];

// Inisial untuk lingkaran foto bila belum ada foto: "Budi Santoso" -> "BS"
function inisial_nama($nama) {
    $kata = preg_split('/\s+/', trim($nama), -1, PREG_SPLIT_NO_EMPTY);
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= mb_strtoupper(mb_substr($k, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $hasil;
}
?>

<main class="about">
  <div class="container-xl"><div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Tentang Kami</span></div></div>

  <!-- BANNER: foto gedung diisi backend -->
  <section class="about-hero">
    <div class="container-xl">
      <div class="about-title">
        <h1>Tentang Kami</h1>
        <p>Mengenal lebih dekat TanwirNews, media berita dan informasi untuk kemajuan pendidikan dan masyarakat.</p>
      </div>
      <div class="about-photo"><img src="img/gedung.jpeg" alt="Gedung Pondok Pesantren Tanwirussunnah"></div>
    </div>
  </section>

  <div class="container-xl">
    <div class="row g-3 eq">
      <div class="col-lg-9">
        <div class="row g-3 about-grid">
          <div class="col-12">
            <section class="box about-profile">
              <div class="about-logo"><svg class="logo-mark" viewBox="0 0 40 48" aria-hidden="true"><path fill="currentColor" d="M20 0C24 12 38 18 38 31a18 17 0 0 1-36 0C2 22 9 17 12 11c1 6 3 8 6 9C15 12 17 5 20 0z"/><path class="logo-in" d="M20 22c5 6 9 9 9 14a9 9 0 0 1-18 0c0-5 4-8 9-14z"/></svg><b>Tanwir<em>News</em></b><small>Berita • Informasi • Inspirasi</small></div>
              <div class="grow">
                <h2 class="about-name">Tanwir<em>News</em></h2>
                <p class="about-tag">Berita • Informasi • Inspirasi</p>
                <p><b>TanwirNews</b> adalah media berita online yang hadir untuk menyajikan informasi terkini, akurat, dan terpercaya seputar dunia pendidikan, kegiatan pesantren, serta berbagai aktivitas di lingkungan Pondok Pesantren Tanwirus Sunnah.</p>
                <p>Dengan semangat memberi manfaat, <b>TanwirNews</b> berkomitmen menjadi sumber informasi yang inspiratif, edukatif, dan mencerahkan bagi santri, guru, orang tua, serta masyarakat luas.</p>
              </div>
            </section>
          </div>
          <div class="col-md-5">
            <section class="box about-card"><i class="bi bi-bullseye"></i>
              <div class="grow"><h2>Visi</h2><p>Menjadi media informasi terpercaya yang menginspirasi dan mendukung kemajuan pendidikan Islam.</p></div>
            </section>
          </div>
          <div class="col-md-7">
            <section class="box about-card"><i class="bi bi-rocket-takeoff-fill"></i>
              <div class="grow"><h2>Misi</h2>
                <ul class="misi">
          <li><i class="bi bi-check-circle-fill"></i><div class="grow">Menyajikan berita yang akurat, cepat, dan berimbang.</div></li>
          <li><i class="bi bi-check-circle-fill"></i><div class="grow">Menginspirasi melalui informasi yang positif.</div></li>
          <li><i class="bi bi-check-circle-fill"></i><div class="grow">Membangun literasi digital di lingkungan pesantren dan masyarakat.</div></li>
                </ul>
              </div>
            </section>
          </div>
        </div>
      </div>

      <aside class="col-lg-3 side-col">
        <section class="box">
          <div class="box-head"><h2><i class="bi bi-info-circle-fill"></i> Informasi Singkat</h2></div>
          <div class="box-body">
        <div class="info-row"><i class="bi bi-bank2"></i><div class="grow"><b>Nama Media</b><span>TanwirNews</span></div></div>
        <div class="info-row"><i class="bi bi-globe"></i><div class="grow"><b>Situs Web</b><span>https://tanwirussunnah.sch.id/</span></div></div>
        <div class="info-row"><i class="bi bi-envelope-fill"></i><div class="grow"><b>Email</b><span>redaksi@tanwirnews.com</span></div></div>
        <div class="info-row"><i class="bi bi-geo-alt-fill"></i><div class="grow"><b>Alamat</b><span>Pondok Pesantren Tanwirussunnah Gowa<br>Jl. Hamzah dg tompo, dusun balang-balang, kel Borong loe kec. Bontomarannu. Kab Gowa sul-sel Indonesia</span></div></div>
          </div>
        </section>
        <section class="box box-fill">
          <div class="box-head"><h2><i class="bi bi-share-fill"></i> Ikuti Kami</h2></div>
          <div class="box-body follow">
        <a href="https://www.youtube.com/@ponpestanwirussunnah" class="yt" aria-label="youtube"><i class="bi bi-youtube"></i></a>
        <a href="https://www.facebook.com/ponpes.tanwirussunnah.7" class="fb" aria-label="facebook"><i class="bi bi-facebook"></i></a>
        <a href="https://www.instagram.com/ponpes_tanwirussunnah/" class="ig" aria-label="instagram"><i class="bi bi-instagram"></i></a>
          </div>
        </section>
      </aside>
    </div>

    <!-- ===== TIM PEMBENTUK: 7 anggota ===== -->
    <section class="team" aria-labelledby="judul-tim">
      <div class="team-head">
        <h2 id="judul-tim">Tim Pembentuk <em>TanwirNews</em></h2>
        <p>Tujuh santri kelas XII PPLG yang membangun TanwirNews bersama-sama, dari perancangan hingga pengujian.</p>
      </div>
      <div class="team-grid">
        <?php foreach ($tim as $m): ?>
        <article class="member">
 <div class="avatar">
  <?php if ($m['foto'] !== ''): ?>
    <img src="<?= h($m['foto']) ?>" alt="<?= h($m['nama'] !== '' ? $m['nama'] : $m['peran']) ?>" loading="lazy">
  <?php else: ?>
    <i class="bi bi-person-fill"></i>
  <?php endif; ?>
</div>
          <h3 class="<?= $m['nama'] === '' ? 'kosong' : '' ?>"><?= h($m['nama'] !== '' ? $m['nama'] : 'Nama anggota') ?></h3>
          <span class="peran"><?= h($m['peran']) ?></span>
          <p class="tugas"><?= h($m['tugas']) ?></p>
          <div class="kelas"><i class="bi bi-mortarboard-fill"></i> <?= h($m['kelas']) ?></div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- SLOGAN: diisi backend -->
    <section class="slogan">
      <div class="slogan-img"><i class="bi bi-image"></i></div>
      <div class="slogan-text"><h2>TanwirNews, Bersama Membangun Generasi Berilmu dan Berakhlak Mulia</h2><div class="divider"><span></span><i class="bi bi-fire"></i><span></span></div></div>
    </section>
  </div>
</main>

<?php kaki(); ?>
