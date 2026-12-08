<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Cors
{
    public function handle(Request $request, Closure $next)
    {
        $respon = $next($request);

        // BinaryFileResponse (hasil response()->download()) TIDAK punya
        // method header(), sedangkan Response biasa punya. Memanggilnya
        // tanpa pemeriksaan membuat setiap unduhan berkas gagal dengan
        // "Call to undefined method ...::header()".
        if ($respon instanceof BinaryFileResponse) {
            $respon->headers->set('Access-Control-Allow-Origin', '*');
            $respon->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
            $respon->headers->set('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, X-Token-Auth, Authorization');

            return $respon;
        }

        return $respon
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, X-Token-Auth, Authorization');
    }
}
