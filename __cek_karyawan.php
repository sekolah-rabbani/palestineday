<?php

/*
| Sementara — memeriksa pembacaan balikan API karyawan terhadap Pld2026Karyawan.
| Dipanggil satu kasus per proses, karena Http::fake() menumpuk callback antar
| pemanggilan dan kasus kedua dan seterusnya akan memakai fake yang pertama.
|
|   php __cek_karyawan.php 0   ... dst
*/

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026Karyawan;
use App\Services\Pld2026Lokasi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

$master = new class extends Pld2026Lokasi {
    public function detail($id)
    {
        if (trim((string) $id) !== 'UBRSMP') {
            return null;
        }

        return (object) [
            'id' => 'UBRSMP', 'sublokasi' => 'SMP Bandung',
            'id_lokasi' => 'UBR', 'grup_jenjang' => 'SMP',
        ];
    }

    public function kotaDariUnit($idUnit): ?string
    {
        return trim((string) $idUnit) === 'UBRSMP' ? 'Bandung' : null;
    }
};

$kasus = [
    'bentuk baru (unit_id)' => [200, [
        'success' => true,
        'message' => 'Data lokasi karyawan ditemukan.',
        'data' => ['unit_id' => 'UBRSMP', 'id_lokasi' => 'UBR', 'nama' => 'SMP Bandung', 'jenjang' => 'SMP'],
    ]],
    'bentuk lama (lokasi_id) -> tanpa_lokasi' => [200, [
        'data' => ['lokasi_id' => 'UBRSMP', 'id_lokasi' => 'UBR', 'nama' => 'SMP Bandung'],
    ]],
    'objek user tanpa unit -> tanpa_lokasi' => [200, [
        'success' => true,
        'data' => ['id' => 3, 'name' => 'Admin', 'no_hp' => '08123'],
    ]],
    'unit_id null -> tanpa_lokasi' => [200, ['data' => ['unit_id' => null]]],
    'data null -> tanpa_lokasi' => [200, ['data' => null]],
    'unit tidak dikenal master -> tanpa_lokasi' => [200, ['data' => ['unit_id' => 'ZZZ']]],
    'success:false -> tanpa_lokasi' => [200, ['success' => false, 'message' => 'Tidak ditemukan.', 'data' => null]],
    'HTTP 404 -> tanpa_lokasi' => [404, []],
    'HTTP 500 -> gagal' => [500, []],
    'token kosong -> gagal' => [200, [], true],
];

$nomor = (int) ($argv[1] ?? 0);

if (! isset(array_values($kasus)[$nomor])) {
    echo 'kasus tidak ada: ' . $nomor . PHP_EOL;
    exit(1);
}

$nama = array_keys($kasus)[$nomor];
[$status, $body, $tanpaToken] = array_values($kasus)[$nomor] + [2 => false];

config(['pld2026.karyawan_api.token' => empty($tanpaToken) ? 'uji-token' : '']);

Cache::flush();
Http::fake(['*' => Http::response($body, $status)]);

$hasil = (new Pld2026Karyawan($master))->lokasi('081320969090');

printf(
    "%-42s %-13s unit=%-9s sekolah=%-6s kota=%s\n",
    $nama,
    $hasil['status'],
    var_export($hasil['unit'], true),
    var_export($hasil['kode_sekolah'], true),
    var_export($hasil['kota'], true)
);
