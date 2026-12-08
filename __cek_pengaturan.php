<?php
/**
 * Skrip sekali pakai: buktikan Pld2026Pengaturan benar-benar membaca dari
 * tabel, dan benar-benar kembali ke config/pld2026.php kalau barisnya tidak ada.
 *
 * Seluruhnya dijalankan terhadap database SEMENTARA — koneksi mysql_secondary
 * dialihkan dulu sebelum query pertama, jadi sekolah_db tidak tersentuh.
 * Hapus berkas ini setelah dipakai.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026Pengaturan;
use Illuminate\Support\Facades\DB;

$uji = 'pld2026_uji_pengaturan';

// --- Siapkan database sementara berisi tabel pengaturan ---
$env = [];
foreach (file(__DIR__ . '/.env') as $b) {
    $b = trim($b);
    if ($b === '' || $b[0] === '#' || strpos($b, '=') === false) {
        continue;
    }
    [$k, $v] = explode('=', $b, 2);
    $env[trim($k)] = trim($v, " \t\"'");
}

$pdo = new PDO(
    'mysql:host=' . ($env['DB_SECONDARY_HOST'] ?? '127.0.0.1') . ';port=' . ($env['DB_SECONDARY_PORT'] ?? 3306),
    $env['DB_SECONDARY_USERNAME'] ?? 'root',
    $env['DB_SECONDARY_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec("USE `{$uji}`");

// Database dan tabelnya disiapkan lebih dulu oleh __cek_pengaturan.sh, yang
// memanggil berkas SQL-nya lewat klien mysql apa adanya — memecah pernyataan
// sendiri di PHP terbukti tidak bisa diandalkan (ada ';' di dalam string
// literal, dan berkasnya diawali blok komentar).

// --- Alihkan koneksi aplikasi ke database sementara itu ---
config(['database.connections.mysql_secondary.database' => $uji]);
DB::purge('mysql_secondary');
Pld2026Pengaturan::lupakan();

echo "Dibaca dari database uji: {$uji}\n\n";

// Perbandingan KETAT (===), bukan ==. Dengan ==, string '15000' dan integer
// 15000 terlihat sama — padahal justru itulah cacat yang ingin ditangkap di
// sini: kolomnya LONGTEXT, jadi tanpa casting yang benar semua nilai kembali
// sebagai string dan penjumlahannya salah tanpa suara.
$lapor = function (string $judul, $dapat, $harus) {
    $ok = $dapat === $harus;
    printf("%-46s %-28s %s\n", $judul, var_export($dapat, true), $ok ? 'OK' : '→ HARUS ' . var_export($harus, true));
};

// 1. Nilai baris tabel menang atas config.
$lapor('biaya_pendaftaran (dari tabel)', Pld2026Pengaturan::ambil('biaya_pendaftaran'), 15000);

// 2. Memo per-request memang TIDAK melihat perubahan di tengah request yang
//    sama — itu memang disengaja (satu request = satu pembacaan). Yang harus
//    dibuktikan adalah janji sesungguhnya: perubahan terlihat pada request
//    BERIKUTNYA, dan request berikutnya selalu proses PHP baru. Di sini proses
//    baru itu ditirukan dengan lupakan().
$pdo->exec("UPDATE pl_2026_pengaturan SET nilai='20000' WHERE kunci='biaya_pendaftaran'");
Pld2026Pengaturan::lupakan();
$lapor('setelah tabel diubah + lupakan memo', Pld2026Pengaturan::ambil('biaya_pendaftaran'), 20000);
$pdo->exec("UPDATE pl_2026_pengaturan SET nilai='15000' WHERE kunci='biaya_pendaftaran'");
Pld2026Pengaturan::lupakan();

// 3. Casting tipe.
$lapor('target_peserta_muri dicast integer', Pld2026Pengaturan::ambil('target_peserta_muri'), 1000);
$lapor('donasi_cepat jadi array', Pld2026Pengaturan::ambil('donasi_cepat'), [25000, 50000, 100000]);

// 4. Dot-notation ke dalam JSON.
$lapor("ambil('hari_h') berupa array", is_array(Pld2026Pengaturan::ambil('hari_h')), true);
$lapor("ambil('hari_h.tanggal')", Pld2026Pengaturan::ambil('hari_h.tanggal'), null);
$pdo->exec("UPDATE pl_2026_pengaturan SET nilai='{\"tanggal\":\"14 November 2026\",\"jam\":\"07.00\",\"lokasi\":\"GBP\",\"dibawa\":[\"matras\"],\"catatan\":null}' WHERE kunci='hari_h'");
Pld2026Pengaturan::lupakan();
$lapor("ambil('hari_h.tanggal') setelah diisi", Pld2026Pengaturan::ambil('hari_h.tanggal'), '14 November 2026');
$lapor("ambil('hari_h.lokasi')", Pld2026Pengaturan::ambil('hari_h.lokasi'), 'GBP');
$lapor("ambil('hari_h.tidak_ada', 'cadangan')", Pld2026Pengaturan::ambil('hari_h.tidak_ada', 'cadangan'), 'cadangan');

// 5. Baris DIHAPUS → kembali ke config/pld2026.php.
$pdo->exec("DELETE FROM pl_2026_pengaturan WHERE kunci='biaya_pendaftaran'");
Pld2026Pengaturan::lupakan();
$lapor('biaya_pendaftaran setelah baris dihapus', Pld2026Pengaturan::ambil('biaya_pendaftaran'), 15000);

// 6. Baris SENGAJA dikosongkan → TIDAK kembali ke config.
$pdo->exec("UPDATE pl_2026_pengaturan SET nilai=NULL WHERE kunci='batas_pendaftaran'");
Pld2026Pengaturan::lupakan();
$lapor('batas_pendaftaran dikosongkan', Pld2026Pengaturan::ambil('batas_pendaftaran'), null);
$pdo->exec("UPDATE pl_2026_pengaturan SET nilai='' WHERE kunci='batas_pendaftaran'");
Pld2026Pengaturan::lupakan();
$lapor('batas_pendaftaran diisi string kosong', Pld2026Pengaturan::ambil('batas_pendaftaran'), null);

// 7. Tanpa tabel sama sekali → config, dan tidak meledak.
$pdo->exec("DROP TABLE pl_2026_pengaturan");
Pld2026Pengaturan::lupakan();
$lapor('tabel hilang: biaya_pendaftaran', Pld2026Pengaturan::ambil('biaya_pendaftaran'), 15000);
$lapor('tabel hilang: batas_pendaftaran', Pld2026Pengaturan::ambil('batas_pendaftaran'), '2026-11-04 14:00');
$lapor('tabel hilang: semua() kosong', Pld2026Pengaturan::semua(), []);
$lapor('tabel hilang: daftar() kosong', Pld2026Pengaturan::daftar(), []);

$pdo->exec("DROP DATABASE `{$uji}`");
echo "\nDatabase uji sudah dibuang. sekolah_db tidak tersentuh.\n";
