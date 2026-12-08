@php
    $statusCode = $statusCode
        ?? (isset($exception) && is_object($exception) && method_exists($exception, 'getStatusCode')
            ? $exception->getStatusCode()
            : 500);

    /*
     | Palet diperkaya dengan nuansa Palestina:
     | - hijau zaitun, merah semangka, hitam, putih gading
     | - aksen utama tiap status tetap unik
     */
    $map = [
        400 => ['title' => 'Permintaan Tidak Valid', 'desc' => 'Permintaan kamu tidak dapat kami proses. Periksa kembali data yang kamu kirim, lalu coba lagi.', 'icon' => 'alert', 'accent' => '#d97706', 'accent2' => '#b45309', 'retry' => false],
        401 => ['title' => 'Perlu Masuk Dahulu', 'desc' => 'Halaman ini hanya bisa dibuka setelah kamu masuk ke akun.', 'icon' => 'lock', 'accent' => '#475569', 'accent2' => '#1e293b', 'retry' => false],
        402 => ['title' => 'Pembayaran Diperlukan', 'desc' => 'Akses ke halaman ini memerlukan pembayaran yang masih belum diselesaikan.', 'icon' => 'wallet', 'accent' => '#0e7490', 'accent2' => '#155e75', 'retry' => false],
        403 => ['title' => 'Akses Ditolak', 'desc' => 'Kamu tidak memiliki izin untuk membuka halaman ini. Jika ini keliru, hubungi admin sekolah.', 'icon' => 'shield', 'accent' => '#b91c1c', 'accent2' => '#7f1d1d', 'retry' => false],
        404 => ['title' => 'Halaman Tidak Ditemukan', 'desc' => 'Sepertinya halaman yang kamu cari sudah dipindahkan, dihapus, atau memang tidak pernah ada.', 'icon' => 'search', 'accent' => '#7e22ce', 'accent2' => '#4c1d95', 'retry' => false],
        405 => ['title' => 'Metode Tidak Diizinkan', 'desc' => 'Cara mengakses halaman ini tidak didukung. Silakan kembali lewat menu yang tersedia.', 'icon' => 'ban', 'accent' => '#c2410c', 'accent2' => '#9a3412', 'retry' => false],
        408 => ['title' => 'Waktu Habis', 'desc' => 'Permintaan kamu memakan waktu terlalu lama sehingga dihentikan. Coba muat ulang halaman.', 'icon' => 'clock', 'accent' => '#0369a1', 'accent2' => '#075985', 'retry' => true],
        419 => ['title' => 'Sesi Sudah Kedaluwarsa', 'desc' => 'Demi keamanan, halaman ini kedaluwarsa karena terlalu lama dibiarkan. Muat ulang lalu coba lagi.', 'icon' => 'clock', 'accent' => '#0284c7', 'accent2' => '#075985', 'retry' => true],
        422 => ['title' => 'Data Tidak Valid', 'desc' => 'Ada data yang belum sesuai. Periksa kembali isian kamu lalu kirim ulang.', 'icon' => 'alert', 'accent' => '#ca8a04', 'accent2' => '#a16207', 'retry' => false],
        429 => ['title' => 'Terlalu Banyak Permintaan', 'desc' => 'Kamu mengirim permintaan terlalu sering. Tenang, tunggu sebentar lalu coba lagi.', 'icon' => 'hourglass', 'accent' => '#b45309', 'accent2' => '#92400e', 'retry' => true],
        500 => ['title' => 'Terjadi Kesalahan Server', 'desc' => 'Ada sesuatu yang tidak berjalan semestinya di sisi kami. Tim kami sudah menerima laporannya.', 'icon' => 'server', 'accent' => '#b91c1c', 'accent2' => '#7f1d1d', 'retry' => true],
        502 => ['title' => 'Respons Server Bermasalah', 'desc' => 'Server menerima jawaban yang tidak valid saat memproses permintaan kamu. Coba beberapa saat lagi.', 'icon' => 'server', 'accent' => '#991b1b', 'accent2' => '#450a0a', 'retry' => true],
        503 => ['title' => 'Layanan Sedang Istirahat', 'desc' => 'Kami sedang melakukan perawatan agar layanan makin baik. Silakan kembali beberapa saat lagi.', 'icon' => 'wrench', 'accent' => '#15803d', 'accent2' => '#14532d', 'retry' => true],
        504 => ['title' => 'Server Terlalu Lama Merespons', 'desc' => 'Permintaan kamu tidak selesai tepat waktu. Coba muat ulang dalam beberapa saat.', 'icon' => 'clock', 'accent' => '#0e7490', 'accent2' => '#083344', 'retry' => true],
    ];

    $data = $map[$statusCode] ?? [
        'title' => 'Terjadi Kesalahan',
        'desc'  => 'Permintaan kamu tidak dapat kami selesaikan saat ini. Silakan coba lagi.',
        'icon'  => 'alert',
        'accent' => '#b91c1c',
        'accent2' => '#15803d',
        'retry' => true,
    ];

    $showDetail = config('app.debug') && isset($exception) && is_object($exception) && method_exists($exception, 'getMessage');

    // Warna khas Palestina — dipakai sebagai ornamen & glow sekunder
    $palestine = [
        'red'   => '#b91c1c',
        'green' => '#15803d',
        'black' => '#0f172a',
        'white' => '#f8fafc',
        'gold'  => '#ca8a04',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $data['accent'] }}">
    <title>{{ $statusCode }} &middot; {{ $data['title'] }} — PalestineDay Rabbani</title>
    <style>
        :root {
            --accent: {{ $data['accent'] }};
            --accent-2: {{ $data['accent2'] }};
            --pal-red: {{ $palestine['red'] }};
            --pal-green: {{ $palestine['green'] }};
            --pal-black: {{ $palestine['black'] }};
            --pal-gold: {{ $palestine['gold'] }};
            --ink: #1d2333;
            --ink-soft: #5b6478;
            --card: rgba(255, 253, 250, .78);
            --card-line: rgba(255, 255, 255, .92);
            --shadow: 0 34px 90px -34px rgba(24, 30, 48, .45), 0 2px 10px rgba(24, 30, 48, .06);
            --btn-ink: #ffffff;
        }

        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        html, body { height: 100%; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(16px, 4vmin, 56px);
            overflow-x: hidden;
            color: var(--ink);
            background: #fdfaf4;
            font-family: "Segoe UI", Roboto, "Helvetica Neue", system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* ================= Latar: Al-Aqsa + pola islami + semangka ================= */
        .fx {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        /* Siluet Al-Aqsa besar & samar di belakang */
        .aqsa-watermark {
            position: absolute;
            left: 50%;
            bottom: -2vmin;
            width: min(1200px, 140vmin);
            height: auto;
            transform: translateX(-50%);
            opacity: .075;
            color: var(--pal-black);
            pointer-events: none;
        }

        @media (prefers-color-scheme: dark) {
            .aqsa-watermark {
                opacity: .12;
                color: #f8fafc;
            }
        }

        /* Pola geometris islami (khatam / bintang 8) */
        .islamic-pattern {
            position: absolute;
            inset: -4px;
            opacity: .5;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='72' height='72' viewBox='0 0 72 72'><g fill='none' stroke='%2315803d' stroke-opacity='.14' stroke-width='1.1'><rect x='18' y='18' width='36' height='36' transform='rotate(45 36 36)'/><rect x='18' y='18' width='36' height='36'/><circle cx='36' cy='36' r='3' fill='%23b91c1c' fill-opacity='.18' stroke='none'/></g></svg>");
            background-size: 72px 72px;
            -webkit-mask-image: radial-gradient(ellipse 82% 70% at 50% 44%, #000 18%, transparent 76%);
            mask-image: radial-gradient(ellipse 82% 70% at 50% 44%, #000 18%, transparent 76%);
        }

        /* Blob warna semangka/zaitun */
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(clamp(48px, 8vmax, 110px));
            opacity: .42;
            will-change: transform;
        }

        .blob--red {
            width: 44vmax; height: 44vmax;
            top: -16vmax; left: -14vmax;
            background: radial-gradient(circle at 35% 35%, var(--pal-red), transparent 68%);
            animation: drift-1 22s ease-in-out infinite;
        }

        .blob--green {
            width: 42vmax; height: 42vmax;
            bottom: -18vmax; right: -12vmax;
            background: radial-gradient(circle at 60% 40%, var(--pal-green), transparent 68%);
            animation: drift-2 26s ease-in-out infinite;
        }

        .blob--accent {
            width: 30vmax; height: 30vmax;
            top: 40%; left: 54%;
            background: radial-gradient(circle at 50% 50%, var(--accent), transparent 66%);
            opacity: .22;
            animation: drift-3 18s ease-in-out infinite;
        }

        .blob--gold {
            width: 20vmax; height: 20vmax;
            top: 8%; right: 12%;
            background: radial-gradient(circle at 50% 50%, var(--pal-gold), transparent 70%);
            opacity: .16;
            animation: drift-3 20s ease-in-out 2s infinite reverse;
        }

        /* Biji semangka melayang */
        .seed {
            position: absolute;
            width: 10px; height: 14px;
            border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%;
            background: linear-gradient(160deg, #111827, #000000);
            opacity: .22;
            animation: seed-float 12s ease-in-out infinite;
        }
        .seed::after {
            content: "";
            position: absolute;
            inset: 2px 3px auto 3px;
            height: 4px;
            border-radius: 50%;
            background: rgba(255,255,255,.35);
        }
        .seed:nth-child(1) { top: 12%; left: 8%;  animation-delay: 0s;   transform: rotate(20deg); }
        .seed:nth-child(2) { top: 22%; left: 82%; animation-delay: 2.5s; transform: rotate(-30deg); }
        .seed:nth-child(3) { top: 68%; left: 14%; animation-delay: 4s;   transform: rotate(45deg); }
        .seed:nth-child(4) { top: 78%; left: 76%; animation-delay: 1.2s; transform: rotate(-15deg); }
        .seed:nth-child(5) { top: 46%; left: 92%; animation-delay: 3.4s; transform: rotate(60deg); }
        .seed:nth-child(6) { top: 58%; left: 4%;  animation-delay: 5.2s; transform: rotate(-50deg); }

        /* ================= Kartu utama ================= */
        .card {
            position: relative;
            z-index: 1;
            width: min(660px, 100%);
            padding: clamp(30px, 5vmin, 58px) clamp(22px, 5vmin, 58px) clamp(26px, 4.4vmin, 48px);
            text-align: center;
            background: var(--card);
            border: 1px solid var(--card-line);
            border-radius: clamp(22px, 3.4vmin, 34px);
            box-shadow: var(--shadow);
            -webkit-backdrop-filter: blur(20px) saturate(150%);
            backdrop-filter: blur(20px) saturate(150%);
            transform-style: preserve-3d;
            transition: transform .35s cubic-bezier(.22, .68, .28, 1);
            animation: card-in .75s cubic-bezier(.2, .75, .25, 1) both;
            overflow: hidden;
        }

        /* Bingkai garis emas/zaitun di dalam kartu */
        .card::before {
            content: "";
            position: absolute;
            inset: 10px;
            border-radius: calc(clamp(22px, 3.4vmin, 34px) - 8px);
            border: 1px solid color-mix(in srgb, var(--pal-green) 22%, transparent);
            pointer-events: none;
            z-index: 0;
        }

        /* Kilau tepi */
        .card::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1px;
            background: linear-gradient(140deg,
                rgba(255,255,255,.95),
                transparent 35%,
                color-mix(in srgb, var(--pal-green) 18%, transparent) 70%,
                color-mix(in srgb, var(--pal-red) 14%, transparent));
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            mask-composite: exclude;
            pointer-events: none;
        }

        /* Dahan zaitun kiri-atas & semangka kecil kanan-bawah */
        .ornament {
            position: absolute;
            pointer-events: none;
            opacity: .55;
            z-index: 0;
        }
        .ornament--olive {
            top: -6px; left: -10px;
            width: 130px; height: 130px;
            color: var(--pal-green);
            transform: rotate(-8deg);
        }
        .ornament--melon {
            bottom: -6px; right: -6px;
            width: 96px; height: 96px;
            transform: rotate(12deg);
        }

        /* ================= Hero (karakter + kode) ================= */
        .hero {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: clamp(6px, 2.4vmin, 22px);
            margin-bottom: clamp(2px, 1.2vmin, 10px);
            animation: rise-in .7s cubic-bezier(.2, .75, .25, 1) .08s both;
        }

        .scene {
            flex: 0 0 auto;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Badge semangka di bawah karakter */
        .melon-badge {
            position: absolute;
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            width: clamp(26px, 4.6vmin, 34px);
            height: auto;
            filter: drop-shadow(0 3px 6px rgba(0,0,0,.15));
            animation: melon-sway 4s ease-in-out infinite;
        }

        .kid {
            display: block;
            width: clamp(92px, 20vmin, 156px);
            height: auto;
            overflow: visible;
        }

        .kid-body { transform-box: fill-box; transform-origin: 50% 100%; animation: kid-breathe 3.8s ease-in-out infinite; }
        .kid-head { transform-box: fill-box; transform-origin: 50% 88%; animation: kid-bob 4.6s ease-in-out infinite; }
        .kid-shadow { transform-box: fill-box; transform-origin: 50% 50%; animation: kid-shadow 3.8s ease-in-out infinite; }
        .kid-eyes .eye { transform-box: fill-box; transform-origin: 50% 50%; animation: kid-blink 4.8s infinite; }

        .acc-search { transform-box: view-box; transform-origin: 186px 92px; animation: acc-sweep 4.6s ease-in-out infinite; }
        .acc-clock .clock-hand { transform-box: view-box; transform-origin: 186px 88px; animation: acc-spin 6s linear infinite; }
        .acc-hourglass { transform-box: view-box; transform-origin: 188px 94px; animation: acc-flip 5.4s ease-in-out infinite; }
        .acc-stop { transform-box: view-box; transform-origin: 180px 100px; animation: acc-push 2.6s ease-in-out infinite; }
        .acc-key { transform-box: view-box; transform-origin: 176px 82px; animation: acc-wiggle 3.4s ease-in-out infinite; }
        .acc-coin { transform-box: view-box; transform-origin: 186px 116px; animation: acc-bob 2.8s ease-in-out infinite; }
        .acc-q { transform-box: view-box; transform-origin: 186px 96px; animation: acc-qbob 3.2s ease-in-out infinite; }
        .acc-cone { transform-box: view-box; transform-origin: 186px 122px; animation: acc-bob 3.2s ease-in-out infinite; }
        .acc-stars { transform-box: view-box; transform-origin: 110px 108px; animation: acc-spin 9s linear infinite; }
        .acc-zzz .z { opacity: 0; animation: acc-zzz 3.2s ease-in-out infinite; }
        .acc-zzz .z2 { animation-delay: .6s; }
        .acc-zzz .z3 { animation-delay: 1.2s; }
        .acc-sweat path { transform-box: fill-box; transform-origin: 50% 0%; animation: acc-drop 2.4s ease-in infinite; }
        .acc-sweat path + path { animation-delay: .9s; }

        /* ================= Kode status ================= */
        .code {
            position: relative;
            z-index: 1;
            margin: 0;
            font-size: clamp(56px, 15vmin, 132px);
            font-weight: 800;
            line-height: .92;
            letter-spacing: -.045em;
            background: linear-gradient(135deg,
                var(--accent) 8%,
                var(--pal-red) 38%,
                var(--accent-2) 66%,
                var(--pal-green) 96%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 20px 28px rgba(29, 35, 51, .18));
            animation: float-y 6s ease-in-out infinite;
        }

        /* ================= Teks ================= */
        .title {
            position: relative;
            z-index: 1;
            margin: 0 0 .5em;
            font-size: clamp(20px, 3.2vmin, 30px);
            font-weight: 700;
            letter-spacing: -.01em;
            color: var(--ink);
            animation: rise-in .7s cubic-bezier(.2, .75, .25, 1) .22s both;
        }

        .title::after {
            content: "";
            display: block;
            width: 44px;
            height: 3px;
            margin: 12px auto 0;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--pal-red), var(--pal-black), var(--pal-green));
            opacity: .7;
        }

        .desc {
            position: relative;
            z-index: 1;
            max-width: 42ch;
            margin: 0 auto clamp(22px, 3.6vmin, 34px);
            font-size: clamp(13.5px, 1.7vmin, 16.5px);
            line-height: 1.65;
            color: var(--ink-soft);
            animation: rise-in .7s cubic-bezier(.2, .75, .25, 1) .3s both;
        }

        /* ================= Tombol ================= */
        .actions {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: clamp(10px, 1.8vmin, 14px);
            justify-content: center;
            animation: rise-in .7s cubic-bezier(.2, .75, .25, 1) .38s both;
        }

        .btn {
            --btn-pad-y: clamp(11px, 1.7vmin, 15px);
            --btn-pad-x: clamp(20px, 3.2vmin, 32px);
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: var(--btn-pad-y) var(--btn-pad-x);
            font-size: clamp(13px, 1.6vmin, 15px);
            font-weight: 600;
            line-height: 1;
            text-decoration: none;
            border: 0;
            border-radius: 999px;
            cursor: pointer;
            overflow: hidden;
            transition: transform .22s ease, box-shadow .22s ease, background-color .22s ease, color .22s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .btn svg {
            width: 1.05em; height: 1.05em;
            stroke: currentColor; fill: none;
            stroke-width: 2;
            stroke-linecap: round; stroke-linejoin: round;
        }

        .btn:focus-visible {
            outline: 3px solid color-mix(in srgb, var(--accent) 55%, transparent);
            outline-offset: 3px;
        }

        .btn--primary {
            color: var(--btn-ink);
            background: linear-gradient(135deg, var(--pal-red), var(--pal-green));
            box-shadow: 0 14px 28px -12px var(--pal-green);
        }

        .btn--primary::after {
            content: "";
            position: absolute;
            top: 0; left: -60%;
            width: 45%; height: 100%;
            background: linear-gradient(100deg, transparent, rgba(255,255,255,.55), transparent);
            transform: skewX(-18deg);
            animation: shine 3.6s ease-in-out 1.1s infinite;
        }

        .btn--primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 36px -12px var(--pal-green);
        }

        .btn--ghost {
            color: var(--ink);
            background: rgba(255, 255, 255, .62);
            border: 1px solid color-mix(in srgb, var(--pal-green) 20%, rgba(29,35,51,.1));
        }

        .btn--ghost:hover {
            transform: translateY(-2px);
            background: #fff;
            box-shadow: 0 14px 26px -16px rgba(29, 35, 51, .5);
        }

        .btn:active { transform: translateY(1px) scale(.99); }

        /* ================= Footer kecil ================= */
        .meta {
            position: relative;
            z-index: 1;
            margin: clamp(20px, 3.4vmin, 32px) 0 0;
            font-size: clamp(11px, 1.35vmin, 12.5px);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: color-mix(in srgb, var(--ink-soft) 72%, #ffffff);
            animation: rise-in .7s cubic-bezier(.2, .75, .25, 1) .46s both;
        }

        .meta b { color: var(--ink-soft); }

        /* Baris kecil dengan warna Palestina */
        .meta-flag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            font-size: clamp(10.5px, 1.25vmin, 11.5px);
            letter-spacing: .12em;
            text-transform: uppercase;
            color: color-mix(in srgb, var(--ink-soft) 80%, transparent);
            opacity: .85;
        }

        .meta-flag span.dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            display: inline-block;
        }
        .meta-flag span.dot.r { background: var(--pal-red); }
        .meta-flag span.dot.b { background: var(--pal-black); }
        .meta-flag span.dot.g { background: var(--pal-green); }

        .detail {
            position: relative;
            z-index: 1;
            margin: clamp(18px, 3vmin, 26px) auto 0;
            max-width: 100%;
            text-align: left;
            font-size: 12px;
            animation: rise-in .7s .5s both;
        }

        .detail summary { cursor: pointer; color: var(--ink-soft); font-weight: 600; outline-offset: 3px; }

        .detail pre {
            margin: 10px 0 0;
            padding: 12px 14px;
            max-height: 180px;
            overflow: auto;
            white-space: pre-wrap;
            word-break: break-word;
            border-radius: 12px;
            background: rgba(29, 35, 51, .06);
            color: var(--ink);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        /* ================= Responsif ================= */
        @media (max-height: 620px) and (orientation: landscape) {
            body { align-items: flex-start; }
            .card { width: min(780px, 100%); padding: clamp(16px, 3vmin, 26px) clamp(20px, 4vmin, 40px); }
            .hero { margin-bottom: 0; }
            .kid { width: clamp(70px, 14vmin, 104px); }
            .code { font-size: clamp(44px, 9vmin, 72px); }
            .desc { margin-bottom: 16px; }
            .ornament--olive { width: 90px; height: 90px; }
        }

        @media (max-width: 420px) {
            .actions { flex-direction: column; }
            .btn { width: 100%; }
        }

        /* ================= Mode gelap ================= */
        @media (prefers-color-scheme: dark) {
            :root {
                --ink: #eef1f8;
                --ink-soft: #a6b0c6;
                --card: rgba(18, 22, 32, .68);
                --card-line: rgba(255, 255, 255, .1);
                --shadow: 0 34px 90px -30px rgba(0, 0, 0, .8), 0 2px 10px rgba(0, 0, 0, .4);
            }

            body { background: #0a0d14; }

            .islamic-pattern {
                background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='72' height='72' viewBox='0 0 72 72'><g fill='none' stroke='%2322c55e' stroke-opacity='.14' stroke-width='1.1'><rect x='18' y='18' width='36' height='36' transform='rotate(45 36 36)'/><rect x='18' y='18' width='36' height='36'/><circle cx='36' cy='36' r='3' fill='%23ef4444' fill-opacity='.22' stroke='none'/></g></svg>");
            }

            .blob { opacity: .3; }
            .seed { opacity: .18; }

            .card::before {
                border-color: color-mix(in srgb, var(--pal-green) 35%, transparent);
            }

            .btn--ghost {
                background: rgba(255, 255, 255, .07);
                border-color: rgba(255, 255, 255, .16);
                color: var(--ink);
            }

            .btn--ghost:hover { background: rgba(255, 255, 255, .14); }
            .detail pre { background: rgba(255, 255, 255, .08); }
            .meta { color: color-mix(in srgb, var(--ink-soft) 80%, #000); }
            .ornament--olive { opacity: .35; }
            .ornament--melon { opacity: .7; }
        }

        /* ================= Reduced motion ================= */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .001ms !important;
            }
            .blob, .seed, .melon-badge { animation: none; }
        }

        /* ================= Keyframes ================= */
        @keyframes card-in { from { opacity: 0; transform: translateY(28px) scale(.97); } to { opacity: 1; transform: translateY(0) scale(1); } }
        @keyframes rise-in { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes float-y { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @keyframes kid-breathe { 0%, 100% { transform: scaleY(1); } 50% { transform: scaleY(1.02); } }
        @keyframes kid-bob { 0%, 100% { transform: rotate(-1.4deg); } 50% { transform: rotate(1.4deg); } }
        @keyframes kid-shadow { 0%, 100% { opacity: .13; transform: scaleX(1); } 50% { opacity: .09; transform: scaleX(.93); } }
        @keyframes kid-blink { 0%, 88%, 100% { transform: scaleY(1); } 92% { transform: scaleY(.08); } 95% { transform: scaleY(1); } }
        @keyframes acc-sweep { 0%, 100% { transform: rotate(-12deg) translateX(-2px); } 50% { transform: rotate(9deg) translateX(3px); } }
        @keyframes acc-spin { to { transform: rotate(360deg); } }
        @keyframes acc-flip { 0%, 38% { transform: rotate(0); } 50%, 88% { transform: rotate(180deg); } 100% { transform: rotate(180deg); } }
        @keyframes acc-push { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.08); } }
        @keyframes acc-wiggle { 0%, 100% { transform: rotate(-8deg); } 50% { transform: rotate(8deg); } }
        @keyframes acc-bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }
        @keyframes acc-qbob { 0%, 100% { transform: translateY(0) rotate(-7deg); } 50% { transform: translateY(-9px) rotate(7deg); } }
        @keyframes acc-zzz { 0% { opacity: 0; transform: translateY(6px) scale(.8); } 25% { opacity: .95; } 70% { opacity: .8; } 100% { opacity: 0; transform: translateY(-14px) scale(1.15); } }
        @keyframes acc-drop { 0% { opacity: 0; transform: translateY(-4px); } 25% { opacity: 1; } 100% { opacity: 0; transform: translateY(16px); } }
        @keyframes shine { 0%, 55% { left: -60%; } 85%, 100% { left: 130%; } }
        @keyframes drift-1 { 0%, 100% { transform: translate3d(0,0,0) scale(1); } 50% { transform: translate3d(6vmax, 5vmax, 0) scale(1.12); } }
        @keyframes drift-2 { 0%, 100% { transform: translate3d(0,0,0) scale(1); } 50% { transform: translate3d(-7vmax, -4vmax, 0) scale(1.15); } }
        @keyframes drift-3 { 0%, 100% { transform: translate3d(-50%,-50%,0) scale(1); opacity: .22; } 50% { transform: translate3d(-42%,-58%,0) scale(1.25); opacity: .34; } }
        @keyframes seed-float { 0%, 100% { transform: translateY(0) rotate(var(--r, 0deg)); } 50% { transform: translateY(-16px) rotate(calc(var(--r, 0deg) + 20deg)); } }
        @keyframes melon-sway { 0%, 100% { transform: translateX(-50%) rotate(-4deg); } 50% { transform: translateX(-50%) rotate(4deg); } }
    </style>
</head>
<body>
    <div class="fx" aria-hidden="true">
        <!-- Siluet Al-Aqsa (Dome of the Rock) — versi detail -->
        <svg class="aqsa-watermark" viewBox="0 0 1000 620" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <g fill="currentColor" fill-rule="evenodd" clip-rule="evenodd">

                <!-- ===== Bulan sabit di puncak ===== -->
                <path d="M500 18c-9 0-17 3-23 8 3 3 6 6 8 10 4-3 9-5 15-5 12 0 22 9 23 21h-10c-1-7-7-12-14-12-8 0-14 6-15 13h-10c1-14 12-25 26-25 4 0 7 1 10 2-3-7-10-12-18-12-4 0-7 1-10 3-3 3-5 7-6 11h-4c1-13 11-24 25-24 6 0 11 2 15 5 2-3 2-7 2-10-3-1-6-2-9-2-5 0-10 2-14 4-2-3-3-6-3-9 5-4 11-6 18-6z"/>

                <!-- ===== Kubah utama (besar, dengan tulang rusuk) ===== -->
                <!-- Dasar kubah -->
                <path d="M300 250c0-110 90-200 200-200s200 90 200 200v10H300v-10z"/>
                <!-- Lengkung kubah (inner glow) -->
                <path d="M320 250c0-100 80-180 180-180s180 80 180 180H320z" fill="none"/>
                <!-- Tulang rusuk vertikal kubah (garis putih) -->
                <g stroke="#fdfaf4" stroke-width="6" stroke-linecap="round" opacity="0.95">
                    <path d="M500 60v190"/>
                    <path d="M460 68v182"/>
                    <path d="M540 68v182"/>
                    <path d="M420 88v162"/>
                    <path d="M580 88v162"/>
                    <path d="M385 118v132"/>
                    <path d="M615 118v132"/>
                    <path d="M355 155v95"/>
                    <path d="M645 155v95"/>
                    <path d="M330 198v52"/>
                    <path d="M670 198v52"/>
                </g>
                <!-- Garis melintang di pangkal kubah -->
                <rect x="296" y="244" width="408" height="14" rx="4" fill="#fdfaf4" opacity="0.95"/>
                <rect x="300" y="258" width="400" height="8" rx="3" fill="#fdfaf4" opacity="0.95"/>

                <!-- ===== Drum segi delapan dengan jendela lengkung ===== -->
                <rect x="326" y="268" width="348" height="58" fill="currentColor"/>
                <!-- Jendela lengkung di drum (5 jendela) -->
                <g fill="#fdfaf4">
                    <path d="M360 318v-32c0-8 6-14 14-14s14 6 14 14v32h-28z"/>
                    <path d="M418 318v-32c0-8 6-14 14-14s14 6 14 14v32h-28z"/>
                    <path d="M476 318v-32c0-8 6-14 14-14s14 6 14 14v32h-28z"/>
                    <path d="M534 318v-32c0-8 6-14 14-14s14 6 14 14v32h-28z"/>
                    <path d="M592 318v-32c0-8 6-14 14-14s14 6 14 14v32h-28z"/>
                </g>

                <!-- ===== Atap datar drum (cornice) ===== -->
                <rect x="300" y="326" width="400" height="18" fill="currentColor"/>
                <rect x="288" y="344" width="424" height="12" fill="currentColor"/>

                <!-- ===== Badan bangunan segi delapan (atas) ===== -->
                <path d="M244 356h512l16 40H228l16-40z"/>
                <!-- Deret jendela kotak di tingkat atas -->
                <g fill="#fdfaf4">
                    <rect x="262" y="372" width="34" height="20"/>
                    <rect x="312" y="372" width="34" height="20"/>
                    <rect x="362" y="372" width="34" height="20"/>
                    <rect x="412" y="372" width="34" height="20"/>
                    <rect x="462" y="372" width="34" height="20"/>
                    <rect x="512" y="372" width="34" height="20"/>
                    <rect x="562" y="372" width="34" height="20"/>
                    <rect x="612" y="372" width="34" height="20"/>
                    <rect x="662" y="372" width="34" height="20"/>
                    <rect x="712" y="372" width="34" height="20"/>
                </g>

                <!-- ===== Tingkat tengah: deret lengkungan & pita kaligrafi ===== -->
                <rect x="228" y="404" width="544" height="30" fill="currentColor"/>
                <!-- Pita kaligrafi (garis-garis vertikal kecil) -->
                <g fill="#fdfaf4">
                    <rect x="244" y="412" width="6" height="14"/>
                    <rect x="256" y="412" width="4" height="14"/>
                    <rect x="266" y="412" width="6" height="14"/>
                    <rect x="278" y="412" width="4" height="14"/>
                    <rect x="288" y="412" width="6" height="14"/>
                    <rect x="300" y="412" width="4" height="14"/>
                    <rect x="310" y="412" width="6" height="14"/>
                    <rect x="322" y="412" width="4" height="14"/>
                    <rect x="332" y="412" width="6" height="14"/>
                    <rect x="344" y="412" width="4" height="14"/>
                    <rect x="354" y="412" width="6" height="14"/>
                    <rect x="366" y="412" width="4" height="14"/>
                    <rect x="376" y="412" width="6" height="14"/>
                    <rect x="388" y="412" width="4" height="14"/>
                    <rect x="398" y="412" width="6" height="14"/>
                    <rect x="410" y="412" width="4" height="14"/>
                    <rect x="420" y="412" width="6" height="14"/>
                    <rect x="432" y="412" width="4" height="14"/>
                    <rect x="442" y="412" width="6" height="14"/>
                    <rect x="454" y="412" width="4" height="14"/>
                    <rect x="464" y="412" width="6" height="14"/>
                    <rect x="476" y="412" width="4" height="14"/>
                    <rect x="486" y="412" width="6" height="14"/>
                    <rect x="498" y="412" width="4" height="14"/>
                    <rect x="508" y="412" width="6" height="14"/>
                    <rect x="520" y="412" width="4" height="14"/>
                    <rect x="530" y="412" width="6" height="14"/>
                    <rect x="542" y="412" width="4" height="14"/>
                    <rect x="552" y="412" width="6" height="14"/>
                    <rect x="564" y="412" width="4" height="14"/>
                    <rect x="574" y="412" width="6" height="14"/>
                    <rect x="586" y="412" width="4" height="14"/>
                    <rect x="596" y="412" width="6" height="14"/>
                    <rect x="608" y="412" width="4" height="14"/>
                    <rect x="618" y="412" width="6" height="14"/>
                    <rect x="630" y="412" width="4" height="14"/>
                    <rect x="640" y="412" width="6" height="14"/>
                    <rect x="652" y="412" width="4" height="14"/>
                    <rect x="662" y="412" width="6" height="14"/>
                    <rect x="674" y="412" width="4" height="14"/>
                    <rect x="684" y="412" width="6" height="14"/>
                    <rect x="696" y="412" width="4" height="14"/>
                    <rect x="706" y="412" width="6" height="14"/>
                    <rect x="718" y="412" width="4" height="14"/>
                    <rect x="728" y="412" width="6" height="14"/>
                    <rect x="740" y="412" width="4" height="14"/>
                    <rect x="750" y="412" width="6" height="14"/>
                </g>

                <!-- ===== Badan bangunan bawah: deret lengkungan utama ===== -->
                <rect x="228" y="434" width="544" height="150" fill="currentColor"/>

                <!-- Lengkungan utama (7 buah) + pintu -->
                <g fill="#fdfaf4">
                    <!-- Lengkung 1 (paling kiri, lebih rendah) -->
                    <path d="M252 584v-100c0-18 10-32 26-32s26 14 26 32v100h-52z"/>
                    <!-- Lengkung 2 -->
                    <path d="M320 584v-108c0-22 14-38 36-38s36 16 36 38v108h-72z"/>
                    <!-- Lengkung 3 -->
                    <path d="M408 584v-116c0-24 16-42 42-42s42 18 42 42v116h-84z"/>
                    <!-- Lengkung 4 (tengah, pintu utama) -->
                    <path d="M508 584v-120c0-26 18-46 46-46s46 20 46 46v120h-92z"/>
                    <!-- Lengkung 5 -->
                    <path d="M620 584v-116c0-24 16-42 42-42s42 18 42 42v116h-84z"/>
                    <!-- Lengkung 6 -->
                    <path d="M708 584v-108c0-22 14-38 36-38s36 16 36 38v108h-72z"/>
                    <!-- Lengkung 7 (paling kanan, lebih rendah) -->
                    <path d="M792 584v-100c0-18 10-32 26-32s26 14 26 32v100h-52z"/>
                </g>

                <!-- Detail pintu (garis vertikal di tengah tiap lengkungan) -->
                <g stroke="currentColor" stroke-width="4" stroke-linecap="round">
                    <path d="M278 584v-88"/>
                    <path d="M356 584v-96"/>
                    <path d="M450 584v-104"/>
                    <path d="M554 584v-108"/>
                    <path d="M662 584v-104"/>
                    <path d="M744 584v-96"/>
                    <path d="M818 584v-88"/>
                </g>

                <!-- ===== Garis atap miring & dasar ===== -->
                <path d="M210 588h580l20 16H190l20-16z"/>
                <rect x="180" y="604" width="640" height="14" rx="2"/>

            </g>
        </svg>

        <div class="islamic-pattern"></div>
        <div class="blob blob--red"></div>
        <div class="blob blob--green"></div>
        <div class="blob blob--accent"></div>
        <div class="blob blob--gold"></div>

        <!-- Biji semangka melayang -->
        <div class="seed"></div>
        <div class="seed"></div>
        <div class="seed"></div>
        <div class="seed"></div>
        <div class="seed"></div>
        <div class="seed"></div>
    </div>

    <main class="card" id="error-card">
        <!-- Ornamen dahan zaitun -->
        <svg class="ornament ornament--olive" viewBox="0 0 130 130" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M8 122 C 30 90, 54 60, 92 24" stroke-linecap="round"/>
            <!-- Daun zaitun -->
            <ellipse cx="30" cy="100" rx="14" ry="6" transform="rotate(-38 30 100)" fill="currentColor" opacity=".22"/>
            <ellipse cx="46" cy="82" rx="14" ry="6" transform="rotate(-32 46 82)" fill="currentColor" opacity=".22"/>
            <ellipse cx="62" cy="62" rx="13" ry="5.5" transform="rotate(-28 62 62)" fill="currentColor" opacity=".22"/>
            <ellipse cx="78" cy="44" rx="12" ry="5" transform="rotate(-22 78 44)" fill="currentColor" opacity=".22"/>
            <!-- Buah zaitun -->
            <circle cx="38" cy="74" r="4.2" fill="currentColor" opacity=".7"/>
            <circle cx="54" cy="54" r="4.2" fill="currentColor" opacity=".7"/>
        </svg>

        <!-- Ornamen semangka -->
        <svg class="ornament ornament--melon" viewBox="0 0 96 96" aria-hidden="true">
            <defs>
                <clipPath id="melonSlice">
                    <path d="M8 88 A40 40 0 0 1 88 88 Z"/>
                </clipPath>
            </defs>
            <!-- Kulit hijau luar -->
            <path d="M4 90 A44 44 0 0 1 92 90 Z" fill="#15803d" opacity=".92"/>
            <path d="M10 90 A38 38 0 0 1 86 90 Z" fill="#f8fafc" opacity=".95"/>
            <!-- Daging merah -->
            <path d="M14 90 A34 34 0 0 1 82 90 Z" fill="#dc2626"/>
            <!-- Biji -->
            <g fill="#0f172a">
                <ellipse cx="34" cy="78" rx="2.4" ry="3.6" transform="rotate(-18 34 78)"/>
                <ellipse cx="48" cy="72" rx="2.4" ry="3.6" transform="rotate(4 48 72)"/>
                <ellipse cx="62" cy="78" rx="2.4" ry="3.6" transform="rotate(18 62 78)"/>
                <ellipse cx="41" cy="82" rx="2.2" ry="3.2" transform="rotate(-8 41 82)"/>
                <ellipse cx="55" cy="82" rx="2.2" ry="3.2" transform="rotate(8 55 82)"/>
            </g>
        </svg>

        <div class="hero">
            <div class="scene">
                @include('errors.partials.character', ['statusCode' => $statusCode, 'accent' => $data['accent']])

                <!-- Badge semangka kecil di bawah karakter -->
                <svg class="melon-badge" viewBox="0 0 32 32" aria-hidden="true">
                    <path d="M2 30 A14 14 0 0 1 30 30 Z" fill="#15803d"/>
                    <path d="M5 30 A11 11 0 0 1 27 30 Z" fill="#f8fafc"/>
                    <path d="M7 30 A9 9 0 0 1 25 30 Z" fill="#dc2626"/>
                    <g fill="#0f172a">
                        <ellipse cx="12" cy="26" rx="1" ry="1.6" transform="rotate(-15 12 26)"/>
                        <ellipse cx="16" cy="24" rx="1" ry="1.6"/>
                        <ellipse cx="20" cy="26" rx="1" ry="1.6" transform="rotate(15 20 26)"/>
                    </g>
                </svg>
            </div>

            <h1 class="code">{{ $statusCode }}</h1>
        </div>

        <h2 class="title">{{ $data['title'] }}</h2>
        <p class="desc">{{ $data['desc'] }}</p>

        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn--primary">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11.2 12 4l8 7.2"/><path d="M6.2 9.6V19h11.6V9.6"/></svg>
                Ke Beranda
            </a>

            @if($data['retry'])
                <a href="{{ url()->current() }}" class="btn btn--ghost">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.6-5.9"/><path d="M20 4.6V10h-5.4"/></svg>
                    Muat Ulang
                </a>
            @else
                <button type="button" class="btn btn--ghost" onclick="errorGoBack()">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 6 8.5 12l6 6"/><path d="M8.5 12H20"/></svg>
                    Kembali
                </button>
            @endif
        </div>

        <p class="meta">PalestineDay Rabbani &middot; Kode <b>{{ $statusCode }}</b></p>
        <p class="meta-flag" aria-hidden="true">
            <span class="dot r"></span>
            <span class="dot b"></span>
            <span class="dot g"></span>
            <span>untuk palestina yang merdeka</span>
        </p>

        @if($showDetail)
            <details class="detail">
                <summary>Detail teknis (mode debug)</summary>
                <pre>{{ $exception->getMessage() }}</pre>
            </details>
        @endif
    </main>

    <script>
        function errorGoBack() {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = @json(url('/'));
            }
        }

        (function () {
            var card = document.getElementById('error-card');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var fine = window.matchMedia('(pointer: fine)').matches;

            if (!card || reduce || !fine) return;

            card.addEventListener('mousemove', function (event) {
                var rect = card.getBoundingClientRect();
                var x = (event.clientX - rect.left) / rect.width - 0.5;
                var y = (event.clientY - rect.top) / rect.height - 0.5;

                card.style.transform =
                    'perspective(1000px) rotateX(' + (-y * 5).toFixed(2) + 'deg) ' +
                    'rotateY(' + (x * 6).toFixed(2) + 'deg) translateY(-2px)';
            });

            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        })();
    </script>
</body>
</html>