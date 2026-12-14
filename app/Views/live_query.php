<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<style>
  .lq-box{background:#fff;border-radius:24px;padding:24px;margin-bottom:16px;overflow-x:auto}
  .lq-head{background:#3d5a55;color:#fff}
  .lq-box textarea{width:100%;box-sizing:border-box;height:220px;font:14px Consolas,monospace;padding:12px;border:0;border-radius:12px;background:#e4eceb}
  .lq-btn{border:0;border-radius:20px;padding:10px 22px;background:#d4a12c;color:#fff;font-weight:600;cursor:pointer;margin:8px 8px 8px 0}
  .lq-preset{background:#e4eceb;color:#3d5a55}
  .lq-box table{width:100%;border-collapse:collapse}
  .lq-box th,.lq-box td{text-align:left;padding:8px 12px;border-bottom:1px solid #e4eceb}
</style>

<div class="lq-box lq-head">
  <h2>Live Query</h2>
  Tulis Cypher, lalu klik Jalankan atau tekan Ctrl+Enter.
</div>
<div class="lq-box">
  <div id="presets"></div>
  <textarea id="query" spellcheck="false">MATCH (c:Cafe) RETURN c.nama AS cafe ORDER BY cafe LIMIT 20</textarea>
  <button type="button" class="lq-btn" id="run">Jalankan</button>
</div>
<div class="lq-box">
  <p id="status">Belum ada hasil.</p>
  <table id="hasil"></table>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const presets = {};

const $ = id => document.getElementById(id);
let csrf = "<?= csrf_hash() ?>";

for (const [nama, q] of Object.entries(presets)) {
  const b = document.createElement("button");
  b.type = "button";
  b.className = "lq-btn lq-preset";
  b.textContent = nama;
  b.onclick = () => $("query").value = q;
  $("presets").append(b);
}

function baris(tag, isi) {
  const tr = $("hasil").insertRow();
  isi.forEach(v => {
    const el = document.createElement(tag);
    el.textContent = v !== null && typeof v === "object" ? JSON.stringify(v) : v;
    tr.append(el);
  });
}

async function jalankan() {
  $("status").textContent = "Menjalankan...";
  $("hasil").innerHTML = "";
  const form = new FormData();
  form.append("query", $("query").value);
  form.append("<?= csrf_token() ?>", csrf);
  try {
    const res = await fetch("<?= site_url('live-query/run') ?>", {method: "POST", body: form});
    const data = await res.json();
    csrf = data.csrf || csrf;
    if (data.error) return $("status").textContent = "Error: " + data.error;
    $("status").textContent = `${data.values.length} baris, ${data.ms} ms`;
    baris("th", data.fields);
    data.values.forEach(v => baris("td", v));
  } catch (e) {
    $("status").textContent = "Gagal: " + e.message;
  }
}

$("run").onclick = jalankan;
$("query").onkeydown = e => { if (e.ctrlKey && e.key === "Enter") jalankan(); };
</script>
<?= $this->endSection() ?>