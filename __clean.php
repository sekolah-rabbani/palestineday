<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$pdo = new PDO("mysql:host=localhost;dbname=sekolah_db;charset=utf8mb4","root","");
$pdo->exec("DELETE FROM pl_2026_peserta WHERE id_pendaftaran LIKE 'PLD26EXTDEMOLAY%'");
$pdo->exec("DELETE FROM pl_2026_pendaftaran WHERE id_pendaftaran LIKE 'PLD26EXTDEMOLAY%'");
$pdo->exec("DELETE FROM pl_2026_kolektif_batch WHERE unit='DEMOLAY'");
$pdo->exec("DELETE FROM pl_2026_kolektif_sesi WHERE email LIKE 'demo.layout%'");
$pdo->exec("DELETE FROM pl_2026_kolektif_otp WHERE email LIKE 'demo.layout%'");
echo "data demo dihapus" . PHP_EOL;
