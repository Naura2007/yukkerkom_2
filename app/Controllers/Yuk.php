<?php
namespace App\Controllers;

use App\Models\YukModel;

class Yuk extends BaseController
{
    private YukModel $m;

    public function __construct() { $this->m = new YukModel(); }

    private function page(string $menu, string $title, string $desc, callable $fn, array $x = [])
    {
        $rows = [];
        $error = null;
        try { $rows = $fn(); } catch (\Throwable $e) { $error = $e->getMessage(); }
        return view('yuk_list', $x + compact('menu', 'title', 'desc', 'rows', 'error'));
    }

    public function index()
    {
    $f = [
        'tipe'   => (string) $this->request->getGet('tipe'),
        'tutup'  => (int) $this->request->getGet('tutup'),
        'budget' => (int) $this->request->getGet('budget'),
        'parkir' => $this->request->getGet('parkir') === '1',
    ];

    $rows = [];
    $error = null;
    try {
        $rows = $this->m->cari($f['tipe'], $f['tutup'], $f['budget'], $f['parkir']);
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }

    $pilihan = [
        'tipe'   => ['' => 'Semua', 'Cafe' => 'Cafe', 'Perpustakaan' => 'Perpustakaan', 'CoWorkingSpace' => 'Co-working space'],
        'tutup'  => [0 => 'Bebas', 1260 => '21.00', 1320 => '22.00', 1380 => '23.00', 1440 => '00.00'],
        'budget' => [0 => 'Bebas', 20000 => 'Rp20.000', 25000 => 'Rp25.000', 30000 => 'Rp30.000'],
    ];

    return view('yuk_cari', compact('f', 'rows', 'error', 'pilihan') + ['menu' => 'cari', 'title' => 'Cari Tempat']);
    }

    public function jelajah()
    {
        $p = $this->request->getGet('parkir') === '1';
        $j = $this->request->getGet('malam') === '1';
        $form = [
            ['name' => 'parkir', 'label' => 'Parkir', 'options' => ['0' => 'Semua', '1' => 'Gratis'], 'value' => $p ? '1' : '0'],
            ['name' => 'malam', 'label' => 'Jam tutup', 'options' => ['0' => 'Semua', '1' => 'Mulai 23.00'], 'value' => $j ? '1' : '0'],
        ];
        return $this->page('jelajah', 'Jelajah Kafe', 'Cari kafe dengan banyak kriteria', fn() => $this->m->jelajah($p, $j), ['form' => $form]);
    }

    public function hemat()  { return $this->page('hemat', 'Ramah Mahasiswa Hemat', 'Parkir gratis dan minimal 2 paket makanan + minuman di bawah Rp40.000', fn() => $this->m->hemat()); }
    public function malam()  { return $this->page('malam', 'Kafe Hemat Jam Malam', 'Tutup mulai 23.00 dengan median harga minuman terjangkau', fn() => $this->m->malam()); }
    public function diskusi()
    {
        return $this->page('diskusi', 'Cocok untuk Kegiatan Bersama',
            'Kafe dengan menu snack untuk berbagi. Badge "Area outdoor" menunjukkan kafe yang punya area terbuka.',
            fn() => $this->m->diskusi());
    }    public function hub()    { return $this->page('hub', 'Kejenuhan Pasar per Area', 'Pemetaan kepadatan kafe dan rata-rata harga menu di tiap area sekitar kampus', fn() => $this->m->kejenuhan()); }
    public function transit(){ return $this->page('transit', 'Transit Cepat', 'Kurang dari 10 menit dari kampus', fn() => $this->m->transit()); }
    public function kluster(){ return $this->page('kluster', 'Kluster Persaingan', 'Pengelompokan kafe lewat community detection', fn() => $this->m->kluster()); }

    public function nilai()
    {
    $area = (string) $this->request->getGet('area');

    $opsi = ['' => 'Semua area'];
    $errorArea = null;
    try {
        foreach ($this->m->daftarArea() as $a) {
            $opsi[$a] = $a;
        }
    } catch (\Throwable $e) {
        $errorArea = 'Daftar area gagal dimuat: ' . $e->getMessage();
    }

    $form = [['name' => 'area', 'label' => 'Area', 'options' => $opsi, 'value' => $area]];

    return view('yuk_list', [
        'menu'   => 'nilai',
        'title'  => 'Rating Tinggi, Harga Minuman Murah',
        'desc'   => 'Kafe dengan rating di atas rata-rata areanya dan harga minuman lebih murah dari rata-rata area',
        'rows'   => $this->m->ratingVsHarga($area),
        'error'  => $errorArea,
        'form'   => $form,
        'stats'  => [],
    ]);
    }
  
    public function mushola()
    {
    $area = [];
    try { $area = $this->m->areaMinimMushola(); } catch (\Throwable $e) {}
    return $this->page('mushola', 'Akses Mushola', '',
        fn() => $this->m->mushola(), compact('area'));
    }
    public function rute()
    {
    $asal = (string) $this->request->getGet('asal');
    $opt = [
        'ITS' => 'ITS',
        'Keputih' => 'Keputih',
        'Mulyosari' => 'Mulyosari',
        'Gubeng' => 'Gubeng',
        'Semolowaru' => 'Semolowaru',
        'Dharmahusada' => 'Dharmahusada',
        'Gebang' => 'Gebang',
        'Klampis' => 'Klampis',
        'Manyar S.' => 'Manyar S.',
    ];

    // Approximate centers, [lat, lng]. Adjust to your exact points.
    $coords = [
        'ITS'          => [-7.2819, 112.7948],
        'Keputih'      => [-7.2937, 112.8028],
        'Mulyosari'    => [-7.2663, 112.7954],
        'Gubeng'       => [-7.2755, 112.7518],
        'Semolowaru'   => [-7.3000, 112.7747],
        'Dharmahusada' => [-7.2682, 112.7575],
        'Gebang'       => [-7.2790, 112.7900],
        'Klampis'      => [-7.2893, 112.7826],
        'Manyar S.'    => [-7.2840, 112.7690],
    ];

    $form = [['name' => 'asal', 'label' => 'Area Asal', 'options' => $opt, 'value' => $asal]];

    return $this->page('rute', 'Rute Malam', 'Rute terpendek dari area asal ke kafe hemat jam malam',
        fn() => $asal !== '' ? $this->m->rute($asal) : [],
        [
            'form'  => $form,
            'areas' => $coords,
            'focus' => $coords[$asal] ?? null,
        ]);
    }

    public function rekomendasi()
    {
        $user = (string) $this->request->getGet('user');
        $opt = ['Mahasiswa A' => 'Mahasiswa A', 'Mahasiswa B' => 'Mahasiswa B', 'Mahasiswa C' => 'Mahasiswa C']; // contoh
        $form = [['name' => 'user', 'label' => 'Mahasiswa', 'options' => $opt, 'value' => $user]];
        return $this->page('rekomendasi', 'Rekomendasi Tempat Baru', 'Berdasarkan kemiripan preferensi mahasiswa lain',
            fn() => $user !== '' ? $this->m->rekomendasi($user) : [], ['form' => $form]);
    }

    public function detail(string $nama)
    {
    $error = null;
    $info = null;
    $menu = [];
    try {
        [$info, $menu] = $this->m->detail($nama);
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }

    $kategori = ['Minuman' => [], 'MakananBerat' => [], 'Snack' => []];
    foreach ($menu as $m) {
        foreach (array_keys($kategori) as $k) {
            if (in_array($k, $m['label'], true)) {
                $kategori[$k][] = $m;
                break;
            }
        }
    }

    return view('yuk_detail', [
        'info' => $info, 'kategori' => $kategori, 'error' => $error,
        'menu' => 'cari', 'title' => $nama,
    ]);
    }
}
