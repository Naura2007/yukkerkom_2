<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>YukKerkom Graph</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
</head>
<body>
<?php $navGrup = [
  'Mahasiswa' => [
    'cari' => ['/', 'Cari Tempat'], 'jelajah' => ['jelajah', 'Jelajah Tempat'],
    'hemat' => ['hemat', 'Ramah Hemat'], 'malam' => ['malam', 'Kafe Jam Malam'],
    'diskusi' => ['diskusi', 'Diskusi Kelompok'], 'transit' => ['transit', 'Transit Cepat'],
    'rute' => ['rute', 'Rute Malam'], 'mushola' => ['mushola', 'Mushola'],
    'rekomendasi' => ['rekomendasi', 'Rekomendasi'],
  ],
    'Pengelola' => [
    'hub' => ['hub', 'Kejenuhan Area'], 'kluster' => ['kluster', 'Kluster Persaingan'],
    'live' => ['live-query', 'Live Query'],
  ],
]; ?>
<div class="app">
  <aside class="side">
    <div class="brand"><div class="logo">YK</div><h2>YukKerkom</h2><small>Graph untuk mahasiswa ITS</small></div>
  <nav>
  <?php foreach ($navGrup as $judul => $items): ?>
    <p class="navlabel"><?= $judul ?></p>
    <?php foreach ($items as $k => [$url, $label]): ?>
      <a href="<?= base_url($url) ?>" class="<?= ($menu ?? '') === $k ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach ?>
  <?php endforeach ?>
</nav> 
  </aside>
  <main class="main"><?= $this->renderSection('content') ?></main>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
