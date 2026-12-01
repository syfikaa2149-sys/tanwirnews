<?php
// pengumuman.php  -  Pengumuman = berita pada kategori "Pengumuman" (dikelola admin)
require_once __DIR__ . '/fungsi-publik.php';
$id = id_kategori_pengumuman();
header('Location: ' . ($id ? url_kategori($id) : 'berita.php'));
exit;
