<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send any email
    | messages sent by your application. Alternative mailers may be setup
    | and used as needed; however, this mailer will be used by default.
    |
    */

    'default' => env('MAIL_MAILER', 'smtp'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers to be used while
    | sending an e-mail. You will specify which one you are using for your
    | mailers below. You are free to add additional mailers as required.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses",
    |            "postmark", "log", "array", "failover"
    |
    */

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => env('MAIL_HOST', 'smtp.mailgun.org'),
            'port' => env('MAIL_PORT', 587),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'auth_mode' => null,
        ],

        /*
        |----------------------------------------------------------------------
        | Palestine Day 2026 — mailer terpisah
        |----------------------------------------------------------------------
        | Modul 2026 sengaja TIDAK memakai mailer default di atas.
        |
        | Default dibiarkan apa adanya (di .env masih `mailhog`) supaya
        | perilaku pengiriman email Palestine Day 2025 tidak berubah sama
        | sekali. Kredensial 2026 dibaca dari variabel PLD2026_MAIL_* yang
        | terpisah, dan dipanggil eksplisit lewat Mail::mailer('pld2026').
        |
        | Karena Laravel hanya meresolusi mail.mailers.<nama> saat dipanggil
        | eksplisit, penambahan entri ini tidak menyentuh jalur 2025.
        */
        'pld2026' => [
            /*
            | Transport-nya bisa diganti lewat .env, dan itu ADA PERLUNYA.
            |
            | Jaringan kantor/sekolah banyak yang menutup port SMTP (25, 465,
            | 587) ke luar. Di mesin seperti itu SETIAP host SMTP gagal dengan
            | "Connection could not be established", dan yang terlihat di meja
            | pendaftaran cuma "Tiket GAGAL dikirim" — pesan yang sama persis
            | dengan kegagalan kata sandi, sehingga menyesatkan. Diperiksa
            | 2026-09-27 di mesin pengembangan: smtp.gmail.com, smtp.sendgrid.net,
            | smtp.mailgun.org, dan mail.rabbani.sch.id semuanya timeout
            | (HTTPS ke luar normal).
            |
            | Dengan PLD2026_MAIL_TRANSPORT=log, isi suratnya ditulis ke
            | storage/logs/laravel.log sehingga SELURUH alur tiket — tautan
            | akses, lampiran QR, halaman hasil — tetap bisa diuji tanpa
            | jaringan SMTP sama sekali.
            |
            | BAWAANNYA 'smtp' dan di server tidak perlu diisi apa pun. Jangan
            | pernah menyetelnya ke 'log' di server: pendaftar tidak akan
            | menerima tiketnya, dan tidak ada satu pun galat yang muncul.
            */
            'transport' => env('PLD2026_MAIL_TRANSPORT', 'smtp'),
            'host' => env('PLD2026_MAIL_HOST'),
            'port' => env('PLD2026_MAIL_PORT', 587),
            'encryption' => env('PLD2026_MAIL_ENCRYPTION', 'tls'),
            'username' => env('PLD2026_MAIL_USERNAME'),
            'password' => env('PLD2026_MAIL_PASSWORD'),

            /*
            | Batas waktu menyambung ke SMTP, dalam detik.
            |
            | SEBELUMNYA null, dan itu bukan "tanpa batas" melainkan "ikuti
            | default_socket_timeout" — 60 detik di hampir semua pemasangan PHP.
            | Di meja on-the-spot, panitia menekan "Konfirmasi Selesai" sambil
            | pendaftar berdiri di depannya: satu percobaan yang menggantung
            | satu menit berarti antrean berhenti, dan yang terlihat cuma
            | halaman yang tidak kunjung berpindah.
            |
            | 12 detik cukup untuk SMTP yang sehat — sambungan Gmail lazimnya
            | di bawah 2 detik — dan cukup pendek untuk menyerah pada jaringan
            | yang memang tidak bisa dihubungi. Bila hosting-nya lambat dan
            | email sehat ikut terputus, naikkan lewat PLD2026_MAIL_TIMEOUT
            | tanpa menyentuh berkas ini.
            */
            'timeout' => (int) (env('PLD2026_MAIL_TIMEOUT') ?: 12),

            'auth_mode' => null,

            /*
            | Domain yang dipakai menyusun Message-ID.
            |
            | Ini BUKAN kosmetik. Kalau kuncinya tidak ada, Laravel tidak
            | menyetel apa pun (lihat MailManager::createSwiftMailer), dan
            | SwiftMailer jatuh ke $_SERVER['SERVER_NAME']. Di server sungguhan
            | nilainya domain asli, tapi lewat `php artisan serve` nilainya
            | 127.0.0.1 — dan Message-ID yang terkirim jadi:
            |
            |     Message-ID: <a1b2c3...@127.0.0.1>
            |
            | Penerima memperlakukannya sebagai tanda surat dibuat mesin lokal,
            | jadi bobot spamnya naik. Menyetelnya di sini membuat Message-ID
            | sama di mana pun aplikasinya dijalankan.
            |
            | Isi dengan domain pengirimnya (bagian setelah @ pada from_address).
            */
            'domain' => env('PLD2026_MAIL_DOMAIN', 'rabbani.sch.id'),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'mailgun' => [
            'transport' => 'mailgun',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -t -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all e-mails sent by your application to be sent from
    | the same address. Here, you may specify a name and address that is
    | used globally for all e-mails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown Mail Settings
    |--------------------------------------------------------------------------
    |
    | If you are using Markdown based email rendering, you may configure your
    | theme and component paths here, allowing you to customize the design
    | of the emails. Or, you may simply stick with the Laravel defaults!
    |
    */

    'markdown' => [
        'theme' => 'default',

        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

];
