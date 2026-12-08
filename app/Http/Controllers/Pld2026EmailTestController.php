<?php

namespace App\Http\Controllers;

use App\Models\Pld2026Akses;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use Illuminate\Http\Request;

/**
 * Panel uji lima email Palestine Day 2026.
 *
 *     GET /api/pld2026/email/jenis
 *     GET /api/pld2026/email/{jenis}?token=…&id=…&kirim=1&ke=saya@gmail.com
 *
 * DUA HAL YANG MENENTUKAN BENTUK KELAS INI:
 *
 * 1. TANPA `kirim=1`, TIDAK ADA EMAIL YANG KELUAR. Yang dikembalikan hanya
 *    HTML hasil render (pakai `format=html` untuk membukanya di peramban).
 *    Ini yang membuat panelnya aman dipakai berulang kali sambil merapikan
 *    redaksi.
 *
 * 2. ALAMAT TUJUAN SELALU DIAMBIL DARI `ke`, TIDAK PERNAH dari data
 *    pendaftar. Email percobaan yang mendarat di kotak masuk pendaftar asli
 *    adalah kesalahan yang tidak bisa ditarik kembali, dan `id` di sini
 *    biasanya justru baris pendaftar sungguhan. Karena itu `ke` WAJIB ada
 *    begitu `kirim=1` — tidak ada nilai bawaan yang "mengira-ngira".
 *
 * Isinya sendiri tidak dirakit di sini: penyusunannya diserahkan ke
 * App\Services\Pld2026Email supaya yang diuji adalah email yang benar-benar
 * dikirim, bukan salinannya.
 */
class Pld2026EmailTestController extends Controller
{
    /** @var Pld2026Email */
    private $email;

    public function __construct(Pld2026Email $email)
    {
        $this->email = $email;
    }

    /**
     * Daftar jenis email yang bisa diuji.
     */
    public function jenis()
    {
        // Token SUNGGUHAN, bukan kata harfiah "TOKEN" seperti sebelumnya.
        //
        // Placeholder itu terlihat aman, tapi akibatnya setiap tautan di bawah
        // ini ditolak 403 — dan itu terbaca persis seperti pengamannya rusak.
        // Pemanggil endpoint ini sudah membuktikan dirinya memegang token itu
        // (middleware memeriksanya sebelum sampai ke sini), jadi mengulanginya
        // di badan jawaban tidak membocorkan apa pun kepada siapa pun yang
        // belum punya.
        $token = (string) config('pld2026.api.test.token');

        $jenis = [];

        foreach (Pld2026Email::jenis() as $nama => $meta) {
            $jenis[] = [
                'jenis' => $nama,
                'keterangan' => $meta['keterangan'],
                'butuh_id' => $meta['butuh_id'],
                // Siap ditempel ke peramban, supaya tidak perlu menyusun
                // sendiri nama parameter yang benar.
                'contoh' => url('/api/pld2026/email/' . $nama) . '?token=' . urlencode($token)
                    . ($meta['butuh_id'] ? '&id=NOMOR_PENDAFTARAN' : '&email=contoh@rabbani.sch.id')
                    . '&format=html',
            ];
        }

        return response()->json([
            'jenis' => $jenis,
            'catatan' => 'Tanpa kirim=1, tidak ada email yang keluar — hanya HTML-nya yang dikembalikan. '
                . 'Untuk mengirim sungguhan, tambahkan &kirim=1&ke=alamat@tujuan.com. '
                . 'Alamat pendaftar tidak pernah dipakai sebagai tujuan.',
        ]);
    }

    /**
     * Uji satu jenis email: render saja, atau kirim sungguhan.
     */
    public function coba(Request $request, string $jenis)
    {
        $daftar = Pld2026Email::jenis();

        if (!isset($daftar[$jenis])) {
            return response()->json([
                'message' => 'Jenis email tidak dikenal: ' . $jenis,
                'jenis_yang_ada' => array_keys($daftar),
            ], 404);
        }

        $kirim = $this->benar($request->query('kirim'));
        $ke = trim((string) $request->query('ke', ''));

        // Diperiksa SEBELUM apa pun dikerjakan: alamat tujuan yang kosong
        // berarti emailnya akan jatuh ke pendaftar asli, dan itu justru yang
        // tidak boleh terjadi.
        if ($kirim && !filter_var($ke, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'message' => 'Parameter ke wajib diisi alamat email yang sah bila kirim=1. '
                    . 'Alamat pendaftar sengaja tidak dipakai sebagai tujuan.',
            ], 422);
        }

        // --- Data yang dibutuhkan jenis ini ---------------------------
        if ($jenis === 'akses') {
            $arg = $this->argAkses($request, $ke);

            if (is_string($arg)) {
                return response()->json(['message' => $arg], 404);
            }
        } else {
            $pendaftaran = $this->cariPendaftaran($request->query('id'));

            if (!$pendaftaran) {
                return response()->json([
                    'message' => 'Pendaftaran tidak ditemukan. Isi ?id=NOMOR_PENDAFTARAN, '
                        . 'atau kosongkan untuk memakai pendaftaran terbaru.',
                    'id_diminta' => $request->query('id'),
                ], 404);
            }

            $arg = ['p' => $pendaftaran];
        }

        $bahan = $this->email->bahan($jenis, $arg);
        $idDipakai = isset($pendaftaran) ? $pendaftaran->id_pendaftaran : null;
        $emailData = isset($pendaftaran) ? $pendaftaran->email : ($arg['email'] ?? '');

        // --- Mode render: tidak ada email yang keluar ------------------
        if (!$kirim) {
            $html = $this->email->render($jenis, $arg, $this->messageTiruan($jenis, $arg));

            if ($request->query('format') === 'html') {
                return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
            }

            return response()->json([
                'jenis' => $jenis,
                'subjek' => $bahan['subjek'],
                'id_pendaftaran' => $idDipakai,
                'email_data' => $emailData,
                'terkirim' => null,
                'catatan' => 'Tidak ada email yang dikirim. Tambahkan &kirim=1&ke=alamat@tujuan.com '
                    . 'untuk mengirim sungguhan, atau &format=html untuk melihat tampilannya.',
            ]);
        }

        // --- Mode kirim ------------------------------------------------
        $terkirim = $this->email->kirimJenis($jenis, $arg, $ke);

        if (!$terkirim) {
            return response()->json([
                'jenis' => $jenis,
                'subjek' => $bahan['subjek'],
                'id_pendaftaran' => $idDipakai,
                'terkirim' => false,
                'message' => 'Pengiriman gagal. Penyebabnya ada di storage/logs/laravel.log '
                    . '(cari "PLD2026: gagal mengirim email").',
            ], 502);
        }

        return response()->json([
            'jenis' => $jenis,
            'subjek' => $bahan['subjek'],
            'id_pendaftaran' => $idDipakai,
            'email_data' => $emailData,
            'ke' => $ke,
            'terkirim' => true,
        ]);
    }

    /* =================================================================
     | Penyusun data
     ================================================================= */

    /**
     * Data untuk email "lupa nomor pendaftaran".
     *
     * Alamat yang dipakai sebagai ISI email dan alamat TUJUAN sengaja bisa
     * berbeda. Yang pertama harus milik pendaftar sungguhan supaya daftar
     * nomornya nyata; yang kedua milik penguji. Karena itu `?email=` ada:
     * tanpa itu, menguji email ini selalu berarti memakai alamat pendaftar
     * sebagai isi, yang memang tujuannya.
     *
     * @return array|string  Argumennya, atau pesan galat.
     */
    private function argAkses(Request $request, string $ke)
    {
        $email = trim((string) $request->query('email', ''));

        // Alamat diisi sendiri lewat ?email=, atau diturunkan dari `id` —
        // dan tanpa `id` sekalipun tetap ada isinya, karena pendaftaran
        // terbaru yang dipakai. Dengan begitu `?token=…` saja sudah cukup
        // untuk melihat email ini, sama seperti keempat jenis lainnya.
        if ($email === '') {
            $p = $this->cariPendaftaran($request->query('id'));
            $email = $p ? (string) $p->email : '';
        }

        if ($email === '') {
            $email = $ke;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Isi ?email=alamat@contoh.com (atau ?id=NOMOR_PENDAFTARAN) supaya ada '
                . 'pendaftaran yang bisa ditampilkan di dalam email.';
        }

        $milik = Pld2026Pendaftaran::milikEmail($email)->get(['id_pendaftaran']);

        if ($milik->isEmpty()) {
            return 'Tidak ada pendaftaran dengan email ' . $email . '. '
                . 'Email ini isinya daftar nomor pendaftaran, jadi alamatnya harus punya '
                . 'pendaftaran supaya ada yang ditampilkan.';
        }

        // Tautan yang sudah ada dipakai ulang apa adanya. Menerbitkan yang
        // baru akan mematikan tautan yang mungkin sedang dipakai pendaftar
        // itu — dan panel uji tidak boleh punya efek samping seperti itu.
        $akses = Pld2026Akses::where('email', $email)->first();

        if (!$akses) {
            $akses = Pld2026Akses::terbitkan($email);
        }

        return [
            'email' => $email,
            'token' => $akses->token,
            'baris' => $milik,
        ];
    }

    /**
     * Baris pendaftaran yang dipakai sebagai bahan.
     *
     * Tanpa `id`, diambil yang terbaru — supaya menguji tampilan tidak perlu
     * selalu diawali menyalin nomor pendaftaran dari phpMyAdmin.
     */
    private function cariPendaftaran($id): ?Pld2026Pendaftaran
    {
        $id = trim((string) $id);

        if ($id === '') {
            return Pld2026Pendaftaran::with('peserta')->orderByDesc('id')->first();
        }

        return Pld2026Pendaftaran::with('peserta')->where('id_pendaftaran', $id)->first();
    }

    /**
     * Objek tiruan pengganti SwiftMailer, HANYA untuk mode render.
     *
     * View email terverifikasi memanggil `$message->embedData(...)` untuk
     * menyisipkan gambar tiket, dan variabel itu baru ada kalau emailnya
     * benar-benar dikirim lewat Mail::send(). Di mode render pengiriman tidak
     * terjadi, jadi tanpa tiruan ini pratinjaunya selalu jatuh ke cabang
     * "tautan unduh" — dan gambar tiket, yang justru paling perlu dilihat,
     * tidak pernah muncul.
     *
     * Dirinya dikembalikan sebagai data URI, bukan cid:, karena di peramban
     * tidak ada server surat yang menerjemahkan cid: menjadi gambar.
     *
     * Hanya jenis `terverifikasi` yang memakainya; jenis lain tidak punya
     * variabel $message sama sekali.
     */
    private function messageTiruan(string $jenis, array $arg)
    {
        if ($jenis !== 'terverifikasi' || !isset($arg['p'])) {
            return null;
        }

        $p = $arg['p'];
        $path = $p->qrcode_path;

        if (!$path) {
            return null;
        }

        $bytes = \Illuminate\Support\Facades\Storage::disk('public')->get($path);

        if (!is_string($bytes) || $bytes === '') {
            return null;
        }

        return new class($bytes) {
            private $bytes;

            public function __construct($bytes)
            {
                $this->bytes = $bytes;
            }

            /**
             * Sepadan dengan Swift_Message::embedData(), tetapi mengembalikan
             * data URI supaya gambarnya langsung tampil di peramban.
             */
            public function embedData($data, $name = null, $mime = null)
            {
                return 'data:' . ($mime ?: 'image/png') . ';base64,' . base64_encode(
                    $data === null ? $this->bytes : $data
                );
            }
        };
    }

    /**
     * Baca penanda boolean dari query string.
     *
     * Sengaja tidak memakai $request->boolean(): di Laravel 8 hanya nilai
     * "1", "true", "on", dan "yes" yang dianggap benar, dan itu memang yang
     * diinginkan — tetapi panel ini juga dipakai lewat peramban, di mana
     * ?kirim= (tanpa nilai) adalah hal yang wajar diketik. Bentuk itu dibaca
     * sebagai benar di sini.
     */
    private function benar($nilai): bool
    {
        if ($nilai === null) {
            return false;
        }

        // ?kirim= — ada di query string tanpa nilai.
        if ($nilai === '') {
            return true;
        }

        return in_array(strtolower((string) $nilai), ['1', 'true', 'on', 'yes'], true);
    }
}
