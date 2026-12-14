<?php
namespace App\Models;

use App\Libraries\Neo4jClient;

/**
 * Semua method mengembalikan baris berbentuk:
 * ['nama' =>, 'sub' => (string|array), 'metric' =>, 'badges' => []]
 * Method bertanda "relasi" memakai data contoh selama USE_MOCK=true.
 */
class YukModel
{
    private Neo4jClient $db;
    private const KAMPUS = 'Departemen Teknik Informatika';
    private const JAM = <<<'Q'
        WITH c, toInteger(split(c.jamBuka,'.')[0])*60+toInteger(split(c.jamBuka,'.')[1]) AS b,
        toInteger(split(c.jamTutup,'.')[0])*60+toInteger(split(c.jamTutup,'.')[1]) AS t
        WITH c, CASE WHEN t <= b THEN t+1440 ELSE t END AS tutup
        Q;
    public function __construct() { $this->db = new Neo4jClient(); }

    private function relasi(array $contoh, string $method): array
    {
        if (env('USE_MOCK', true)) {
            return $contoh;
        }
        throw new \RuntimeException("Relasi belum final: isi Cypher di YukModel::$method() lalu set USE_MOCK=false.");
    }

    private function row($nama, $sub, $metric): array
    {
        return ['nama' => $nama, 'sub' => $sub, 'metric' => $metric, 'badges' => ['Data contoh']];
    }

    // ---------- Data asli (tidak bergantung relasi) ----------
    public function stats(): array
    {
        $r = $this->db->run('MATCH (c:Cafe) WITH count(c) AS kafe OPTIONAL MATCH (m:Menu) RETURN kafe, count(m) AS menu')[0] ?? [];
        return ['Kafe' => $r['kafe'] ?? 0, 'Menu' => $r['menu'] ?? 0];
    }

    public function jelajah(bool $parkir, bool $malam): array
    {
    return $this->db->run('MATCH (c:TempatBelajar) WHERE NOT c:Kampus AND ($parkir = false OR c.gratisParkir = true) ' . self::JAM . ' WHERE $malam = false OR tutup >= 1380
        OPTIONAL MATCH (c)-[:MENYEDIAKAN_MENU]->(m:Minuman) WHERE NOT m.nama STARTS WITH "+"
        WITH c, percentileDisc(m.harga, 0.5) AS med
        RETURN c.nama AS nama, c.jamBuka + " - " + c.jamTutup AS sub,
          CASE WHEN med IS NULL THEN "Tanpa data menu" ELSE "Median minuman Rp" + toString(med) END AS metric,
          [l IN labels(c) WHERE l <> "TempatBelajar"] +
            CASE WHEN c.gratisParkir = true THEN ["Parkir gratis"] ELSE [] END AS badges
        ORDER BY nama', ['parkir' => $parkir, 'malam' => $malam]);
    }

    // Q3: Ramah Mahasiswa Hemat (syarat Wi-Fi menyusul setelah skema fasilitas final)
    public function hemat(): array
    {
        return $this->db->run('MATCH (c:Cafe {gratisParkir: true})-[:MENYEDIAKAN_MENU]->(f:Makanan),
              (c)-[:MENYEDIAKAN_MENU]->(d:Minuman)
            WHERE f.harga + d.harga < 40000 AND NOT f.nama STARTS WITH "Add on" AND NOT d.nama STARTS WITH "+"
            WITH c, f, d ORDER BY f.harga + d.harga
            WITH c, collect({mk: f.nama, mn: d.nama, total: f.harga + d.harga}) AS paket
            WHERE size(paket) >= 2
            RETURN c.nama AS nama,
              paket[0].mk + " + " + paket[0].mn + " = Rp" + toString(paket[0].total) + "\\n" +
              paket[1].mk + " + " + paket[1].mn + " = Rp" + toString(paket[1].total) 
              AS sub,
              toString(size(paket)) + " paket" AS metric,
              ["Parkir gratis", "< Rp40.000"] AS badges
            ORDER BY size(paket) DESC');
    }

    // Q2 (bagian daftar kafe): hemat + buka malam
    public function malam(): array
    {
        return $this->db->run('MATCH (c:Cafe) ' . self::JAM . ' WHERE tutup >= 1380
            MATCH (c)-[:MENYEDIAKAN_MENU]->(m:Minuman) WHERE NOT m.nama STARTS WITH "+"
            WITH c, percentileDisc(m.harga, 0.5) AS med WHERE med <= 30000
            RETURN c.nama AS nama, "Tutup " + c.jamTutup AS sub, "Median Rp" + toString(med) AS metric, ["Buka malam"] AS badges
            ORDER BY med');
    }

    // Q5 (bagian snack sharing)
    public function diskusi(): array
    {
    return $this->db->run('
        MATCH (c:Cafe)-[:MENYEDIAKAN_MENU]->(s:Snack)
        WHERE s.nama =~ "(?i).*(platter|sampler|combo|kombo|bundle|box|sweet potato ball).*"
        WITH c, collect(DISTINCT s.nama) AS snk
        RETURN c.nama AS nama,
          snk[0..3] AS sub,
          toString(size(snk)) + " menu" AS metric,
          CASE WHEN c.adaOutdoor = true THEN ["Snack sharing", "Area outdoor"]
               ELSE ["Snack sharing", "Tanpa outdoor"] END AS badges,
          size(snk) AS urutan
        ORDER BY urutan DESC, c.adaOutdoor DESC, c.nama
    ');
    }

    // Q7: Pemetaan tingkat kejenuhan persaingan kafe per area
    public function kejenuhan(): array
    {
        return $this->db->run('
            MATCH (a:Area)<-[:BERLOKASI_DI]-(c:Cafe)
            OPTIONAL MATCH (c)-[:MENYEDIAKAN_MENU]->(m:Menu)
            WITH a, count(DISTINCT c) AS jumlahCafe, round(avg(m.harga)) AS avgHarga
            RETURN a.nama AS nama,
                "Rata-rata menu ~Rp" + toString(toInteger(coalesce(avgHarga, 0))) AS sub,
                toString(jumlahCafe) + " kafe" AS metric,
                CASE
                    WHEN jumlahCafe >= 6 THEN ["Persaingan Padat", "Zona Utama"]
                    WHEN jumlahCafe >= 3 THEN ["Persaingan Sedang"]
                    ELSE ["Peluang Terbuka"]
                END AS badges
            ORDER BY jumlahCafe DESC, a.nama ASC
        ');
    }

    // ---------- Bergantung relasi: data contoh dulu ----------
    public function transit(): array
    {
    return $this->db->run('
        MATCH (k:TempatBelajar {nama: $kampus})-[:BERLOKASI_DI]->(ak:Area)
        MATCH (t:TempatBelajar)-[:BERLOKASI_DI]->(at:Area)
        WHERE t <> k AND NOT t:Kampus
        MATCH (t)-[r:TERHUBUNG_KE]-(k)
        WHERE r.jarakMeter < 4000
        MATCH p = (ak)-[:BERDEKATAN_DENGAN*0..2]-(at)
        WITH t, k, r, p ORDER BY length(p)
        WITH t, r, head(collect(p)) AS terdekat
        WHERE length(terdekat) <= 1
        MATCH (t)-[:COCOK_UNTUK]->(act:Aktivitas)
        WITH t, r, terdekat, collect(DISTINCT act.nama) AS aktivitas
        WITH t, r, aktivitas, length(terdekat) AS langkah, [n IN nodes(terdekat) | n.nama] AS rute
        RETURN t.nama AS nama,
          CASE WHEN langkah = 0 THEN "Satu area dengan kampus: " + rute[0]
               ELSE reduce(acc = rute[0], n IN tail(rute) | acc + " → " + n)
          END AS sub,
          toString(round(toFloat(r.jarakMeter) / 1000 / 30 * 60)) + " menit" AS metric,
          aktivitas AS badges,
          r.jarakMeter AS urutan
        ORDER BY urutan, nama
    ', ['kampus' => self::KAMPUS]);
    }
    public function rute(string $asal): array
    {
    return $this->db->run('
        MATCH (c:Cafe) ' . self::JAM . ' WHERE tutup >= 1380
        MATCH (c)-[:MENYEDIAKAN_MENU]->(m:Minuman) WHERE NOT m.nama STARTS WITH "+"
        WITH c, percentileDisc(m.harga, 0.5) AS med
        WHERE med <= 30000
        MATCH (a1:Area {nama: $asal})
        MATCH (c)-[:BERLOKASI_DI]->(a2:Area)
        MATCH p = shortestPath((a1)-[:BERDEKATAN_DENGAN*0..8]-(a2))
        WITH c, med, length(p) AS langkah, [n IN nodes(p) | n.nama] AS rute
        RETURN c.nama AS nama,
          reduce(acc = rute[0], n IN tail(rute) | acc + " → " + n) AS sub,
          CASE WHEN langkah = 0 THEN "Satu area" ELSE toString(langkah) + " langkah area" END AS metric,
          ["Buka malam", "Median ≤ Rp30.000"] AS badges,
          langkah AS urutan
        ORDER BY urutan, med, nama
    ', ['asal' => $asal]);
    }

    // Q8: Pembagian kluster persaingan kafe via Louvain Community Detection
    public function kluster(): array
    {
        $cafes = $this->db->run('
            MATCH (c:Cafe)
            OPTIONAL MATCH (c)-[:BERLOKASI_DI]->(a:Area)
            OPTIONAL MATCH (c)-[:MENYEDIAKAN_MENU]->(m:Menu)
            RETURN c.nama AS nama, a.nama AS area, round(avg(m.harga)) AS avgHarga
        ');

        $edges = $this->db->run('
            MATCH (c1:Cafe)-[r:BERSAING_DENGAN]->(c2:Cafe)
            RETURN c1.nama AS src, c2.nama AS dst, coalesce(r.weight, 1) AS weight
        ');

        $adj = [];
        $k = [];       // Weighted degree tiap node
        $comm = [];    // Komunitas saat ini
        $tot = [];     // Total weighted degree per komunitas
        $info = [];
        $m2 = 0.0;     // 2 * total bobot seluruh edge

        foreach ($cafes as $row) {
            $nama = $row['nama'];
            $adj[$nama] = [];
            $k[$nama] = 0.0;
            $comm[$nama] = $nama;
            $tot[$nama] = 0.0;
            $info[$nama] = [
                'area'  => $row['area'] ?? 'Lainnya',
                'harga' => (int) ($row['avgHarga'] ?? 0)
            ];
        }

        foreach ($edges as $edge) {
            $u = $edge['src'];
            $v = $edge['dst'];
            $w = (float) $edge['weight'];
            if (isset($adj[$u]) && isset($adj[$v]) && $u !== $v) {
                $adj[$u][$v] = ($adj[$u][$v] ?? 0.0) + $w;
                $adj[$v][$u] = ($adj[$v][$u] ?? 0.0) + $w;
                $k[$u] += $w;
                $k[$v] += $w;
                $tot[$u] += $w;
                $tot[$v] += $w;
                $m2 += 2.0 * $w;
            }
        }

        // Fase 1 Louvain: Optimasi Modularity lokal hingga konvergen
        if ($m2 > 0) {
            $nodes = array_keys($adj);
            $improved = true;
            $maxIter = 30;

            while ($improved && $maxIter-- > 0) {
                $improved = false;
                foreach ($nodes as $i) {
                    if (empty($adj[$i])) continue;

                    $ci = $comm[$i];
                    $ki = $k[$i];

                    // Hitung total bobot koneksi node i ke masing-masing komunitas tetangga
                    $kIn = [];
                    foreach ($adj[$i] as $j => $w) {
                        $cj = $comm[$j];
                        $kIn[$cj] = ($kIn[$cj] ?? 0.0) + $w;
                    }

                    // Lepaskan node i sementara dari komunitas asalnya
                    $tot[$ci] -= $ki;
                    $kInOld = $kIn[$ci] ?? 0.0;

                    $bestComm = $ci;
                    $bestGain = 0.0;

                    foreach ($kIn as $targetComm => $kInTarget) {
                        // Delta Q Modularity
                        $gain = ($kInTarget - $kInOld) - ($ki * ($tot[$targetComm] - $tot[$ci])) / $m2;
                        if ($gain > $bestGain + 1e-9) {
                            $bestGain = $gain;
                            $bestComm = $targetComm;
                        }
                    }

                    // Masukkan node i ke komunitas terbaik
                    $comm[$i] = $bestComm;
                    $tot[$bestComm] += $ki;

                    if ($bestComm !== $ci) {
                        $improved = true;
                    }
                }
            }
        }

        // Kelompokkan anggota tiap kluster & format untuk tampilan kartu UI
        $clusters = [];
        foreach ($comm as $cafe => $clusterId) {
            $clusters[$clusterId][] = $cafe;
        }

        usort($clusters, fn($a, $b) => count($b) <=> count($a));

        $hasil = [];
        foreach ($clusters as $idx => $anggota) {
            sort($anggota);
            $areas = array_unique(array_map(fn($c) => $info[$c]['area'], $anggota));
            $avgClusterHarga = (int) round(array_sum(array_map(fn($c) => $info[$c]['harga'], $anggota)) / count($anggota));

            $hasil[] = [
                'nama'   => 'Kluster Persaingan #' . ($idx + 1),
                'sub'    => implode(', ', $anggota),
                'metric' => count($anggota) . ' kafe',
                'badges' => [
                    'Area: ' . implode(' & ', $areas),
                    'Rata-rata ~Rp' . number_format($avgClusterHarga, 0, ',', '.')
                ]
            ];
        }

        return $hasil;
    }

    public function mushola(): array
    {
    return $this->db->run('
        MATCH (t:Cafe)
        WHERE NOT (t)-[:MEMILIKI_FASILITAS]->(:Mushola)
        OPTIONAL MATCH (t)-[r:MUSHOLA_TERDEKAT]->(:Mushola)
        WITH t, min(r.jarakMeter) AS jarak
        OPTIONAL MATCH (t)-[r2:MUSHOLA_TERDEKAT]->(m:Mushola)
        WHERE r2.jarakMeter = jarak
        WITH t, jarak, collect(m.nama)[0] AS nama
        RETURN t.nama AS nama,
          CASE WHEN nama IS NULL THEN "Belum ada mushola terdekat tercatat"
               ELSE nama + " · " + toString(jarak) + " m" END AS sub,
          CASE WHEN jarak IS NULL THEN "-" ELSE toString(jarak) + " m" END AS metric,
          ["Tanpa mushola"] AS badges
        ORDER BY t.nama
    ');
    }

    public function areaMinimMushola(): array
    {
    return $this->db->run('
        MATCH (a:Area)
            WHERE NOT EXISTS {
                MATCH (a{nama:"ITS"})
            }
        OPTIONAL MATCH (t:Cafe)-[:BERLOKASI_DI]->(a)
        WITH a, collect(DISTINCT t) AS daftarTempat
        UNWIND (CASE WHEN size(daftarTempat) = 0 THEN [null] ELSE daftarTempat END) AS t
        OPTIONAL MATCH (t)-[:MEMILIKI_FASILITAS]->(m:Mushola)
        WITH a, daftarTempat, t, count(DISTINCT m) > 0 AS punyaMushola
        WITH a,
             size(daftarTempat) AS tempat,
             sum(CASE WHEN t IS NOT NULL AND punyaMushola THEN 1 ELSE 0 END) AS denganMushola
        WITH a, tempat, denganMushola,
             CASE WHEN tempat = 0 THEN 0.0
                  ELSE round(denganMushola * 1000.0 / tempat) / 10
             END AS persen
        RETURN a.nama AS nama,
          toString(tempat) + " kafe" AS sub,
          toString(persen) + "% kafe punya mushola (" + toString(denganMushola) + "/" + toString(tempat) + ")" AS metric,
          [] AS badges
        ORDER BY persen ASC, tempat DESC, a.nama
    ');
    }

    public function rekomendasi(string $user): array
    {
        return $this->relasi([$this->row('Contoh Tempat X', "Disukai mahasiswa dengan pola mirip $user", 'skor 3')], __FUNCTION__);
    }

    public function cari(string $tipe, int $tutupMin, int $budget, bool $parkir): array
    {
    return $this->db->run('
        MATCH (c:TempatBelajar)
        WHERE NOT c:Kampus
          AND ($tipe = "" OR $tipe IN labels(c))
          AND ($parkir = false OR c.gratisParkir = true)
        WITH c,
          toInteger(split(c.jamBuka,".")[0])*60 + toInteger(split(c.jamBuka,".")[1]) AS buka,
          toInteger(split(c.jamTutup,".")[0])*60 + toInteger(split(c.jamTutup,".")[1]) AS tutupRaw
        WITH c, CASE WHEN tutupRaw <= buka THEN tutupRaw + 1440 ELSE tutupRaw END AS tutup
        WHERE tutup >= $tutupMin
        OPTIONAL MATCH (c)-[:MENYEDIAKAN_MENU]->(m)
        WHERE NOT m.nama STARTS WITH "+" AND NOT m.nama STARTS WITH "Add on"
        WITH c, tutup, min(m.harga) AS minHarga, count(m) AS jumlahMenu
        WHERE $budget = 0 OR (minHarga IS NOT NULL AND minHarga <= $budget)
        WITH c, tutup, minHarga, jumlahMenu,
          CASE WHEN c.gratisParkir = true THEN 2 ELSE 0 END
          + CASE WHEN tutup >= 1380 THEN 1 ELSE 0 END
          + CASE WHEN jumlahMenu > 0 THEN 1 ELSE 0 END AS skor
        RETURN c.nama AS nama,
          c.jamBuka + " - " + c.jamTutup +
            CASE WHEN minHarga IS NULL THEN " · belum ada data menu"
                 ELSE " · menu mulai Rp" + toString(minHarga) END AS sub,
          "Skor " + toString(skor) AS metric,
          [l IN labels(c) WHERE l <> "TempatBelajar"]
            + CASE WHEN c.gratisParkir = true THEN ["Parkir gratis"] ELSE [] END
            + CASE WHEN tutup >= 1380 THEN ["Buka malam"] ELSE [] END AS badges
        ORDER BY skor DESC, nama
        LIMIT 50
    ', compact('tipe', 'tutupMin', 'budget', 'parkir'));
    }
    public function detail(string $nama): array
    {
    $info = $this->db->run('MATCH (c:TempatBelajar {nama: $nama})
        RETURN c.nama AS nama, c.jamBuka AS buka, c.jamTutup AS tutup,
          c.gratisParkir AS parkir, coalesce(c.rating, 0) AS rating', compact('nama'));

    $menu = $this->db->run('MATCH (c:TempatBelajar {nama: $nama})-[:MENYEDIAKAN_MENU]->(m)
        RETURN labels(m) AS label, m.nama AS nama, m.harga AS harga
        ORDER BY m.harga', compact('nama'));

    return [$info[0] ?? null, $menu];
    }
    public function ratingVsHarga(string $area = ''): array
    {
    return $this->db->run('
        MATCH (c:Cafe)-[:BERLOKASI_DI]->(a:Area)
        WHERE ($area = "" OR a.nama = $area) AND c.rating IS NOT NULL
        MATCH (c)-[:MENYEDIAKAN_MENU]->(m:Minuman)
        WHERE NOT m.nama STARTS WITH "+"
          AND NOT toLower(m.nama) CONTAINS "bundle" AND NOT toLower(m.nama) CONTAINS "seliter"
          AND NOT toLower(m.nama) CONTAINS "goodness" AND NOT toLower(m.nama) CONTAINS "1 l"
          AND NOT toLower(m.nama) CONTAINS "1l" AND NOT toLower(m.nama) CONTAINS "700 ml"
        WITH a, c, avg(m.harga) AS hk
        WITH a, collect({c: c, hk: hk}) AS xs
        WHERE size(xs) >= 2
        UNWIND xs AS x
        WITH a, x.c AS c, x.hk AS hk, xs,
          reduce(s = 0.0, y IN xs | s + toFloat(y.c.rating)) / size(xs) AS rArea,
          reduce(s = 0.0, y IN xs | s + toFloat(y.hk)) / size(xs) AS hArea
        WITH a, c, hk, rArea, hArea,
          (toFloat(c.rating) - rArea) - (hk - hArea) / 10000.0 AS skor
        RETURN c.nama AS nama,
          a.nama + " · minuman rata-rata Rp" + toString(toInteger(round(hk)))
            + " (rata-rata area Rp" + toString(toInteger(round(hArea))) + ")" AS sub,
          c.rating AS metric,
          CASE WHEN toFloat(c.rating) > rArea AND hk < hArea
               THEN ["Rating & harga unggul"] ELSE ["Peringkat area"] END AS badges,
          skor AS skorNum
        ORDER BY skorNum DESC, nama
    ', ['area' => $area]);
    }
    public function daftarArea(): array
    {
    $rows = $this->db->run('MATCH (a:Area) WHERE a.nama <> "ITS" RETURN a.nama AS nama ORDER BY nama');
    return array_column($rows, 'nama');
    }
}
