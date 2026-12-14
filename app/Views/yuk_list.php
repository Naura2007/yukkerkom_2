<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<form class="searchcard" method="get">
  <strong class="pill"><?= esc($title) ?></strong>
  <?php foreach (($form ?? []) as $f): ?>
    <label class="pill"><?= esc($f['label']) ?>
      <select name="<?= esc($f['name']) ?>">
        <?php if ($f['value'] === '' ): ?><option value="">Pilih...</option><?php endif ?>
        <?php foreach ($f['options'] as $k => $v): ?>
          <option value="<?= esc((string) $k) ?>" <?= (string) $k === (string) $f['value'] ? 'selected' : '' ?>><?= esc((string) $v) ?></option>
        <?php endforeach ?>
      </select>
    </label>
  <?php endforeach ?>
  <?php if (!empty($form)): ?><button class="btn">Cari</button><?php endif ?>
</form>
<p class="desc"><?= esc($desc) ?></p>
<?php if ($error): ?><div class="err"><?= esc($error) ?></div><?php endif ?>
<?php if (!empty($area ?? [])): ?>
  <div class="title">Area paling minim akses mushola</div>
  <?php foreach ($area as $a): ?>
    <div class="item">
      <div class="name"><?= esc($a['nama']) ?><small><?= esc($a['sub']) ?></small></div>
      <div class="metric"><?= esc($a['metric']) ?></div>
    </div>
  <?php endforeach ?>
<?php endif ?>
  <div class="title">Hasil (<?= count($rows) ?>)</div>
<div class="grid">
  <div class="list">
    <?php if (!$rows && !$error): ?><div class="item">Belum ada hasil. Pilih filter lalu tekan Cari.</div><?php endif ?>
    <?php foreach ($rows as $r): ?>
      <div class="item">
        <div class="name"><?= esc($r['nama']) ?><small style="white-space: pre-line;"><?= esc(is_array($r['sub']) ? implode(', ', $r['sub']) : (string) $r['sub']) ?></small></div>
        <?php foreach (($r['badges'] ?? []) as $b): ?><span class="badge"><?= esc($b) ?></span><?php endforeach ?>
        <div class="metric"><?= esc((string) $r['metric']) ?></div>
      </div>
    <?php endforeach ?>
  </div>
  <div class="panel">
    <h4>Area sekitar ITS</h4><div id="map"></div>
    <?php foreach (($stats ?? []) as $k => $v): ?><div class="stat"><span><?= esc($k) ?></span><b><?= esc((string) $v) ?></b></div><?php endforeach ?>
    <div class="stat"><span>Hasil ditampilkan</span><b><?= count($rows) ?></b></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
  const AREAS = <?= json_encode($areas ?? []) ?>;
  const FOCUS = <?= json_encode($focus ?? null) ?>;

  const map = L.map('map').setView(FOCUS || [-7.2819, 112.7948], FOCUS ? 15 : 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: '&copy; OpenStreetMap'}).addTo(map);
  // Focus after the form was submitted
  if (FOCUS) map.flyTo(FOCUS, 15, { duration: 0.8 });

  // Focus immediately when the dropdown changes (before submit)
  const sel = document.querySelector('[name="asal"]');
  if (sel) {
    sel.addEventListener('change', () => {
      const c = AREAS[sel.value];
      map.flyTo(c || [-7.2819, 112.7948], c ? 15 : 13, { duration: 0.8 });
    });
  }
</script>
<?= $this->endSection() ?>
