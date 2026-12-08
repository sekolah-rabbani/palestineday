{{--
    Karakter anak animasi untuk halaman error.
    Ekspresi, gender, dan aksesori mengikuti kode status.
    Dipakai lewat: @include('errors.partials.character', ['statusCode' => $statusCode, 'accent' => $data['accent']])
--}}
@php
    $statusCode = $statusCode ?? 500;
    $accent = $accent ?? '#8b5cf6';

    $cast = [
        400 => ['g' => 'girl', 'mood' => 'confused',  'acc' => 'question'],
        401 => ['g' => 'girl', 'mood' => 'thinking',  'acc' => 'key'],
        402 => ['g' => 'boy',  'mood' => 'thinking',  'acc' => 'coin'],
        403 => ['g' => 'boy',  'mood' => 'stern',     'acc' => 'stop'],
        404 => ['g' => 'girl', 'mood' => 'curious',   'acc' => 'search'],
        405 => ['g' => 'boy',  'mood' => 'stern',     'acc' => 'stop'],
        408 => ['g' => 'boy',  'mood' => 'rushed',    'acc' => 'clock'],
        419 => ['g' => 'girl', 'mood' => 'sleepy',    'acc' => 'clock'],
        422 => ['g' => 'girl', 'mood' => 'confused',  'acc' => 'question'],
        429 => ['g' => 'boy',  'mood' => 'surprised', 'acc' => 'hourglass'],
        500 => ['g' => 'girl', 'mood' => 'dizzy',     'acc' => 'none'],
        502 => ['g' => 'boy',  'mood' => 'dizzy',     'acc' => 'none'],
        503 => ['g' => 'boy',  'mood' => 'sleepy',    'acc' => 'cone'],
        504 => ['g' => 'girl', 'mood' => 'sleepy',    'acc' => 'none'],
    ];

    $cast   = $cast[$statusCode] ?? ['g' => 'girl', 'mood' => 'curious', 'acc' => 'question'];
    $isGirl = $cast['g'] === 'girl';
    $mood   = $cast['mood'];
    $acc    = $cast['acc'];

    $skin      = '#f9d5b4';
    $skinLine  = '#e6ae86';
    $hijab     = '#9d7bf2';
    $hijabDark = '#7c5cd6';
    $hair      = '#413a5c';
    $shirt     = $isGirl ? '#e7ddff' : '#cfe6ff';
    $shirtDark = $isGirl ? '#c9b6ff' : '#a3cdf8';
    $ink       = '#3b3550';
    $mouthC    = '#b3475f';
    $blush     = '#f7a8bb';
@endphp
<svg class="kid" viewBox="0 0 220 300" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi anak yang menggambarkan kondisi halaman ini">
    <defs>
        <linearGradient id="kidShirtGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $shirt }}"/>
            <stop offset="1" stop-color="{{ $shirtDark }}"/>
        </linearGradient>
        <linearGradient id="kidHijabGrad" x1="0.1" y1="0" x2="0.9" y2="1">
            <stop offset="0" stop-color="{{ $hijab }}"/>
            <stop offset="1" stop-color="{{ $hijabDark }}"/>
        </linearGradient>
    </defs>

    <ellipse class="kid-shadow" cx="110" cy="290" rx="58" ry="9" fill="#1d2333" opacity=".13"/>

    <g class="kid-body">
        <rect x="100" y="150" width="20" height="50" rx="9" fill="{{ $skinLine }}"/>
        <path d="M44 292 C44 232 58 200 84 190 C94 186 126 186 136 190 C162 200 176 232 176 292 Z" fill="url(#kidShirtGrad)"/>
        <ellipse cx="110" cy="192" rx="15" ry="6" fill="#ffffff" opacity=".35"/>
    </g>

    <g class="kid-head">
        @if($isGirl)
            <path d="M110 54 C156 54 176 90 176 130 C176 152 171 166 164 176 C160 184 154 188 146 191 C138 197 82 197 74 191 C66 188 60 184 56 176 C49 166 44 152 44 130 C44 90 64 54 110 54 Z" fill="url(#kidHijabGrad)"/>
            <path d="M110 64 C146 64 164 94 164 128" fill="none" stroke="#ffffff" stroke-opacity=".3" stroke-width="6" stroke-linecap="round"/>
            <path d="M80 186 C92 192 128 192 140 186" fill="none" stroke="#ffffff" stroke-opacity=".22" stroke-width="4" stroke-linecap="round"/>
        @else
            <ellipse cx="67" cy="128" rx="9" ry="11" fill="{{ $skinLine }}"/>
            <ellipse cx="153" cy="128" rx="9" ry="11" fill="{{ $skinLine }}"/>
        @endif

        <ellipse cx="110" cy="122" rx="43" ry="45" fill="{{ $skin }}"/>

        @if(!$isGirl)
            <path d="M67 132 C67 84 86 62 110 62 C136 62 153 84 153 132 C150 118 146 112 138 113 C130 105 120 104 110 109 C100 104 90 105 82 113 C74 112 70 118 67 132 Z" fill="{{ $hair }}"/>
        @endif

        <ellipse cx="84" cy="142" rx="9" ry="5.5" fill="{{ $blush }}" opacity=".6"/>
        <ellipse cx="136" cy="142" rx="9" ry="5.5" fill="{{ $blush }}" opacity=".6"/>

        {{-- Alis --}}
        <g fill="none" stroke="{{ $ink }}" stroke-width="3.2" stroke-linecap="round" opacity=".85">
            @switch($mood)
                @case('stern')
                    <path d="M88 108 L102 115"/><path d="M118 115 L132 108"/>
                    @break
                @case('dizzy')
                    <path d="M88 108 q7 -5 14 0"/><path d="M118 108 q7 -5 14 0"/>
                    @break
                @case('surprised')
                    <path d="M88 102 h14"/><path d="M118 102 h14"/>
                    @break
                @case('confused')
                    <path d="M88 111 L102 111"/><path d="M118 103 L132 111"/>
                    @break
                @case('sleepy')
                    <path d="M88 112 q7 4 14 0"/><path d="M118 112 q7 4 14 0"/>
                    @break
                @default
                    <path d="M88 107 L102 103"/><path d="M118 103 L132 107"/>
            @endswitch
        </g>

        {{-- Mata --}}
        @switch($mood)
            @case('sleepy')
                <g fill="none" stroke="{{ $ink }}" stroke-width="3.2" stroke-linecap="round">
                    <path d="M89 126 q7 7 14 0"/><path d="M117 126 q7 7 14 0"/>
                </g>
                @break
            @case('dizzy')
                <g stroke="{{ $ink }}" stroke-width="3.2" stroke-linecap="round">
                    <path d="M90 120 l12 12 M102 120 l-12 12"/>
                    <path d="M118 120 l12 12 M130 120 l-12 12"/>
                </g>
                @break
            @case('surprised')
                <g class="kid-eyes">
                    <g class="eye"><ellipse cx="96" cy="126" rx="6.6" ry="8.4" fill="{{ $ink }}"/><circle cx="93.7" cy="123" r="1.9" fill="#fff"/></g>
                    <g class="eye"><ellipse cx="124" cy="126" rx="6.6" ry="8.4" fill="{{ $ink }}"/><circle cx="121.7" cy="123" r="1.9" fill="#fff"/></g>
                </g>
                @break
            @default
                <g class="kid-eyes">
                    <g class="eye"><ellipse cx="96" cy="126" rx="5.4" ry="6.6" fill="{{ $ink }}"/><circle cx="94.2" cy="123.4" r="1.7" fill="#fff"/></g>
                    <g class="eye"><ellipse cx="124" cy="126" rx="5.4" ry="6.6" fill="{{ $ink }}"/><circle cx="122.2" cy="123.4" r="1.7" fill="#fff"/></g>
                </g>
        @endswitch

        {{-- Mulut --}}
        @switch($mood)
            @case('confused')
                <path d="M101 150 q6 -6 11 0 q6 6 11 0" fill="none" stroke="{{ $mouthC }}" stroke-width="3" stroke-linecap="round"/>
                @break
            @case('dizzy')
                <path d="M100 149 q6 7 11 0 q6 -7 11 0" fill="none" stroke="{{ $mouthC }}" stroke-width="3" stroke-linecap="round"/>
                @break
            @case('stern')
                <path d="M101 151 h16" fill="none" stroke="{{ $mouthC }}" stroke-width="3.2" stroke-linecap="round"/>
                @break
            @case('thinking')
                <path d="M103 151 h10" fill="none" stroke="{{ $mouthC }}" stroke-width="3.2" stroke-linecap="round"/>
                @break
            @case('sleepy')
                <ellipse cx="110" cy="151" rx="4" ry="5" fill="{{ $mouthC }}" opacity=".9"/>
                @break
            @case('surprised')
                <ellipse cx="110" cy="152" rx="6.5" ry="8.5" fill="{{ $mouthC }}"/>
                <ellipse cx="110" cy="155" rx="4" ry="4.5" fill="#7f2f45" opacity=".55"/>
                @break
            @case('rushed')
                <ellipse cx="110" cy="151" rx="4.5" ry="5.5" fill="{{ $mouthC }}"/>
                @break
            @default
                <ellipse cx="110" cy="150" rx="5" ry="5.8" fill="{{ $mouthC }}"/>
        @endswitch
    </g>

    {{-- Aksesori utama --}}
    @switch($acc)
        @case('search')
            <g class="acc-search">
                <circle cx="186" cy="92" r="26" fill="#ffffff" fill-opacity=".35" stroke="{{ $accent }}" stroke-width="6"/>
                <circle cx="186" cy="92" r="18" fill="#ffffff" fill-opacity=".5"/>
                <rect x="202" y="112" width="10" height="36" rx="5" fill="{{ $accent }}" transform="rotate(-45 207 130)"/>
            </g>
            @break
        @case('clock')
            <g class="acc-clock">
                <circle cx="186" cy="88" r="25" fill="#ffffff" stroke="{{ $accent }}" stroke-width="6"/>
                <circle cx="186" cy="88" r="3" fill="{{ $accent }}"/>
                <line class="clock-hand" x1="186" y1="88" x2="186" y2="70" stroke="{{ $accent }}" stroke-width="4" stroke-linecap="round"/>
                <line x1="186" y1="88" x2="198" y2="94" stroke="{{ $accent }}" stroke-width="4" stroke-linecap="round" opacity=".6"/>
            </g>
            @break
        @case('hourglass')
            <g class="acc-hourglass">
                <rect x="168" y="60" width="40" height="7" rx="3.5" fill="{{ $accent }}"/>
                <rect x="168" y="121" width="40" height="7" rx="3.5" fill="{{ $accent }}"/>
                <path d="M174 67 L202 67 L188 94 L202 121 L174 121 L188 94 Z" fill="#ffffff" fill-opacity=".55" stroke="{{ $accent }}" stroke-width="4" stroke-linejoin="round"/>
                <path d="M179 114 L197 114 L188 103 Z" fill="{{ $accent }}" opacity=".75"/>
            </g>
            @break
        @case('stop')
            <g class="acc-stop">
                <circle cx="180" cy="92" r="44" fill="{{ $accent }}" opacity=".1"/>
                <rect x="167" y="116" width="24" height="16" rx="7" fill="{{ $shirt }}"/>
                <rect x="160" y="76" width="40" height="44" rx="16" fill="{{ $skin }}" stroke="{{ $skinLine }}" stroke-width="2.5"/>
                <g fill="{{ $skin }}" stroke="{{ $skinLine }}" stroke-width="2.5">
                    <rect x="162" y="52" width="9" height="30" rx="4.5"/>
                    <rect x="173" y="46" width="9" height="36" rx="4.5"/>
                    <rect x="184" y="50" width="9" height="32" rx="4.5"/>
                    <rect x="195" y="56" width="9" height="26" rx="4.5"/>
                </g>
                <rect x="198" y="84" width="12" height="22" rx="6" fill="{{ $skin }}" stroke="{{ $skinLine }}" stroke-width="2.5" transform="rotate(20 204 95)"/>
            </g>
            @break
        @case('key')
            <g class="acc-key" fill="none" stroke="{{ $accent }}" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="170" cy="74" r="14"/>
                <path d="M180 84 L206 110"/>
                <path d="M196 100 l9 9 M203 93 l9 9"/>
            </g>
            @break
        @case('coin')
            <g class="acc-coin">
                <circle cx="186" cy="92" r="24" fill="#fbbf24" stroke="#d97706" stroke-width="4"/>
                <circle cx="186" cy="92" r="15" fill="none" stroke="#d97706" stroke-width="2.5" opacity=".6"/>
                <text x="186" y="98" text-anchor="middle" font-family="'Segoe UI', Arial, sans-serif" font-size="15" font-weight="800" fill="#92400e">Rp</text>
            </g>
            @break
        @case('question')
            <g class="acc-q" font-family="'Segoe UI', Arial, sans-serif" font-weight="800" fill="{{ $accent }}">
                <text x="186" y="118" text-anchor="middle" font-size="62">?</text>
                <text x="152" y="58" text-anchor="middle" font-size="24" opacity=".55">?</text>
            </g>
            @break
        @case('cone')
            <g class="acc-cone">
                <path d="M186 56 L204 118 H168 Z" fill="#fb923c"/>
                <path d="M186 56 L192 74 H180 Z" fill="#fdba74"/>
                <rect x="162" y="116" width="48" height="10" rx="5" fill="#ea580c"/>
                <rect x="174" y="84" width="24" height="9" rx="4.5" fill="#ffffff" opacity=".9"/>
                <rect x="170" y="100" width="32" height="9" rx="4.5" fill="#ffffff" opacity=".9"/>
            </g>
            @break
    @endswitch

    {{-- Efek tambahan sesuai suasana --}}
    @if($mood === 'sleepy')
        <g class="acc-zzz" font-family="'Segoe UI', Arial, sans-serif" font-weight="800" fill="{{ $accent }}">
            <text class="z z1" x="164" y="66" font-size="20">Z</text>
            <text class="z z2" x="180" y="46" font-size="15">Z</text>
            <text class="z z3" x="192" y="32" font-size="11">Z</text>
        </g>
    @elseif(in_array($mood, ['surprised', 'rushed']))
        <g class="acc-sweat" fill="#7dd3fc">
            <path d="M168 96 c0 0 7 9 7 13 a7 7 0 0 1-14 0 c0-4 7-13 7-13 Z"/>
            <path d="M198 122 c0 0 5 7 5 10 a5 5 0 0 1-10 0 c0-3 5-10 5-10 Z" opacity=".8"/>
        </g>
    @elseif($mood === 'dizzy')
        <g class="acc-stars" fill="{{ $accent }}">
            <path d="M135 30 L137.4 37.6 L145 40 L137.4 42.4 L135 50 L132.6 42.4 L125 40 L132.6 37.6 Z"/>
            <path d="M39 89 L40.7 94.3 L46 96 L40.7 97.7 L39 103 L37.3 97.7 L32 96 L37.3 94.3 Z" opacity=".75"/>
            <path d="M146 162 L147.9 168.1 L154 170 L147.9 171.9 L146 178 L144.1 171.9 L138 170 L144.1 168.1 Z" opacity=".85"/>
        </g>
    @endif
</svg>
