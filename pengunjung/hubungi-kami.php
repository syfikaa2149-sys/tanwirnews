<?php
require_once __DIR__ . '/fungsi-publik.php';
kepala('Hubungi Kami', '');
?>

<main class="container-xl">
  <div class="crumb"><a href="beranda.php" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a><i class="bi bi-chevron-right"></i><span>Hubungi Kami</span></div>
  <div class="page-hero"><span class="hero-icon"><i class="bi bi-envelope-fill"></i></span><div><h1>Hubungi Kami</h1><p>Sampaikan pertanyaan, saran, atau informasi kepada redaksi TanwirNews.</p></div></div>
  <div class="row g-3 eq">
    <div class="col-lg-9">
      <article class="box doc box-fill">
        <div class="row g-4">
          <div class="col-md-5"><h2>Kontak Redaksi</h2><div class="info-row"><i class="bi bi-envelope-fill"></i><div class="grow"><b>Email</b><span>redaksi@tanwirnews.com</span></div></div><div class="info-row"><i class="bi bi-globe"></i><div class="grow"><b>Situs Web</b><span>https://tanwirussunnah.sch.id/</span></div></div><div class="info-row"><i class="bi bi-geo-alt-fill"></i><div class="grow"><b>Alamat</b><span>Pondok Pesantren Tanwirussunnah Gowa<br>Jl. Hamzah dg tompo, dusun balang-balang, kel Borong loe kec. Bontomarannu. Kab Gowa sul-sel Indonesia</span></div></div></div>
          <div class="col-md-7"><h2>Kirim Pesan</h2>
            <form><label class="form-label" for="nama">Nama</label><input class="form-control mb-2" type="text" id="nama" name="nama" placeholder="Nama lengkap"><label class="form-label" for="email">Email</label><input class="form-control mb-2" type="email" id="email" name="email" placeholder="Alamat email"><label class="form-label" for="subjek">Subjek</label><input class="form-control mb-2" type="text" id="subjek" name="subjek" placeholder="Subjek pesan"><label class="form-label" for="pesan">Pesan</label><textarea class="form-control mb-3" id="pesan" name="pesan" rows="5" placeholder="Tulis pesan Anda"></textarea>
              <!-- Backend: ubah type="button" menjadi "submit", lalu isi action dan method="post" pada form -->
              <button type="button" class="btn-red"><i class="bi bi-send-fill"></i> Kirim Pesan</button></form>
          </div>
        </div>
      </article>
    </div>
    <aside class="col-lg-3 sticky-side">
      <section class="box"><div class="box-head"><h2><i class="bi bi-info-circle-fill"></i> Informasi</h2></div><div class="box-body"><a href="tentang-kami.php" class="info-link"><i class="bi bi-people-fill"></i> <span class="grow">Tentang Kami</span><i class="bi bi-chevron-right"></i></a><a href="pedoman-redaksi.php" class="info-link"><i class="bi bi-journal-text"></i> <span class="grow">Pedoman Redaksi</span><i class="bi bi-chevron-right"></i></a><a href="kebijakan-privasi.php" class="info-link"><i class="bi bi-shield-lock-fill"></i> <span class="grow">Kebijakan Privasi</span><i class="bi bi-chevron-right"></i></a><a href="hubungi-kami.php" class="info-link now"><i class="bi bi-envelope-fill"></i> <span class="grow">Hubungi Kami</span><i class="bi bi-chevron-right"></i></a></div></section>
    </aside>
  </div>
</main>

<?php kaki(); ?>
