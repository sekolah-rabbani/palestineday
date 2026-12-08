<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$app->forgetInstance('session.store');
$app->forgetInstance('redirect');
$app['auth']->forgetGuards();
$app['session']->forgetDrivers();

$store = $app['session']->driver();
$store->setId('ujilanjuts00000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), 2428);
$store->put('_token', 'tokenuji');
$store->save();

$req = Illuminate\Http\Request::create('/pld2026/pendaftaran-ots', 'GET');
$req->setLaravelSession($store);
$req->headers->set('X-CSRF-TOKEN', 'tokenuji');

try {
    $res = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($req);
    echo "STATUS " . $res->getStatusCode() . "\n";
    if ($res->getStatusCode() !== 200) {
        $isi = $res->getContent();
        if (preg_match('#<title>(.*?)</title>#s', $isi, $m)) echo "TITLE: " . trim(html_entity_decode(strip_tags($m[1]))) . "\n";
        if (preg_match('#<span class="exception-message"[^>]*>(.*?)</span>#s', $isi, $m)) echo "MSG: " . trim($m[1]) . "\n";
    }
} catch (Throwable $e) {
    echo "EXC: " . get_class($e) . ": " . $e->getMessage() . "\n";
    echo $e->getFile() . ":" . $e->getLine() . "\n";
}
