<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$pdo = new PDO("mysql:host=localhost;dbname=sekolah_db;charset=utf8mb4","root","");
$email = "demo.layout@contoh.test";
$pdo->exec("DELETE FROM pl_2026_peserta WHERE id_pendaftaran LIKE 'PLD26EXTDEMOLAY%'");
$pdo->exec("DELETE FROM pl_2026_pendaftaran WHERE id_pendaftaran LIKE 'PLD26EXTDEMOLAY%'");
$pdo->exec("DELETE FROM pl_2026_kolektif_batch WHERE unit='DEMOLAY'");

$pdo->exec("INSERT INTO pl_2026_kolektif_batch (kode_bayar,email,no_hp,kota,unit,jumlah_peserta,biaya_per_peserta,kode_unik,total_tagihan,status,created_at,updated_at) VALUES ('098','$email','62812','Bandung','DEMOLAY',12,15000,98,180098,'terverifikasi',NOW(),NOW())");
$bid = $pdo->lastInsertId();

$nama = ["Ahmad Fauzi","Siti Aminah","Muhammad Rizki Pratama","Nurul Hidayah",
  "Dimas Aditya Nugraha","Rina Marlina","Fajar Ramadhan","Dewi Lestari",
  "Hendra Gunawan","Ayu Puspita Sari","Bayu Setiawan","Fitri Handayani"];

$ins = $pdo->prepare("INSERT INTO pl_2026_pendaftaran (id_pendaftaran,tgl_daftar,email,no_kontak,kategori_peserta,tipe_pendaftaran,kota,unit,unit_nama,jumlah_peserta,biaya_pendaftaran,nominal_donasi,kontribusi_operasional,total_tanpa_kode_unik,kode_unik,total_pembayaran,status_bayar,id_kolektif_batch,created_at,updated_at) VALUES (?,CURDATE(),?,'62812','eksternal','online','Bandung','DEMOLAY','DEMOLAY',1,15000,0,0,15000,0,15000,'terverifikasi',?,NOW(),NOW())");
$insP = $pdo->prepare("INSERT INTO pl_2026_peserta (id_pendaftaran,id_urutan,no_peserta,nama_lengkap,kategori_peserta) VALUES (?,1,?,?,'eksternal')");
foreach ($nama as $i => $n) {
    $id = "PLD26EXTDEMOLAY20261110" . str_pad((string)($i+1), 4, "0", STR_PAD_LEFT);
    $ins->execute([$id, $email, $bid]);
    $insP->execute([$id, $id."-01", $n]);
}
echo "12 peserta demo dibuat (batch=$bid)" . PHP_EOL;
