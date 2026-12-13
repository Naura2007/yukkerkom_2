<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<section class="hero">
  <small>Pencarian tempat belajar</small>
  <h1>Temukan tempat yang sesuai kebutuhanmu</h1>
  <p>Atur kriteria di bawah. Hasil diurutkan dari kecocokan terbanyak.</p>
</section>

<form class="filters" method="get">
  <?php foreach ([['tipe', 'Jenis tempat'], ['tutup', 'Buka sampai'], ['budget', 'Budget per item']] as [$name, $label]): ?>
    <label class="field">
      <span><?= $label ?></span>
      <select name="<?= $name ?>">
        <?php foreach ($pilihan[$name] as $v => $txt): ?>
          <option value="<?= esc((string) $v) ?>" <?= (string) $v === (string) $f[$name] ? 'selected' : '' ?>><?= esc($txt) ?></option>
        <?php endforeach ?>
      </select>
    </label>
  <?php endforeach ?>

  <label class="check"><input type="checkbox" name="parkir" value="1" <?= $f['parkir'] ? 'checked' : '' ?>> Parkir gratis</label>
  <button class="btn">Cari</button>

  <div class="soon">
    <span>Aktivitas</span><span>Area</span><span>Wi-Fi stabil</span><span>Area outdoor</span>
    <em>Segera hadir, data belum tersedia</em>
  </div>
</form>

<?php if ($error): ?><div class="err"><?= esc($error) ?></div><?php endif ?>

<div class="layout">
  <div>
    <div class="title">Hasil (<?= count($rows) ?>)</div>
    <?php foreach ($rows as $r): ?>
      <a class="result" href="<?= base_url('tempat/' . rawurlencode($r['nama'])) ?>">
        <div class="info">
          <strong><?= esc($r['nama']) ?></strong>
          <?php foreach (($r['badges'] ?? []) as $b): ?><span class="badge"><?= esc($b) ?></span><?php endforeach ?>
          <small><?= esc((string) $r['sub']) ?></small>
        </div>
        <div class="score"><?= esc((string) $r['metric']) ?></div>
      </a>
    <?php endforeach ?>
    <?php if (!$rows && !$error): ?>
      <p class="empty">Tidak ada tempat yang cocok. Coba longgarkan salah satu kriteria.</p>
    <?php endif ?>
  </div>

  <aside class="how">
    <h4>Cara kami menilai</h4>
    <p>Skor dihitung dari parkir gratis (2), buka sampai 23.00 atau lebih (1), data menu tersedia (1), dan rating (0 sampai 5).</p>
    <p>Hasil diurutkan dari skor tertinggi.</p>
  </aside>
</div>

<?= $this->endSection() ?>