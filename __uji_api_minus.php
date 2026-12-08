<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$db  = DB::connection('mysql_secondary');
$sdr = DB::connection('mysql');

$ID = 'PLD26INUJI202610069999';

$db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->delete();
$sdr->table('tbl_daftar_donasi')->where('reference', $ID)->delete();

function buatBaris($db, $ID, $nominalDonasi, $kode, $dibayar, $tipe = 'online')
{
    $db->table('pl_2026_pendaftaran')->insert([
        'id_pendaftaran' => $ID,
        'tgl_daftar' => '2026-10-06',
        'email' => 'uji@example.invalid',
        'no_kontak' => '08120000000',
        'kategori_peserta' => 'internal',
        'tipe_pendaftaran' => $tipe,
        'jumlah_peserta' => 1,
        'biaya_pendaftaran' => 10000,
        'nominal_donasi' => $nominalDonasi,
        'kontribusi_operasional' => 0,
        'total_tanpa_kode_unik' => 10000 + $nominalDonasi,
        'kode_unik' => $kode,
        'total_pembayaran' => 10000 + $nominalDonasi + $kode,
        'status_bayar' => 'menunggu_verifikasi',
        'nominal_dibayar' => $dibayar,
    ]);
}

function panggil($app, $ID)
{
    // Singleton yang menyimpan keadaan permintaan sebelumnya wajib dilupakan,
    // kalau tidak permintaan kedua memakai sisa yang pertama.
    foreach (['request', 'auth', 'auth.driver', 'redirect'] as $s) {
        $app->forgetInstance($s);
    }
    Illuminate\Support\Facades\Facade::clearResolvedInstance('request');

    // Isinya JSON sungguhan, bukan parameter bag: dengan Content-Type
    // application/json Laravel membaca BODI-nya, bukan array parameter.
    $req = Illuminate\Http\Request::create(
        '/api/pld2026/verifikasi',
        'POST',
        [],
        [],
        [],
        [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PLD2026_TOKEN' => (string) config('pld2026.api.verifikasi.token'),
        ],
        json_encode(['id_pendaftaran' => $ID, 'ulangi' => true])
    );

    $res = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($req);

    return [$res->getStatusCode(), json_decode($res->getContent(), true)];
}

function bersihkan($db, $sdr, $ID)
{
    $db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->delete();
    $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->delete();
}

$token = trim((string) config('pld2026.api.verifikasi.token'));
echo 'Token terisi: '.($token === '' ? 'TIDAK — uji tidak bisa jalan' : 'ya').PHP_EOL.PHP_EOL;

if ($token === '') {
    exit(1);
}

$lulus = 0;
$gagal = 0;

function periksa($label, $dapat, $harus)
{
    global $lulus, $gagal;
    $ok = $dapat === $harus;
    $ok ? $lulus++ : $gagal++;
    printf("  %-24s %-14s %s\n", $label, var_export($dapat, true), $ok ? 'OK' : 'GAGAL, harusnya '.var_export($harus, true));
}

// =============================================================================
echo '=== A. Kurang jauh: bayar 14.000 dari 15.050 (kode unik 50) ==='.PHP_EOL;
bersihkan($db, $sdr, $ID);
buatBaris($db, $ID, 5000, 50, 14000);
[$kode, $body] = panggil($app, $ID);
$baris = $db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->first();
periksa('HTTP', $kode, 200);
periksa('status_bayar (balasan)', $body['status_bayar'], 'menunggu_verifikasi');
periksa('status_bayar (DB)', $baris->status_bayar, 'menunggu_verifikasi');
periksa('is_minus (DB)', (int) $baris->is_minus, 1);
periksa('dibalikkan', $body['dibalikkan'], true);
periksa('langkah.status', $body['langkah']['status'], false);
periksa('langkah.donasi', $body['langkah']['donasi'], false);
periksa('langkah.email', $body['langkah']['email'], null);
periksa('donasi_id', $body['donasi_id'], null);
periksa('selisih', $body['selisih'], -1050);
periksa('baris _sdr baru', $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->count(), 0);
periksa('baris notif_ulang_log', $db->table('pl_2026_notif_ulang_log')->where('id_pendaftaran', $ID)->count(), 0);
echo '  catatan: '.$body['catatan'].PHP_EOL;

echo PHP_EOL.'--- panggilan ULANG kasus A (idempoten) ---'.PHP_EOL;
[$kode2, $body2] = panggil($app, $ID);
$baris2 = $db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->first();
periksa('HTTP', $kode2, 200);
periksa('status tetap', $baris2->status_bayar, 'menunggu_verifikasi');
periksa('is_minus tetap', (int) $baris2->is_minus, 1);
periksa('_sdr tetap kosong', $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->count(), 0);

// =============================================================================
echo PHP_EOL.'=== B. Kurang tepat = kode unik: bayar 15.000 (kode unik habis) ==='.PHP_EOL;
bersihkan($db, $sdr, $ID);
buatBaris($db, $ID, 5000, 50, 15000);
[$kode, $body] = panggil($app, $ID);
$baris = $db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->first();
$donasi = $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->first();
periksa('HTTP', $kode, 200);
periksa('status_bayar', $baris->status_bayar, 'terverifikasi');
periksa('is_minus', (int) $baris->is_minus, 0);
periksa('nominal di _sdr', $donasi ? (int) round((float) $donasi->nominal) : null, 5000);
periksa('amount_received', $donasi ? (int) round((float) $donasi->amount_received) : null, 5000);
periksa('total_fee', $donasi ? (int) round((float) $donasi->total_fee) : null, 0);
periksa('balasan donasi', $body['donasi'], 5000);
periksa('selisih', $body['selisih'], -50);

// =============================================================================
echo PHP_EOL.'=== C. On-the-spot kurang jauh: bayar 14.000 ==='.PHP_EOL;
bersihkan($db, $sdr, $ID);
buatBaris($db, $ID, 5000, 50, 14000, 'on_the_spot');
$db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->update(['status_bayar' => 'terverifikasi_ots']);
[$kode, $body] = panggil($app, $ID);
$baris = $db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->first();
periksa('HTTP', $kode, 200);
periksa('status_bayar', $baris->status_bayar, 'terverifikasi_ots');
periksa('is_minus', (int) $baris->is_minus, 1);
periksa('langkah.email', $body['langkah']['email'], null);

// =============================================================================
echo PHP_EOL.'=== D. Lebih bayar: 15.500 dari 15.050 (lebih 450) ==='.PHP_EOL;
bersihkan($db, $sdr, $ID);
buatBaris($db, $ID, 5000, 50, 15500);
[$kode, $body] = panggil($app, $ID);
$donasi = $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->first();
periksa('HTTP', $kode, 200);
periksa('nominal di _sdr', $donasi ? (int) round((float) $donasi->nominal) : null, 5500);
periksa('balasan donasi', $body['donasi'], 5500);
periksa('selisih', $body['selisih'], 450);
periksa('status_bayar', $body['status_bayar'], 'terverifikasi');
periksa('dibalikkan', $body['dibalikkan'], false);

// =============================================================================
echo PHP_EOL.'=== E. Tanpa info nominal (perilaku lama harus utuh) ==='.PHP_EOL;
bersihkan($db, $sdr, $ID);
buatBaris($db, $ID, 5000, 50, null);
$db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->update(['nominal_dibayar' => null]);
[$kode, $body] = panggil($app, $ID);
$donasi = $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->first();
periksa('HTTP', $kode, 200);
periksa('nominal di _sdr', $donasi ? (int) round((float) $donasi->nominal) : null, 5050);
periksa('nominal_dibayar di balasan', $body['nominal_dibayar'], null);
periksa('selisih di balasan', $body['selisih'], null);
periksa('status_bayar', $body['status_bayar'], 'terverifikasi');

// =============================================================================
echo PHP_EOL.'=== F. Donasi 0, kode unik 50, kurang tepat 50 -> tidak ada baris ==='.PHP_EOL;
bersihkan($db, $sdr, $ID);
buatBaris($db, $ID, 0, 50, 10000);
[$kode, $body] = panggil($app, $ID);
$baris = $db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->first();
periksa('HTTP', $kode, 200);
periksa('status_bayar', $baris->status_bayar, 'terverifikasi');
periksa('baris _sdr', $sdr->table('tbl_daftar_donasi')->where('reference', $ID)->count(), 0);
periksa('langkah.donasi', $body['langkah']['donasi'], false);
periksa('is_minus', $body['is_minus'], 0);
echo '  catatan: '.$body['catatan'].PHP_EOL;

bersihkan($db, $sdr, $ID);
echo PHP_EOL.'Bersih: sisa baris uji = '.$db->table('pl_2026_pendaftaran')->where('id_pendaftaran', $ID)->count()
   .', sisa donasi uji = '.$sdr->table('tbl_daftar_donasi')->where('reference', $ID)->count().PHP_EOL;
echo PHP_EOL."LULUS: $lulus   GAGAL: $gagal".PHP_EOL;
