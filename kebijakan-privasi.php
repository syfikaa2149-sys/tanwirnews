<?php
require_once __DIR__ . '/fungsi-publik.php';
kepala('Kebijakan Privasi', '');
?>

<main class="container-xl">
  <div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Kebijakan Privasi</span></div>
  <div class="page-hero"><span class="hero-icon"><i class="bi bi-shield-lock-fill"></i></span><div><h1>Kebijakan Privasi</h1><p>Penjelasan tentang pengelolaan data pengunjung TanwirNews.</p></div></div>
  <div class="row g-3 eq">
    <div class="col-lg-9">
      <article class="box doc box-fill">
        <p>TanwirNews menghargai privasi setiap pengunjung.</p><h2>1. Data yang Dikumpulkan</h2><ul><li>Data yang Anda isi sendiri, misalnya nama, email, dan pesan.</li><li>Data akun apabila Anda mendaftar.</li></ul><h2>2. Penggunaan Data</h2><ul><li>Menanggapi pertanyaan dan masukan.</li><li>Menjalankan fitur seperti akun dan bookmark.</li></ul><h2>3. Pembagian Data</h2><p>Data pribadi tidak dijual. Data hanya dibagikan apabila diwajibkan oleh hukum atau atas persetujuan Anda.</p><h2>4. Hak Pengguna</h2><p>Anda dapat meminta untuk melihat, memperbaiki, atau menghapus data pribadi Anda.</p><h2>5. Kontak</h2><p>Pertanyaan tentang privasi dapat disampaikan melalui halaman <a href="hubungi-kami.php">Hubungi Kami</a>.</p>
      </article>
    </div>
    <aside class="col-lg-3 sticky-side">
      <section class="box"><div class="box-head"><h2><i class="bi bi-info-circle-fill"></i> Informasi</h2></div><div class="box-body"><a href="tentang-kami.php" class="info-link"><i class="bi bi-people-fill"></i> <span class="grow">Tentang Kami</span><i class="bi bi-chevron-right"></i></a><a href="pedoman-redaksi.php" class="info-link"><i class="bi bi-journal-text"></i> <span class="grow">Pedoman Redaksi</span><i class="bi bi-chevron-right"></i></a><a href="kebijakan-privasi.php" class="info-link now"><i class="bi bi-shield-lock-fill"></i> <span class="grow">Kebijakan Privasi</span><i class="bi bi-chevron-right"></i></a><a href="hubungi-kami.php" class="info-link"><i class="bi bi-envelope-fill"></i> <span class="grow">Hubungi Kami</span><i class="bi bi-chevron-right"></i></a></div></section>
    </aside>
  </div>
</main>

<?php kaki(); ?>
