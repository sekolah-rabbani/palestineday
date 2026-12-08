<?php
/**
 * Skrip sekali pakai: jalankan berkas __pld2026_barulagi_*.sql terhadap
 * database sementara, dua kali, untuk membuktikan idempotent dan sah di
 * MySQL 8. Database sementaranya dibuang lagi di akhir.
 * Hapus berkas ini setelah dipakai.
 */

require __DIR__ . '/vendor/autoload.php';

$env = [];
foreach (file(__DIR__ . '/.env') as $baris) {
    $baris = trim($baris);
    if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) {
        continue;
    }
    [$k, $v] = explode('=', $baris, 2);
    $env[trim($k)] = trim($v, " \t\"'");
}

$host = $env['DB_SECONDARY_HOST'] ?? '127.0.0.1';
$port = $env['DB_SECONDARY_PORT'] ?? '3306';
$user = $env['DB_SECONDARY_USERNAME'] ?? 'root';
$pass = $env['DB_SECONDARY_PASSWORD'] ?? '';

$uji = 'pld2026_uji_idempotent';

$pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$pdo->exec("DROP DATABASE IF EXISTS `{$uji}`");
$pdo->exec("CREATE DATABASE `{$uji}` DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$uji}`");

echo "Database uji     : {$uji}\n\n";

// Tabel dasar 2026, supaya berkas barulagi punya sasaran seperti di produksi.
foreach (['01_create_pl_2026_pendaftaran.sql', '02_create_pl_2026_peserta.sql', '03_create_pl_2026_akses.sql'] as $f) {
    jalankan($pdo, __DIR__ . '/__sql_pld_2026/' . $f, $uji);
}
echo "Tabel dasar dibuat.\n";

// Satu baris data lama, untuk membuktikan ALTER-nya tidak merusak baris
// yang sudah ada dan baris itu ikut jadi 'online'.
$pdo->exec("INSERT INTO pl_2026_pendaftaran
    (id_pendaftaran, tgl_daftar, email, no_kontak, kategori_peserta, kota, unit, jumlah_peserta,
     biaya_pendaftaran, nominal_donasi, kontribusi_operasional, total_tanpa_kode_unik, kode_unik,
     total_pembayaran, status_bayar, setuju_kebenaran, setuju_dokumentasi)
    VALUES ('PLD26INARC202609170001','2026-09-17','uji@contoh.com','62811','internal','Bandung','ARC',1,
            15000,25000,0,40000,123,40123,'terverifikasi',1,1)");
echo "Satu baris lama disisipkan.\n\n";

$berkas = [
    '__sql_pld_2026/__pld2026_barulagi_01_tipe_pendaftaran.sql',
    '__sql_pld_2026/__pld2026_barulagi_02_pengaturan.sql',
];

for ($putaran = 1; $putaran <= 2; $putaran++) {
    echo "=== Putaran {$putaran} ===\n";
    foreach ($berkas as $f) {
        jalankan($pdo, __DIR__ . '/' . $f, $uji);
    }
    echo "\n";
}

// ---- Pemeriksaan ----
echo "=== Hasil ===\n";

$kolom = $pdo->query("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                      FROM information_schema.COLUMNS
                      WHERE TABLE_SCHEMA='{$uji}' AND TABLE_NAME='pl_2026_pendaftaran'
                        AND COLUMN_NAME IN ('tipe_pendaftaran','ots_by','ots_at')
                      ORDER BY COLUMN_NAME")->fetchAll(PDO::FETCH_ASSOC);

foreach ($kolom as $k) {
    printf("kolom  %-18s %-32s null=%s default=%s\n",
        $k['COLUMN_NAME'], $k['COLUMN_TYPE'], $k['IS_NULLABLE'], var_export($k['COLUMN_DEFAULT'], true));
}
echo "kolom ditemukan  : " . count($kolom) . " (harus 3)\n";

$idx = $pdo->query("SELECT INDEX_NAME FROM information_schema.STATISTICS
                    WHERE TABLE_SCHEMA='{$uji}' AND TABLE_NAME='pl_2026_pendaftaran'
                      AND INDEX_NAME='idx_pl2026_tipe' LIMIT 1")->fetchColumn();
echo "index idx_pl2026_tipe : " . ($idx ?: 'TIDAK ADA') . "\n";

$baris = $pdo->query("SELECT id_pendaftaran, tipe_pendaftaran, ots_by, ots_at, total_pembayaran
                      FROM pl_2026_pendaftaran")->fetchAll(PDO::FETCH_ASSOC);
echo "baris lama       : " . json_encode($baris, JSON_UNESCAPED_UNICODE) . "\n";

$jumlah = $pdo->query("SELECT COUNT(*) FROM pl_2026_pengaturan")->fetchColumn();
echo "baris pengaturan : {$jumlah} (harus 16)\n";

$rusak = $pdo->query("SELECT COUNT(*) FROM pl_2026_pengaturan
                      WHERE tipe='json' AND nilai IS NOT NULL AND NOT JSON_VALID(nilai)")->fetchColumn();
echo "json rusak       : {$rusak} (harus 0)\n";

$hariH = $pdo->query("SELECT nilai FROM pl_2026_pengaturan WHERE kunci='hari_h'")->fetchColumn();
echo "hari_h           : {$hariH}\n";

$biaya = $pdo->query("SELECT nilai FROM pl_2026_pengaturan WHERE kunci='biaya_pendaftaran'")->fetchColumn();
echo "biaya_pendaftaran: {$biaya}\n";

// Buktikan mengubah nilai lalu mengulang berkasnya TIDAK menimpa nilai itu.
$pdo->exec("UPDATE pl_2026_pengaturan SET nilai='20000' WHERE kunci='biaya_pendaftaran'");
jalankan($pdo, __DIR__ . '/__sql_pld_2026/__pld2026_barulagi_02_pengaturan.sql', $uji, true);
$sesudah = $pdo->query("SELECT nilai FROM pl_2026_pengaturan WHERE kunci='biaya_pendaftaran'")->fetchColumn();
echo "setelah diubah jadi 20000 lalu berkas dijalankan ulang: {$sesudah} "
    . ($sesudah === '20000' ? '— OK, nilai panitia tidak tertimpa' : '— BAHAYA, nilai tertimpa') . "\n";

// Rollback
jalankan($pdo, __DIR__ . '/99_drop_pl_2026_tables.sql', $uji, true);
$sisa = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES
                     WHERE TABLE_SCHEMA='{$uji}' AND TABLE_NAME LIKE 'pl_2026%'")->fetchColumn();
echo "sisa tabel pl_2026 setelah 99_ : {$sisa} (harus 0)\n";

$pdo->exec("DROP DATABASE `{$uji}`");
echo "\nDatabase uji sudah dibuang.\n";

/**
 * @param bool $diam  benar = jangan cetak apa pun kecuali galat
 */
function jalankan(PDO $pdo, string $path, string $uji, bool $diam = false): void
{
    $sql = file_get_contents($path);

    // Berkasnya diawali USE sekolah_db; arahkan ke database uji saja.
    $sql = preg_replace('/^\s*USE\s+\w+\s*;/mi', "USE `{$uji}`;", $sql);

    // Buang komentar baris supaya tidak ada ';' di dalam komentar yang
    // memecah pernyataan.
    $bersih = [];
    foreach (explode("\n", $sql) as $baris) {
        $t = ltrim($baris);
        if (strpos($t, '--') === 0) {
            continue;
        }
        $bersih[] = $baris;
    }

    $pernyataan = array_filter(
        array_map('trim', explode(';', implode("\n", $bersih))),
        function ($p) { return $p !== ''; }
    );

    foreach ($pernyataan as $p) {
        try {
            $pdo->exec($p);
        } catch (\Throwable $e) {
            fwrite(STDERR, "GAGAL di " . basename($path) . ":\n" . substr($p, 0, 300) . "\n  -> " . $e->getMessage() . "\n");
            exit(1);
        }
    }

    if (! $diam) {
        echo "  OK  " . basename($path) . " (" . count($pernyataan) . " pernyataan)\n";
    }
}
