<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = Illuminate\Support\Facades\DB::connection('mysql_secondary');
echo "kolom users: ", implode(', ', $c->getSchemaBuilder()->getColumnListing('users')), "\n\n";
foreach ($c->table('users')->where('id',2428)->orWhere('no_hp','085173044086')->orWhere('nik','085173044086')
        ->get() as $r) {
    echo 'id=',$r->id, ' | ', json_encode(array_intersect_key((array)$r, array_flip(['id','name','nama_lengkap','nik','no_hp','username']))), "\n";
}
