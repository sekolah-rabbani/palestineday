<?php

namespace App\Services;

use App\Models\Pld2026Pendaftaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Seluruh email modul Palestine Day 2026 lewat sini.
 *
 * Sebelumnya hanya ada satu email, dan penyusunannya menempel di dalam
 * controller (Pld2026PendaftaranController::kirimTautanAkses). Begitu
 * jumlahnya jadi lima, menaruhnya di controller berarti tiap penambahan
 * jenis email menyentuh controller pendaftaran.
 *
 * DUA HAL YANG MENENTUKAN BENTUK KELAS INI:
 *
 * 1. TIDAK ADA METHOD YANG MELEMPAR EXCEPTION. Kegagalan dikembalikan
 *    sebagai false dan dicatat ke log. Alasannya: seluruh pemanggilnya
 *    berjalan SETELAH data tersimpan (pendaftaran sudah masuk database), jadi
 *    kegagalan SMTP tidak boleh membatalkan apa pun. Pengiriman juga sinkron —
 *    QUEUE_CONNECTION di proyek ini `sync` — sehingga exception di sini akan
 *    naik ke permintaan HTTP yang sedang berjalan.
 *
 * 2. DIKIRIM LEWAT ->send($view, ...), BUKAN ->html($htmlJadi). Ini bukan
 *    pilihan gaya: Mailer.php:266 menaruh objek pesan ke data view sebagai
 *    `$message` HANYA di jalur itu, dan view email verifikasi membutuhkannya
 *    untuk menyisipkan gambar tiket (`$message->embedData()`).
 */
class Pld2026Email
{
    /**
     * Pesan galat dari percobaan kirim TERAKHIR, atau null bila berhasil.
     *
     * Ada karena `false` saja tidak cukup untuk memutuskan apa yang harus
     * dilakukan panitia di meja on-the-spot. Sebelum ini, tiga sebab yang
     * sangat berbeda — jaringan memblokir port SMTP, kata sandi salah, dan
     * alamat pengirim ditolak — semuanya berakhir sebagai kalimat yang sama
     * di layar: "Tiket GAGAL dikirim". Panitia lalu menghubungi orang yang
     * salah, dan yang memperbaiki kode mencari di tempat yang salah.
     *
     * Karena itu kelas ini juga menyediakan ringkasGalat(), yang menerjemahkan
     * pesan mentah SwiftMailer menjadi satu kalimat yang bisa dibaca panitia.
     * Halaman pendaftar sendiri TIDAK memakainya: di sana sebab kegagalan
     * sengaja tidak disebut sama sekali — lihat catatan di
     * resources/views/pld2026/pembayaran.blade.php.
     *
     * HANYA berlaku untuk objek ini, dan hanya untuk kirim terakhir. Kelas ini
     * TIDAK didaftarkan sebagai singleton di container, jadi tiap `app()`
     * memberi instance baru — pemanggil yang butuh alasannya harus membaca
     * dari objek yang sama dengan yang mengirim, bukan memanggil app() dua
     * kali. Lihat Pld2026OtsController::kirimEmail() sebagai contohnya.
     */
    private $galatTerakhir = null;

    /* -----------------------------------------------------------------
     | Berkas view
     * ---------------------------------------------------------------- */
    private const VIEW_PENDAFTARAN  = 'pld2026.emails.pendaftaran';
    private const VIEW_AKSES        = 'pld2026.emails.akses';
    private const VIEW_PENGINGAT    = 'pld2026.emails.pengingat-bayar';
    private const VIEW_TERVERIFIKASI = 'pld2026.emails.terverifikasi';
    private const VIEW_HARI_H       = 'pld2026.emails.pengingat-hari-h';
    private const VIEW_TERVERIFIKASI_OTS = 'pld2026.emails.terverifikasi-ots';
    private const VIEW_KOLEKTIF_DAFTAR     = 'pld2026.emails.kolektif-daftar';
    private const VIEW_KOLEKTIF_VERIFIKASI = 'pld2026.emails.kolektif-verifikasi';
    private const VIEW_KOLEKTIF_OTP        = 'pld2026.emails.kolektif-otp';

    /** Nama acara, dipakai di beberapa subjek. */
    private const ACARA = 'Palestine Day 2026';

    /**
     * Keenam jenis email beserta keterangannya.
     *
     * Satu-satunya daftar jenis yang ada: panel uji dan pesan galat
     * memakainya bersama-sama, jadi menambah jenis email tidak perlu
     * menyunting dua tempat.
     *
     * `butuh_id` menandai jenis yang isinya berasal dari satu baris
     * pendaftaran. Alamat email (jenis `akses`) tidak butuh — isinya justru
     * daftar SEMUA pendaftaran milik satu alamat.
     */
    public static function jenis(): array
    {
        return [
            'pendaftaran' => [
                'keterangan' => 'Email 1 — dikirim setelah pendaftaran tersimpan',
                'butuh_id' => true,
            ],
            'akses' => [
                'keterangan' => 'Email 2 — pendaftar lupa nomor pendaftarannya',
                'butuh_id' => false,
            ],
            'pengingat-bayar' => [
                'keterangan' => 'Email 3 — pengingat bila belum dibayar lebih dari 3 hari',
                'butuh_id' => true,
            ],
            'terverifikasi' => [
                'keterangan' => 'Email 4 — pembayaran diverifikasi panitia, beserta gambar tiket',
                'butuh_id' => true,
            ],
            'pengingat-hari-h' => [
                'keterangan' => 'Email 5 — pengingat H-1',
                'butuh_id' => true,
            ],
            'terverifikasi-ots' => [
                'keterangan' => 'Email 6 — pendaftaran on-the-spot selesai di meja panitia',
                'butuh_id' => true,
            ],
        ];
    }

    /**
     * Nominal dalam bentuk "Rp 40.123".
     *
     * Dipisahkan supaya formatnya tidak ditulis ulang di tiap view — dan
     * supaya tidak ada view yang diam-diam memakai number_format dengan
     * pemisah yang berbeda.
     */
    public static function rupiah($nominal): string
    {
        return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
    }

    /* =================================================================
     | Lima jenis email
     ================================================================= */

    /**
     * Email 1 — dikirim begitu pendaftaran tersimpan.
     *
     * Memuat nomor registrasi dan nominal yang harus dibayar sampai digit
     * terakhir, karena inilah satu-satunya tempat pendaftar melihat angkanya
     * sebelum membuka halaman pembayaran.
     */
    public function pendaftaranBaru(Pld2026Pendaftaran $p, ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahanPendaftaran($p), $ke);
    }

    private function bahanPendaftaran(Pld2026Pendaftaran $p): array
    {
        $p->loadMissing('peserta');

        return [
            'view' => self::VIEW_PENDAFTARAN,
            'data' => [
                'pendaftaran' => $p,
                'sapaan' => $this->sapaan($p),
                'ringkasPeserta' => $this->ringkasPeserta($p),
                'tautanBayar' => $this->tautanBayar($p),
            ],
            'subjek' => 'Pendaftaran ' . self::ACARA . ' — ' . $p->id_pendaftaran,
            'ke' => $p->email,
        ];
    }

    /**
     * Email 2 — pendaftar lupa nomor pendaftarannya.
     *
     * Satu email memuat SEMUA pendaftaran milik satu alamat email, bukan
     * hanya yang sedang dicari: orang yang mendaftar dua kali tetap terjangkau
     * tanpa harus menebak mana yang dimaksud.
     */
    public function tautanAkses(string $email, string $token, $baris = [], ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahanAkses($email, $token, $baris), $ke);
    }

    private function bahanAkses(string $email, string $token, $baris = []): array
    {
        return [
            'view' => self::VIEW_AKSES,
            'data' => [
                'email' => $email,
                'tautan' => route('pld2026.akses', $token),
                'berlakuHari' => (int) Pld2026Pengaturan::ambil('akses_expired_days', 30),
                'daftarId' => $this->susunDaftar($email, $baris),
            ],
            'subjek' => 'Nomor & Tautan Pendaftaran ' . self::ACARA,
            'ke' => $email,
        ];
    }

    /**
     * Susun daftar pendaftaran milik satu email, lengkap dengan tautan
     * masing-masing.
     *
     * Tautannya menunjuk langsung ke /pendaftaran/{nomor}/{email}, bukan ke
     * halaman akses berbasis token. Pendaftar jadi bisa membuka satu
     * pendaftaran tertentu tanpa lewat token yang berlaku 30 hari — dan
     * tautan itu tetap berlaku selama emailnya masih diingat.
     *
     * Menerima kumpulan baris Pld2026Pendaftaran; hanya kolom
     * id_pendaftaran yang dibaca, jadi pemanggil boleh mengambil seadanya.
     *
     * @param  \Illuminate\Support\Collection|array  $baris
     */
    private function susunDaftar(string $email, $baris): array
    {
        return collect($baris)
            ->map(function ($row) use ($email) {
                $id = is_array($row) ? ($row['id_pendaftaran'] ?? '') : $row->id_pendaftaran;

                return [
                    'id' => $id,
                    'tautan' => route('pld2026.pendaftaran.pembayaran', [
                        'idPendaftaran' => $id,
                        'email' => $email,
                    ]),
                ];
            })
            ->filter(fn ($item) => $item['id'] !== '' && $item['id'] !== null)
            ->values()
            ->all();
    }

    /**
     * Email 3 — pengingat bagi yang belum membayar.
     *
     * Belum ada pemicunya: panitia akan memanggilnya dari API/cron yang
     * dibuat menyusul. Untuk memilih penerimanya, pakai
     * Pld2026Pendaftaran::belumBayarSejak(3).
     */
    public function pengingatBayar(Pld2026Pendaftaran $p, ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahanPengingat($p), $ke);
    }

    private function bahanPengingat(Pld2026Pendaftaran $p): array
    {
        $p->loadMissing('peserta');

        return [
            'view' => self::VIEW_PENGINGAT,
            'data' => [
                'pendaftaran' => $p,
                'sapaan' => $this->sapaan($p),
                'ringkasPeserta' => $this->ringkasPeserta($p),
                'tautanBayar' => $this->tautanBayar($p),
                'batasPendaftaran' => $this->batasPendaftaran(),
            ],
            'subjek' => 'Pengingat: pendaftaran ' . $p->id_pendaftaran . ' belum dibayar',
            'ke' => $p->email,
        ];
    }

    /**
     * Email 4 — pembayaran sudah diverifikasi panitia.
     *
     * Yang membedakannya dari email lain: gambar tiket kehadiran ikut
     * disisipkan ke badan email. Gambarnya diambil dari berkas yang sama
     * dengan yang disajikan halaman pembayaran (Pld2026QrCode), jadi tidak
     * ada dua versi tiket yang bisa berbeda.
     *
     * Belum ada pemicunya — verifikasi panitia dilakukan manual di database.
     */
    public function terverifikasi(Pld2026Pendaftaran $p, ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahanTerverifikasi($p), $ke);
    }

    private function bahanTerverifikasi(Pld2026Pendaftaran $p): array
    {
        $p->loadMissing('peserta');

        return [
            'view' => self::VIEW_TERVERIFIKASI,
            'data' => [
                'pendaftaran' => $p,
                'sapaan' => $this->sapaan($p),
                'ringkasPeserta' => $this->ringkasPeserta($p),
                'tautanBayar' => $this->tautanBayar($p),
                // Bytes PNG, atau null bila GD tidak ada di server. View
                // memeriksa ini dan beralih ke tautan unduh — emailnya tetap
                // terkirim.
                'tiketPng' => $this->tiketPng($p),
                'tautanUnduhTiket' => $this->tautanTiket($p),
            ],
            'subjek' => '✅ Pembayaran Terverifikasi — ' . $p->id_pendaftaran,
            'ke' => $p->email,
        ];
    }

    /**
     * Email 6 — pendaftaran on-the-spot, dibayar dan diverifikasi di meja.
     *
     * ---------------------------------------------------------------------
     * MENGAPA PESANNYA BERBEDA, BUKAN SEKADAR SALINAN EMAIL 4
     * ---------------------------------------------------------------------
     * Pendaftar OTS menyelesaikan pembayaran di depan panitia, di lokasi, dan
     * saat itu juga. Kalimat "pembayaran Anda sedang kami verifikasi" atau
     * tautan "bayar sekarang" akan membingungkan: uangnya sudah diterima, dan
     * tautan itu memang tidak berlaku — halaman pembayaran memakai email
     * sebagai segmen URL, sedangkan pendaftar OTS boleh tidak punya email.
     *
     * Karena itu bahanTerverifikasiOts() TIDAK mengirimkan `tautanBayar`.
     * Yang dikirim: nominal yang benar-benar diterima di meja (nominal_dibayar,
     * yang boleh berbeda dari total_pembayaran) beserta catatan panitia bila
     * ada selisih, dan tetap tiketnya.
     *
     * Dipanggil Pld2026OtsController::selesai() HANYA kalau email terisi.
     */
    public function terverifikasiOts(Pld2026Pendaftaran $p, ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahanTerverifikasiOts($p), $ke);
    }

    private function bahanTerverifikasiOts(Pld2026Pendaftaran $p): array
    {
        $p->loadMissing('peserta');

        return [
            'view' => self::VIEW_TERVERIFIKASI_OTS,
            'data' => [
                'pendaftaran' => $p,
                'sapaan' => $this->sapaan($p),
                'ringkasPeserta' => $this->ringkasPeserta($p),
                // Sengaja TIDAK ada 'tautanBayar' — lihat catatan di atas.
                'tiketPng' => $this->tiketPng($p),
                'tautanUnduhTiket' => $this->tautanTiket($p),
            ],
            'subjek' => '✅ Terima kasih, pendaftaran Anda tercatat — ' . $p->id_pendaftaran,
            'ke' => $p->email,
        ];
    }

    /**
     * Email 5 — sehari sebelum acara.
     *
     * Isinya bergantung pada `hari_h` yang diisi panitia lewat database.
     * Kalau belum diisi, blok acaranya tidak ditampilkan sama sekali —
     * bukan menampilkan baris tanggal yang menggantung kosong.
     *
     * Belum ada pemicunya: dijalankan lewat cron yang dibuat menyusul.
     */
    public function pengingatHariH(Pld2026Pendaftaran $p, ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahanHariH($p), $ke);
    }

    private function bahanHariH(Pld2026Pendaftaran $p): array
    {
        $p->loadMissing('peserta');

        return [
            'view' => self::VIEW_HARI_H,
            'data' => [
                'pendaftaran' => $p,
                'sapaan' => $this->sapaan($p),
                'ringkasPeserta' => $this->ringkasPeserta($p),
                'tautanBayar' => $this->tautanBayar($p),
                'tautanUnduhTiket' => $this->tautanTiket($p),
            ],
            'subjek' => 'Besok! Persiapan Macrame Bernuansa Palestina — ' . self::ACARA,
            'ke' => $p->email,
        ];
    }

    /* =================================================================
     | Pendaftaran kolektif
     ================================================================= */

    /**
     * Email batch kolektif — satu email untuk SELURUH peserta satu unit.
     *
     * Dikirim sekali saja per batch, bukan sekali per peserta: email dan nomor
     * HP semua baris dalam file kolektif memang sama, jadi mengirim per baris
     * berarti puluhan surat identik ke satu kotak masuk.
     *
     * DUA DAFTAR, DAN ITU DISENGAJA:
     *   $peserta     — daftar LENGKAP, dipakai lampiran PDF.
     *   $untukEmail  — hanya sebagian, dipakai badan email.
     *
     * Gmail memotong email di ~102 KB. Dengan 600 peserta, badan email
     * mencapai 244 KB dan petunjuk bayar serta QRIS di bawah daftar tidak
     * akan pernah terbaca. Badan email karena itu hanya memuat beberapa baris
     * pertama; sisanya diarahkan ke lampiran PDF.
     *
     * @param array      $ringkas     kode_bayar, unit, kota, jumlah, total, email
     * @param array      $peserta     daftar LENGKAP ['nama','id_pendaftaran','tautan_tiket']
     * @param string|null $ke
     * @param array|null $untukEmail  sebagian baris untuk badan email (null = pakai $peserta)
     */
    public function kolektifBaru(array $ringkas, array $peserta, ?string $ke = null, ?array $untukEmail = null): bool
    {
        $pdf = Pld2026KolektifPdf::daftar($ringkas, $peserta);

        return $this->kirimBahan([
            'view' => self::VIEW_KOLEKTIF_DAFTAR,
            'data' => [
                'ringkas' => $ringkas,
                'peserta' => $untukEmail ?? $peserta,
                'jumlahTotal' => count($peserta),
                'tautanTiket' => $this->tautanKolektif(),
                // Bytes QRIS untuk disisipkan sebagai lampiran gambar.
                // URL biasa akan diblokir Gmail dan tampil sebagai kotak kosong.
                'qris' => Pld2026KolektifPdf::gambarQris(),
            ],
            'subjek' => 'Pendaftaran Kolektif ' . self::ACARA
                . ' — ' . ($ringkas['unit'] ?? '') . ' (' . ($ringkas['kode_bayar'] ?? '') . ')',
            'ke' => $ke ?? ($ringkas['email'] ?? ''),
            'lampiran' => $pdf !== null
                ? [[
                    'nama' => 'daftar-pendaftar-' . ($ringkas['kode_bayar'] ?? '') . '.pdf',
                    'isi'  => $pdf,
                    'mime' => 'application/pdf',
                ]]
                : [],
        ]);
    }

    /**
     * Email setelah pembayaran kolektif diverifikasi.
     *
     * Isinya daftar tiket: nomor pendaftaran + nama, supaya unit bisa
     * mencocokkan siapa saja yang sudah berhak hadir. Tautan halaman tiket
     * disebut lagi karena di sanalah gambar tiketnya diunduh.
     *
     * Pembagian $peserta / $untukEmail sama dengan kolektifBaru() — lihat
     * catatan di sana.
     */
    public function kolektifTerverifikasi(array $ringkas, array $peserta, ?string $ke = null, ?array $untukEmail = null): bool
    {
        $pdf = Pld2026KolektifPdf::tiket($ringkas, $peserta);

        return $this->kirimBahan([
            'view' => self::VIEW_KOLEKTIF_VERIFIKASI,
            'data' => [
                'ringkas' => $ringkas,
                'peserta' => $untukEmail ?? $peserta,
                'jumlahTotal' => count($peserta),
                'tautanTiket' => $this->tautanKolektif(),
            ],
            'subjek' => 'Pembayaran Terverifikasi — Tiket Kolektif ' . ($ringkas['unit'] ?? '')
                . ' (' . ($ringkas['kode_bayar'] ?? '') . ')',
            'ke' => $ke ?? ($ringkas['email'] ?? ''),
            'lampiran' => $pdf !== null
                ? [[
                    'nama' => 'daftar-tiket-' . ($ringkas['kode_bayar'] ?? '') . '.pdf',
                    'isi'  => $pdf,
                    'mime' => 'application/pdf',
                ]]
                : [],
        ]);
    }

    /**
     * Email berisi kode OTP halaman tiket kolektif.
     *
     * Tidak ada lampiran dan tidak ada tautan panjang: satu kode, satu
     * kalimat. Email seperti ini dibaca di ponsel sambil mengetik, jadi yang
     * paling penting adalah kodenya mudah ditemukan.
     */
    public function kolektifOtp(string $email, string $kode, int $berlakuMenit, ?string $ke = null): bool
    {
        return $this->kirimBahan([
            'view' => self::VIEW_KOLEKTIF_OTP,
            'data' => [
                'email' => $email,
                'kode' => $kode,
                'berlakuMenit' => $berlakuMenit,
                'tautanTiket' => $this->tautanKolektif(),
            ],
            'subjek' => 'Kode Akses Tiket ' . self::ACARA . ' — ' . $kode,
            'ke' => $ke ?? $email,
        ]);
    }

    /** Alamat halaman tiket kolektif. */
    private function tautanKolektif(): string
    {
        return route('pld2026.kolektif.index');
    }

    /* =================================================================
     | Penyiapan tanpa pengiriman — dipakai panel uji
     ================================================================= */

    /**
     * Bahan satu email menurut jenisnya, TANPA mengirimkannya.
     *
     * Yang dikembalikan adalah hal yang sama persis dengan yang dipakai jalur
     * kirim sungguhan — method ini hanya menyusun ulang hasil bahanX(), tidak
     * menyusun isinya sendiri. Itu disengaja: kalau panel uji merakit datanya
     * sendiri, yang diuji berhenti menjadi email yang benar-benar dikirim.
     *
     * @param  array  $arg  'p' untuk jenis ber-id, atau 'email'/'token'/'baris'
     *                      untuk jenis `akses`.
     * @return array{view:string, data:array, subjek:string, ke:string}
     */
    public function bahan(string $jenis, array $arg): array
    {
        switch ($jenis) {
            case 'pendaftaran':
                return $this->bahanPendaftaran($arg['p']);

            case 'akses':
                return $this->bahanAkses($arg['email'], $arg['token'], $arg['baris'] ?? []);

            case 'pengingat-bayar':
                return $this->bahanPengingat($arg['p']);

            case 'terverifikasi':
                return $this->bahanTerverifikasi($arg['p']);

            case 'pengingat-hari-h':
                return $this->bahanHariH($arg['p']);

            case 'terverifikasi-ots':
                return $this->bahanTerverifikasiOts($arg['p']);
        }

        throw new \InvalidArgumentException('Jenis email tidak dikenal: ' . $jenis);
    }

    /**
     * Kirim satu email menurut jenisnya.
     *
     * Dipakai panel uji supaya controller tidak perlu tahu nama method
     * pengirim mana yang sepadan dengan jenis yang diminta.
     */
    public function kirimJenis(string $jenis, array $arg, ?string $ke = null): bool
    {
        return $this->kirimBahan($this->bahan($jenis, $arg), $ke);
    }

    /**
     * Render satu email menjadi HTML, tanpa mengirimkannya.
     *
     * Perakitan datanya sengaja memakai dataLengkap() yang sama dengan
     * kirim() — kalau tidak, yang dilihat di panel uji bisa berbeda dari yang
     * benar-benar diterima pendaftar, dan panelnya jadi tidak berguna.
     *
     * $message diisi objek tiruan oleh pemanggil supaya view email
     * terverifikasi bisa menampilkan gambarnya. Di email sungguhan variabel
     * itu diisi SwiftMailer; di sini yang dibutuhkan hanya `embedData()`
     * mengembalikan sesuatu yang bisa dipakai tag <img>.
     */
    public function render(string $jenis, array $arg, $message = null): string
    {
        $bahan = $this->bahan($jenis, $arg);
        $data = $this->dataLengkap($bahan['data']);

        if ($message !== null) {
            $data['message'] = $message;
        }

        return view($bahan['view'], $data)->render();
    }

    /**
     * Kirim dari bahan yang sudah disusun.
     *
     * $ke menimpa alamat tujuan, dan dipakai HANYA oleh panel uji supaya email
     * percobaan tidak pernah mendarat di kotak masuk pendaftar sungguhan.
     * Sengaja diletakkan di sini, bukan di tiap method pengirim: cuma ada satu
     * tempat yang boleh memutuskan alamat tujuan.
     */
    private function kirimBahan(array $bahan, ?string $ke = null): bool
    {
        return $this->kirim(
            $bahan['view'],
            $bahan['data'],
            ($ke !== null && trim($ke) !== '') ? $ke : $bahan['ke'],
            $bahan['subjek'],
            $bahan['lampiran'] ?? []
        );
    }

    /* =================================================================
     | Jalur kirim
     ================================================================= */

    /**
     * Satu-satunya tempat email benar-benar dikirim.
     *
     * `->send($view, ...)` dipilih, bukan `->html(...)`, karena hanya jalur
     * ini yang menyuntikkan `$message` ke dalam view (Mailer.php:266) —
     * syarat untuk menyisipkan gambar tiket lewat embedData().
     */
    private function kirim(string $view, array $data, string $email, string $subjek, array $lampiran = []): bool
    {
        // Dibersihkan lebih dulu supaya galatTerakhir() selalu bercerita
        // tentang percobaan INI, bukan percobaan sebelumnya pada objek yang
        // sama. Pemanggil yang mengirim dua email berurutan tidak boleh
        // membaca galat lama sebagai galat yang baru.
        $this->galatTerakhir = null;

        // Dulu di sini ada penjaga yang menahan SEMUA email saat mode pratinjau
        // (/pld2026/baru), supaya pengujian desain tidak mengirim surat
        // sungguhan ke pendaftar asli. Penjaga itu dibuang atas permintaan
        // pemilik proyek: mode /baru harus diperlakukan sama persis seperti
        // mode biasa, termasuk mengirim email. Yang berbeda antara kedua mode
        // hanyalah berkas tampilannya, bukan perlakuannya.
        //
        // Konsekuensinya memang disengaja: mengirim formulir dari
        // /pld2026/baru kini benar-benar mengirim surat, ke pendaftar
        // sungguhan, memakai kuota Gmail panitia, dengan tautan /pld2026/baru/…
        // di dalamnya (route() mengikuti prefix yang aktif saat request).
        //
        // Jangan dikembalikan tanpa bertanya: pesan "email sengaja ditahan" di
        // layar pernah terbaca sebagai kegagalan pengiriman dan menghabiskan
        // waktu untuk memeriksa SMTP, kredensial, dan kuota Gmail.

        $email = trim((string) $email);

        if ($email === '') {
            $this->galatTerakhir = 'Alamat email tujuannya kosong.';

            Log::warning('PLD2026: email tidak dikirim karena alamatnya kosong', [
                'view' => $view,
                'subjek' => $subjek,
            ]);

            return false;
        }

        try {
            Mail::mailer(config('pld2026.mail.mailer'))
                ->send($view, $this->dataLengkap($data), function ($message) use ($email, $subjek, $lampiran) {
                    $message->to($email)
                        ->subject($subjek)
                        ->from(
                            config('pld2026.mail.from_address'),
                            config('pld2026.mail.from_name')
                        );

                    // Lampiran berbentuk ['nama' => ..., 'isi' => bytes, 'mime' => ...].
                    // Dikirim sebagai data, bukan path: berkasnya dibuat di
                    // memori tepat sebelum kirim, jadi tidak ada berkas
                    // sementara yang perlu dibersihkan.
                    foreach ($lampiran as $lampir) {
                        if (empty($lampir['isi']) || empty($lampir['nama'])) {
                            continue;
                        }

                        $message->attachData(
                            $lampir['isi'],
                            $lampir['nama'],
                            ['mime' => $lampir['mime'] ?? 'application/octet-stream']
                        );
                    }
                });

            return true;
        } catch (\Throwable $e) {
            // Sengaja tidak dilempar ulang: pemanggilnya berjalan setelah data
            // tersimpan, dan kegagalan email tidak boleh membatalkannya.
            $this->galatTerakhir = $e->getMessage();

            Log::error('PLD2026: gagal mengirim email', [
                'view' => $view,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Kirim satu email percobaan ke alamat tertentu.
     *
     * Dipakai panel admin untuk menjawab "emailnya sudah bisa jalan lagi
     * belum?" tanpa harus menebak dan tanpa mengirim surat sungguhan ke
     * pendaftar. Isinya sengaja bukan salah satu template: yang diuji di sini
     * hanya jalur kirimnya — koneksi, kredensial, alamat pengirim, dan KUOTA
     * harian.
     *
     * Kuota TIDAK bisa diperiksa tanpa benar-benar mengirim: Gmail menerima
     * LOGIN dan MAIL FROM dengan normal walaupun batas hariannya sudah habis,
     * dan baru menolak di tahap DATA. Karena itu fungsi ini mengirim sungguhan
     * — satu penerima, sekali klik — bukan sekadar menyambung ke SMTP.
     *
     * Mengembalikan false dengan galatTerakhir() terisi, sama seperti kirim().
     */
    public function ujiKirim(string $ke): bool
    {
        $this->galatTerakhir = null;
        $ke = trim($ke);

        if ($ke === '' || filter_var($ke, FILTER_VALIDATE_EMAIL) === false) {
            $this->galatTerakhir = 'Alamat email tujuan uji tidak sah.';

            return false;
        }

        try {
            Mail::mailer(config('pld2026.mail.mailer'))
                ->raw(
                    "Ini email percobaan dari panel Palestine Day 2026.\n\n"
                    . "Bila Anda menerimanya, jalur pengiriman email sedang berjalan normal "
                    . "dan kirim ulang email pendaftaran sudah bisa dilakukan.\n\n"
                    . 'Dikirim: ' . now()->toDateTimeString(),
                    function ($message) use ($ke) {
                        $message->to($ke)
                            ->subject('Uji pengiriman email — Palestine Day 2026')
                            ->from(
                                config('pld2026.mail.from_address'),
                                config('pld2026.mail.from_name')
                            );
                    }
                );

            return true;
        } catch (\Throwable $e) {
            $this->galatTerakhir = $e->getMessage();

            Log::warning('PLD2026: email percobaan gagal dikirim', [
                'ke' => $ke,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Pesan galat mentah dari percobaan kirim terakhir, atau null.
     *
     * Untuk layar panitia pakai ringkasGalat(); yang ini untuk log dan untuk
     * siapa pun yang butuh kalimat aslinya.
     */
    public function galatTerakhir(): ?string
    {
        return $this->galatTerakhir;
    }

    /**
     * Terjemahkan pesan galat SwiftMailer menjadi satu kalimat untuk panitia.
     *
     * TIGA SEBAB YANG SERING TERTUKAR, dan masing-masing menuntut tindakan
     * yang sama sekali berbeda:
     *
     *   * Jaringan memblokir port SMTP — yang salah bukan aplikasinya dan
     *     bukan kata sandinya. Tidak ada yang bisa dikerjakan panitia di meja
     *     selain mencatat nomor WhatsApp pendaftar. Menyetel
     *     PLD2026_MAIL_TRANSPORT=log TIDAK memperbaiki ini; ia hanya
     *     menahan emailnya.
     *   * Kredensial ditolak — password aplikasi Gmail dicabut atau diganti.
     *     Satu perbaikan di .env, dan seluruh email kembali jalan.
     *   * Alamat pengirim ditolak Gmail — from_address bukan alias terdaftar.
     *   * Kuota pengiriman harian habis. Ini yang paling mudah tertukar
     *     dengan dua sebab di atas, dan yang paling mungkin muncul di meja
     *     on-the-spot: Gmail membatasi sekitar 500 penerima per hari, dan
     *     meja pendaftaran mengirim beruntun sementara jalur online hanya
     *     sesekali. Gejalanya khas — surat pagi ini lancar, sore ini
     *     semuanya gagal tanpa satu pun kredensial diubah.
     *
     * Pengenalan dilakukan dengan mencocokkan potongan teks pesan, bukan kode
     * galatnya: SwiftMailer membungkus galat transport sebagai string bebas,
     * dan tidak ada satu pun kode yang bisa diandalkan lintas versi. Kalau
     * tidak ada pola yang cocok, kalimat pertama pesan aslinya yang
     * ditampilkan — lebih baik memperlihatkan yang mentah daripada menebak
     * sebab yang salah.
     */
    public static function ringkasGalat(?string $galat): ?string
    {
        $galat = trim((string) $galat);

        if ($galat === '') {
            return null;
        }

        switch (self::golonganGalat($galat)) {
            case 'jaringan':
                return 'Server ini tidak bisa menyambung ke SMTP. Jaringan di sini '
                    . 'kemungkinan menutup port email (25/465/587) — bukan kesalahan '
                    . 'kata sandi. Catat nomor WhatsApp pendaftar dan kirim tiketnya '
                    . 'setelah jaringan diperbaiki.';

            case 'kuota':
                return 'Kuota pengiriman email hari ini habis. Gmail membatasi '
                    . 'sekitar 500 penerima per hari untuk akun biasa, dan meja '
                    . 'pendaftaran mengirim jauh lebih banyak daripada jalur '
                    . 'online. Tidak ada yang perlu diubah di .env — serahkan '
                    . 'tiketnya langsung hari ini, dan kurangi jumlah penerima '
                    . 'dengan menggabungkan satu email untuk satu pendaftaran.';

            case 'kredensial':
                return 'Kredensial SMTP ditolak. Periksa PLD2026_MAIL_USERNAME dan '
                    . 'PLD2026_MAIL_PASSWORD di .env — Gmail menuntut kata sandi '
                    . 'aplikasi, bukan kata sandi akun.';

            case 'alamat':
                return 'Alamat email tujuan ditolak server: alamatnya tidak '
                    . 'ditemukan. Periksa ejaannya bersama pendaftar, lalu '
                    . 'kirim ulang ke alamat yang benar.';

            case 'pengirim':
                return 'Alamat pengirim ditolak server email. Daftarkan '
                    . 'PLD2026_MAIL_FROM_ADDRESS sebagai alias "Send mail as" di '
                    . 'akun Gmail-nya, atau ubah ke alamat Gmail itu sendiri.';
        }

        return 'Penyebabnya: ' . strtok($galat, "\n");
    }

    /**
     * Golongan sebab kegagalan, dipakai ringkasGalat().
     *
     * @return string jaringan|kuota|kredensial|alamat|pengirim|lain
     */
    private static function golonganGalat(string $galat): string
    {
        $hurufKecil = strtolower($galat);

        // Port yang tidak bisa dihubungi. `stream_socket_client` adalah yang
        // muncul saat sambungannya ditolak atau habis waktunya; `timed out`
        // menangkap bentuk pesan yang lebih pendek dari sebagian driver.
        if (strpos($hurufKecil, 'stream_socket_client') !== false
            || strpos($hurufKecil, 'connection could not be established') !== false
            || strpos($hurufKecil, 'failed to connect') !== false
            || strpos($hurufKecil, 'timed out') !== false) {

            return 'jaringan';
        }

        // Kuota harian diperiksa SEBELUM kredensial: pesan kuota Gmail juga
        // memuat kode 5xx dan kadang kata "authenticate" di bagian perintah
        // yang gagal, jadi urutan yang terbalik akan melaporkannya sebagai
        // kesalahan kata sandi — dan panitia akan mengganti .env yang tidak
        // pernah salah.
        if (strpos($hurufKecil, 'sending limit') !== false
            || strpos($hurufKecil, 'daily user sending') !== false
            || strpos($hurufKecil, 'rate limit') !== false
            || strpos($hurufKecil, 'too many messages') !== false
            || strpos($hurufKecil, 'temporarily blocked') !== false
            || strpos($hurufKecil, 'quota exceeded') !== false) {

            return 'kuota';
        }

        if (strpos($hurufKecil, 'authenticate') !== false
            || strpos($hurufKecil, 'username and password not accepted') !== false
            || strpos($hurufKecil, '535') !== false
            || strpos($hurufKecil, 'invalid credentials') !== false) {

            return 'kredensial';
        }

        // Alamat TUJUAN yang ditolak server. Diperiksa sebelum alamat
        // pengirim: balasan untuk penerima yang tidak ada juga memuat kata
        // "address rejected", dan pendaftar berhak tahu bahwa yang salah
        // adalah alamat yang ia ketik — bukan alias pengirim panitia.
        if (strpos($hurufKecil, 'recipient address rejected') !== false
            || strpos($hurufKecil, 'user unknown') !== false
            || strpos($hurufKecil, 'no such user') !== false
            || strpos($hurufKecil, 'does not exist') !== false
            || strpos($hurufKecil, 'mailbox unavailable') !== false
            || strpos($hurufKecil, 'address not found') !== false
            || strpos($hurufKecil, 'invalid recipient') !== false
            || strpos($hurufKecil, '5.1.1') !== false) {

            return 'alamat';
        }

        // Sengaja TIDAK mencocokkan kode "550" begitu saja: kode itu dipakai
        // server untuk banyak hal (kotak tujuan penuh, pesan ditolak sebagai
        // spam) sehingga menangkapnya di sini akan melaporkan sebab yang
        // salah dengan yakin. Yang dicocokkan hanya kalimat yang benar-benar
        // menyebut alamat pengirim.
        if (strpos($hurufKecil, 'from address') !== false
            || strpos($hurufKecil, 'sender address rejected') !== false
            || strpos($hurufKecil, 'not allowed to send') !== false) {

            return 'pengirim';
        }

        return 'lain';
    }

    /**
     * Gabungkan data khas satu email dengan data yang selalu ada.
     *
     * Dipisahkan supaya jalur kirim dan jalur render tidak merakitnya
     * sendiri-sendiri — satu-satunya cara memastikan keduanya menghasilkan
     * email yang sama.
     */
    private function dataLengkap(array $data): array
    {
        return array_merge($this->dataBersama(), $data);
    }

    /**
     * Data yang selalu tersedia di setiap email.
     *
     * Dibaca sekali per kirim, bukan per view, supaya satu email tidak
     * memicu beberapa query pengaturan yang sama.
     */
    private function dataBersama(): array
    {
        $wa = preg_replace('/[^0-9]/', '', (string) Pld2026Pengaturan::ambil('wa_panitia', ''));

        return [
            'waPanitia' => $wa,
            'nomorPanitia' => $this->nomorTampil($wa),
            'alamatSekretariat' => (string) Pld2026Pengaturan::ambil('alamat_sekretariat', ''),
            'hariH' => (array) Pld2026Pengaturan::ambil('hari_h', []),
        ];
    }

    /* =================================================================
     | Penyusun data
     ================================================================= */

    /**
     * Nama yang disapa di pembuka email.
     *
     * Peserta pertama — dialah yang mengisi formulir. Bila karena satu dan
     * lain hal namanya kosong, dipakai bagian depan alamat email; menyapa
     * dengan "Terima kasih  telah mendaftar" jelas lebih buruk.
     */
    private function sapaan(Pld2026Pendaftaran $p): string
    {
        $nama = trim((string) optional($p->peserta->first())->nama_lengkap);

        if ($nama !== '') {
            return $nama;
        }

        $email = trim((string) $p->email);

        if ($email !== '' && strpos($email, '@') !== false) {
            $depan = trim(explode('@', $email)[0]);

            if ($depan !== '') {
                return $depan;
            }
        }

        return 'Bapak/Ibu';
    }

    /**
     * "Ahmad" atau "Ahmad + 2 lainnya".
     *
     * Peserta pertama disebut namanya, sisanya diringkas jadi angka — pola
     * yang sama dipakai kartu pendaftaran di halaman web.
     */
    private function ringkasPeserta(Pld2026Pendaftaran $p): string
    {
        $sisa = max(0, (int) $p->jumlah_peserta - 1);
        $nama = $this->sapaan($p);

        return $sisa > 0 ? $nama . ' + ' . $sisa . ' lainnya' : $nama;
    }

    /**
     * Batas pendaftaran, sudah dalam bentuk yang enak dibaca — atau null.
     *
     * Pemformatan dilakukan di sini, bukan di view, karena butuh nama bulan
     * berbahasa Indonesia: `locale` aplikasi ini 'en', jadi view akan menulis
     * "4 November 2026" sebagai "November 4, 2026" kalau dibiarkan memformat
     * sendiri. Locale diubah pada objeknya saja (`->locale()`), bukan lewat
     * Carbon::setLocale(), supaya tidak diam-diam mengubah locale seluruh
     * permintaan hanya karena satu email dikirim.
     *
     * Mengembalikan null bila pengaturan dikosongkan — dalam modul ini itu
     * berarti pendaftaran memang dibuka tanpa tenggat.
     */
    private function batasPendaftaran(): ?string
    {
        $nilai = Pld2026Pengaturan::ambil('batas_pendaftaran');

        if ($nilai === null || $nilai === '') {
            return null;
        }

        try {
            $kapan = Carbon::parse($nilai);
        } catch (\Throwable $e) {
            // Nilai yang tidak bisa dibaca tanggalnya jangan ditampilkan apa
            // adanya ke pendaftar — lebih baik barisnya hilang.
            Log::warning('PLD2026: batas_pendaftaran tidak bisa dibaca sebagai tanggal', [
                'nilai' => $nilai,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return $kapan->locale('id')->translatedFormat('j F Y')
            . ' pukul ' . $kapan->format('H.i') . ' WIB';
    }

    private function tautanBayar(Pld2026Pendaftaran $p): string
    {
        return route('pld2026.pendaftaran.pembayaran', [
            'idPendaftaran' => $p->id_pendaftaran,
            'email' => $p->email,
        ]);
    }

    private function tautanTiket(Pld2026Pendaftaran $p): string
    {
        return route('pld2026.tiket.unduh', [
            'idPendaftaran' => $p->id_pendaftaran,
            'email' => $p->email,
        ]);
    }

    /**
     * Nomor panitia dalam bentuk yang enak dibaca: 62851… -> 0851…
     *
     * Yang tersimpan di pengaturan selalu 62… karena itu yang dibutuhkan
     * tautan wa.me; yang dibaca manusia di badan email sebaiknya 08….
     */
    private function nomorTampil(string $angka): string
    {
        if ($angka === '') {
            return '';
        }

        if (strpos($angka, '62') === 0) {
            return '0' . substr($angka, 2);
        }

        return $angka;
    }

    /**
     * Bytes PNG tiket, atau null bila tidak bisa disiapkan.
     *
     * Mengikuti alur yang sama dengan halaman pembayaran: pakai berkas yang
     * sudah ada, dan baru digambar kalau belum ada. Dengan begitu email dan
     * halaman menampilkan gambar yang persis sama.
     */
    private function tiketPng(Pld2026Pendaftaran $p): ?string
    {
        try {
            $qr = app(Pld2026QrCode::class);
            $qr->pastikanAda($p);

            $path = $p->qrcode_path;

            if ($path && Storage::disk('public')->exists($path)) {
                $bytes = Storage::disk('public')->get($path);

                if (is_string($bytes) && $bytes !== '') {
                    return $bytes;
                }
            }

            // Berkasnya hilang padahal barisnya bilang ada — digambar ulang
            // langsung ke memori, tanpa menyentuh disk.
            return $qr->png($p);
        } catch (\Throwable $e) {
            Log::error('PLD2026: gagal menyiapkan gambar tiket untuk email', [
                'id_pendaftaran' => $p->id_pendaftaran,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
