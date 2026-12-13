<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<a class="back" href="<?= base_url('/') ?>">← Kembali ke pencarian</a>

<?php if ($error): ?><div class="err"><?= esc($error) ?></div><?php endif ?>

<?php if (!$info): ?>
  <p class="empty">Tempat tidak ditemukan.</p>
<?php else: ?>
  <section class="hero">
    <small>Detail tempat</small>
    <h1><?= esc($info['nama']) ?></h1>
    <p>Buka <?= esc($info['buka']) ?> – <?= esc($info['tutup']) ?>
      · Rating <?= esc((string) $info['rating']) ?>
      · <?= $info['parkir'] ? 'Parkir gratis' : 'Info parkir belum tersedia' ?></p>
  </section>

  <div class="layout">
    <div>
      <?php foreach (['Minuman' => 'Minuman', 'MakananBerat' => 'Makanan berat', 'Snack' => 'Snack'] as $k => $judul): ?>
        <div class="title"><?= $judul ?> (<?= count($kategori[$k]) ?>)</div>
        <?php foreach ($kategori[$k] as $m): ?>
          <div class="result">
            <div class="info"><strong><?= esc($m['nama']) ?></strong></div>
            <div class="score">Rp<?= number_format((int) $m['harga'], 0, ',', '.') ?></div>
          </div>
        <?php endforeach ?>
        <?php if (!$kategori[$k]): ?><p class="empty">Belum ada data menu.</p><?php endif ?>
      <?php endforeach ?>
    </div>
    <aside class="how">
      <h4>Catatan</h4>
      <p>Harga mengikuti data menu di graph dan bisa berbeda dengan harga terbaru di tempat.</p>
    </aside>
  </div>
<?php endif ?>
<?= $this->endSection() ?>