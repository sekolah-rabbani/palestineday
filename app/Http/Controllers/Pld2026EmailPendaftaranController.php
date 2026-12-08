<?php

namespace App\Http\Controllers;

use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use App\Services\Pld2026Tampilan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — daftar pendaftar yang email pendaftarannya belum sampai.
 *
 *--------------------------------------------------------------------------
 * MASALAH YANG DIJAWAB HALAMAN INI
 *--------------------------------------------------------------------------
 * Email 1 (lihat Pld2026Email::jenis()) dikirim sekali, tepat setelah
 * pendaftaran tersimpan, dan kegagalannya tidak meninggalkan jejak di baris
 * pendaftaran: pendaftar tetap melihat halaman pembayaran yang normal, dengan
 * nomor registrasi dan nominal di layar. Yang tidak pernah ia terima adalah
 * suratnya. Sebelum halaman ini ada, satu-satunya tempat kegagalan itu terlihat
 * adalah storage/logs/laravel.log — berkas yang tidak dibuka siapa pun saat
 * acara berlangsung.
 *
 *--------------------------------------------------------------------------
 * DARI MANA DAFTARNYA DIAMBIL
 *--------------------------------------------------------------------------
 * Bukan dari kolom penanda, karena email pendaftaran dulu tidak mencatat apa
 * pun. Daftarnya diturunkan dari dua kenyataan yang sama-sama tersimpan:
 *
 *   1. pl_2026_notif_ulang_log mencatat SETIAP percobaan kirim — termasuk
 *      yang gagal — sejak halaman ini dan formulir pendaftaran mulai menulis
 *      ke sana. Pendaftar yang punya baris `terkirim` berarti sudah menerima
 *      suratnya dan tidak perlu muncul lagi.
 *   2. Sebelum pencatatan itu ada, satu-satunya batas yang bisa dipercaya
 *      adalah JAM KEGAGALAN PERTAMA. Seluruh pengiriman memakai satu akun
 *      Gmail, jadi begitu kuota hariannya habis, tidak ada satu pun email yang
 *      keluar setelahnya — apa pun jenisnya. Jam itu dibaca dari baris gagal
 *      berisi ringkasan kuota, bukan ditulis mati di kode, supaya halaman ini
 *      tetap benar kalau kejadiannya terulang di tanggal lain.
 *
 * Keduanya digabung: pendaftaran online yang dibuat SETELAH batas itu dan
 * BELUM punya baris `terkirim` untuk Email 1. Panitia boleh menggeser batas
 * lewat ?dari=…, karena pengiriman terakhir yang sukses biasanya terjadi
 * beberapa jam sebelum kegagalan pertama tercatat.
 *
 * Pendaftaran on-the-spot sengaja TIDAK ikut: tiketnya diserahkan langsung di
 * meja, dan emailnya jenis yang berbeda (terverifikasi-ots), sehingga mengirim
 * ulang dengan template Email 1 justru memberi surat yang salah.
 *
 *--------------------------------------------------------------------------
 * KENAPA DI BELAKANG MIDDLEWARE PANITIA
 *--------------------------------------------------------------------------
 * Halaman ini bisa MENGIRIM EMAIL SUNGGUHAN ke puluhan pendaftar sekaligus.
 * Menyembunyikan tautannya tidak cukup; seluruh route-nya berada di belakang
 * `pld2026.panitia`, sama seperti panel on-the-spot.
 */
class Pld2026EmailPendaftaranController extends Controller
{
    /** Jenis notif yang dipakai kolom `jenis_notif` untuk Email 1. */
    private const JENIS = Pld2026NotifUlangLog::JENIS_PENDAFTARAN;

    /**
     * Batas jumlah email per satu klik "kirim ulang semua".
     *
     * Pengirimannya sinkron (QUEUE_CONNECTION=sync), satu SMTP round-trip per
     * penerima. Sepuluh email kira-kira sepuluh detik — masih jauh di bawah
     * max_execution_time, dan gagal di tengah jalan tidak memakan waktu lama
     * karena pengiriman dihentikan pada kegagalan pertama. Sisa daftarnya
     * tetap tampil, jadi klik berikutnya melanjutkan dari sana.
     */
    private const MAKS_KIRIM_SEKALI_KLIK = 10;

    /* =================================================================
     | Daftar
     ================================================================= */

    public function index(Request $request)
    {
        $batas = $this->batas($request);
        $daftar = $this->belumTerkirim($batas);

        return Pld2026Tampilan::view('email-gagal', [
            'panitia' => Auth::guard('panitia')->user(),
            'daftar' => $daftar,
            'riwayat' => $this->riwayat($daftar),
            'batas' => $batas,
            'maksSekaliKlik' => self::MAKS_KIRIM_SEKALI_KLIK,
        ]);
    }

    /**
     * Jam mulai dihitungnya "belum terkirim".
     *
     * Urutannya: ?dari= dari panitia, lalu kegagalan kuota pertama yang
     * tercatat, lalu 24 jam terakhir sebagai jalan terakhir supaya halaman ini
     * tidak pernah menampilkan seluruh 1.000+ pendaftaran ketika kedua sumber
     * itu kosong.
     */
    private function batas(Request $request): Carbon
    {
        $dari = trim((string) $request->input('dari', ''));

        if ($dari !== '') {
            try {
                return Carbon::parse($dari);
            } catch (\Throwable $e) {
                // Tanggal yang tidak terbaca BUKAN alasan menolak halaman ini;
                // batas bawaan di bawah jauh lebih berguna daripada galat.
            }
        }

        $awalKuota = Pld2026NotifUlangLog::where('status', Pld2026NotifUlangLog::STATUS_GAGAL)
            ->where('respons_ringkas', 'like', 'Kuota%')
            ->min('created_at');

        return $awalKuota ? Carbon::parse($awalKuota) : now()->subDay();
    }

    /**
     * Pendaftaran online yang dibuat setelah $batas dan belum pernah menerima
     * Email 1.
     *
     * whereNotExists, bukan WHERE NOT IN: daftar id-nya tidak perlu dibawa ke
     * PHP, dan MySQL sendiri yang memutuskan — sama seperti penjagaan di
     * tandaiEmailTerkirim() pada Pld2026VerifikasiController.
     */
    private function belumTerkirim(Carbon $batas)
    {
        return Pld2026Pendaftaran::with('peserta')
            ->where('tipe_pendaftaran', 'online')
            ->where('email', '<>', '')
            ->where('created_at', '>=', $batas)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('pl_2026_notif_ulang_log')
                    ->whereColumn(
                        'pl_2026_notif_ulang_log.id_pendaftaran',
                        'pl_2026_pendaftaran.id_pendaftaran'
                    )
                    ->where('pl_2026_notif_ulang_log.jenis_notif', self::JENIS)
                    ->where('pl_2026_notif_ulang_log.status', Pld2026NotifUlangLog::STATUS_TERKIRIM);
            })
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Berapa kali tiap baris sudah dicoba, dan kapan terakhir.
     *
     * Hanya untuk ditampilkan: panitia perlu tahu mana yang sudah diklik tiga
     * kali dan tetap tidak sampai, karena itu pertanda masalahnya bukan kuota
     * melainkan alamat emailnya.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection>
     */
    private function riwayat($daftar)
    {
        $id = $daftar->pluck('id_pendaftaran')->all();

        if ($id === []) {
            return collect();
        }

        return Pld2026NotifUlangLog::where('jenis_notif', self::JENIS)
            ->whereIn('id_pendaftaran', $id)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('id_pendaftaran');
    }

    /* =================================================================
     | Kirim ulang
     ================================================================= */

    /**
     * Kirim ulang Email 1 untuk SATU pendaftaran.
     *
     * POST, bukan GET, dengan alasan yang sama seperti seluruh aksi tulis di
     * modul ini: alamat yang dibuka ulang lewat bilah alamat tidak boleh
     * mengirim surat kedua ke orang yang sama.
     */
    public function kirim(Request $request)
    {
        $request->validate([
            'id_pendaftaran' => 'required|string|max:30',
        ], [
            'id_pendaftaran.required' => 'Nomor pendaftaran tidak dikenali.',
        ]);

        // Batas yang sedang dipakai dibawa kembali ke halaman daftar, supaya
        // panitia yang sudah menggeser batasnya tidak mendapati daftar kembali
        // ke bawaan setiap kali mengirim ulang satu baris.
        $tetap = ['dari' => $this->batas($request)->format('Y-m-d\TH:i:s')];

        $pendaftaran = Pld2026Pendaftaran::with('peserta')
            ->where('id_pendaftaran', $request->input('id_pendaftaran'))
            ->first();

        if (! $pendaftaran) {
            return redirect()->route('pld2026.email-pendaftaran', $tetap)
                ->withErrors(['umum' => 'Pendaftaran itu tidak ditemukan.']);
        }

        $hasil = $this->kirimSatu($pendaftaran);

        if ($hasil['terkirim']) {
            return redirect()->route('pld2026.email-pendaftaran', $tetap)
                ->with('sukses', 'Email pendaftaran untuk ' . $pendaftaran->id_pendaftaran
                    . ' berhasil dikirim ulang ke ' . $pendaftaran->email . '.');
        }

        return redirect()->route('pld2026.email-pendaftaran', $tetap)
            ->withErrors(['umum' => 'Email untuk ' . $pendaftaran->id_pendaftaran
                . ' masih gagal dikirim. ' . (Pld2026Email::ringkasGalat($hasil['galat']) ?? '')]);
    }

    /**
     * Kirim ulang ke beberapa penerima pertama sekaligus, maksimal
     * MAKS_KIRIM_SEKALI_KLIK.
     *
     * BERHENTI pada kegagalan pertama, dan itu keputusan yang disengaja:
     * kuota Gmail menolak SEMUA surat berikutnya dengan pesan yang sama, jadi
     * melanjutkan hanya menghabiskan waktu panitia sambil menulis puluhan baris
     * log yang isinya identik dengan baris pertama.
     */
    public function kirimBanyak(Request $request)
    {
        $batas = $this->batas($request);
        $tetap = ['dari' => $batas->format('Y-m-d\TH:i:s')];
        $antrean = $this->belumTerkirim($batas)->take(self::MAKS_KIRIM_SEKALI_KLIK);

        if ($antrean->isEmpty()) {
            return redirect()->route('pld2026.email-pendaftaran', $tetap)
                ->with('sukses', 'Tidak ada email yang perlu dikirim ulang.');
        }

        $berhasil = 0;
        $gagal = null;

        foreach ($antrean as $pendaftaran) {
            $hasil = $this->kirimSatu($pendaftaran);

            if (! $hasil['terkirim']) {
                $gagal = $hasil['galat'];

                break;
            }

            $berhasil++;
        }

        if ($gagal !== null) {
            return redirect()->route('pld2026.email-pendaftaran', $tetap)
                ->withErrors(['umum' => 'Terkirim ' . $berhasil . ' dari '
                    . $antrean->count() . ' yang dicoba. Pengiriman dihentikan karena: '
                    . (Pld2026Email::ringkasGalat($gagal) ?? 'sebabnya tidak dikenali')]);
        }

        return redirect()->route('pld2026.email-pendaftaran', $tetap)
            ->with('sukses', $berhasil . ' email pendaftaran berhasil dikirim ulang.');
    }

    /**
     * Satu percobaan kirim + pencatatannya.
     *
     * Urutan ini tidak boleh dibalik: baris log yang `terkirim` itulah yang
     * menghapus pendaftar dari daftar, jadi ia hanya boleh ditulis setelah
     * SMTP benar-benar menerima suratnya.
     *
     * @return array{terkirim: bool, galat: string|null}
     */
    private function kirimSatu(Pld2026Pendaftaran $pendaftaran): array
    {
        // Objeknya dipegang di variabel, bukan app() dua kali: Pld2026Email
        // bukan singleton, dan galatTerakhir() hanya berlaku pada objek yang
        // benar-benar mengirim.
        $pengirim = app(Pld2026Email::class);

        $terkirim = false;
        $galat = null;

        try {
            $terkirim = $pengirim->pendaftaranBaru($pendaftaran);
            $galat = $terkirim ? null : $pengirim->galatTerakhir();
        } catch (\Throwable $e) {
            $galat = $e->getMessage();

            Log::error('PLD2026: gagal kirim ulang email pendaftaran', [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'email' => $pendaftaran->email,
                'error' => $e->getMessage(),
            ]);
        }

        Pld2026NotifUlangLog::catat(
            self::JENIS,
            (string) $pendaftaran->id_pendaftaran,
            $pendaftaran->email,
            $terkirim,
            $galat,
            'panel_admin',
            optional(Auth::guard('panitia')->user())->nama_tampil
        );

        return ['terkirim' => $terkirim, 'galat' => $galat];
    }
}
