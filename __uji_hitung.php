<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$c = $app->make(App\Http\Controllers\Pld2026VerifikasiController::class);
$m = new ReflectionMethod($c, 'hitungPembayaran');
$m->setAccessible(true);

function baris(array $v): App\Models\Pld2026Pendaftaran {
    $p = new App\Models\Pld2026Pendaftaran();
    $p->forceFill($v);
    return $p;
}

// total 15050 = biaya 10000 + donasi 5000 + kode 50
$pokok = ['total_pembayaran' => '15050.00', 'nominal_donasi' => '5000.00', 'kode_unik' => 50];

$kasus = [
    'tanpa info'          => [$pokok, null],
    'pas 15050'           => [$pokok, '15050.00'],
    'lebih 15500'         => [$pokok, '15500.00'],
    'kurang 50 -> 15000'  => [$pokok, '15000.00'],
    'kurang 25 -> 15025'  => [$pokok, '15025.00'],
    'kurang 51 -> 14999'  => [$pokok, '14999.00'],
    'kurang jauh 14000'   => [$pokok, '14000.00'],
    'nol -> tanpa info'   => [$pokok, '0.00'],
    'donasi 0, kode 50, kurang 50' => [['total_pembayaran'=>'10050.00','nominal_donasi'=>'0.00','kode_unik'=>50], '10000.00'],
    'donasi 0, kode 50, kurang 51' => [['total_pembayaran'=>'10050.00','nominal_donasi'=>'0.00','kode_unik'=>50], '9999.00'],
];

printf("%-32s %9s %9s %9s %9s %s\n", 'KASUS', 'DIBAYAR', 'DONASI', 'SELISIH', 'MINUS', 'ALASAN');
foreach ($kasus as $nama => [$nilai, $req]) {
    $r = Illuminate\Http\Request::create('/x', 'POST', $req === null ? [] : ['nominal_dibayar' => $req]);
    $h = $m->invoke($c, baris($nilai), $r);
    printf("%-32s %9s %9s %9s %9s %s\n",
        $nama,
        $h['dibayar'] === null ? '-' : $h['dibayar'],
        $h['donasi'] === null ? 'null' : $h['donasi'],
        $h['selisih'] === null ? '-' : $h['selisih'],
        $h['is_minus'] ? 'YA' : '-',
        $h['alasan'] ?? '-');
}

// Sumber nilai: baris dipakai bila request tidak mengirim
$r = Illuminate\Http\Request::create('/x', 'POST', []);
$p = baris($pokok); $p->nominal_dibayar = '14999.00';
$h = $m->invoke($c, $p, $r);
echo "\nDari KOLOM (14999.00): dibayar={$h['dibayar']} minus=".($h['is_minus']?'YA':'-')."\n";

// Request menang bila dikirim
$r = Illuminate\Http\Request::create('/x', 'POST', ['nominal_dibayar' => '15000.00']);
$h = $m->invoke($c, $p, $r);
echo "Dari REQUEST (15000.00): dibayar={$h['dibayar']} minus=".($h['is_minus']?'YA':'-')." donasi={$h['donasi']}\n";
