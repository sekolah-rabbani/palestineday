<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = view()->getFinder()->find("pld2026.pdf.kolektif-daftar");
$c = app("blade.compiler")->compileString(file_get_contents($path));
file_put_contents("__v.php", $c);
echo trim(shell_exec("php -l __v.php 2>&1")) . PHP_EOL;
@unlink("__v.php");
