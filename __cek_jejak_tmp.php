<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$p = new App\Models\Pld2026Pendaftaran();
$p->setRawAttributes([
  'id'=>1,'id_pendaftaran'=>'PLD26INARC202609170001','tgl_daftar'=>'2026-09-17 10:00:00',
  'email'=>'uji@example.com','no_kontak'=>'628123456789','kategori_peserta'=>'internal',
  'kota'=>'Kota Bandung','unit'=>'ARC','unit_nama'=>'SMP Rabbani','kelas'=>'8A',
  'jumlah_peserta'=>2,'biaya_pendaftaran'=>30000,'nominal_donasi'=>25000,
  'kontribusi_operasional'=>5000,'total_tanpa_kode_unik'=>60000,'kode_unik'=>123,
  'total_pembayaran'=>60123,'status_bayar'=>'menunggu_pembayaran',
], true);
$p->setRelation('peserta', collect());

$html = view('pld2026.pembayaran', [
  'pendaftaran'=>$p,'qrisAsset'=>config('pld2026.qris_asset'),
  'waPanitia'=>config('pld2026.wa_panitia'),'merchandiseUrl'=>config('pld2026.merchandise_url'),
  'hariH'=>config('pld2026.hari_h'),
])->render();

foreach (['barcode','Saya telah membayar'] as $cari) {
  echo "\n--- jejak '{$cari}' ---\n";
  foreach (explode("\n", $html) as $i => $baris) {
    if (stripos($baris, $cari) !== false) {
      echo sprintf("%4d | %s\n", $i + 1, trim(mb_substr($baris, 0, 150)));
    }
  }
}
