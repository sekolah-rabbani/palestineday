<?php

namespace App\Services;

use App\Models\Pld2026KolektifOtp as OtpModel;
use App\Models\Pld2026KolektifSesi as SesiModel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * OTP & sesi login halaman tiket kolektif.
 *
 * Aturan yang ditegakkan di sini — bukan di controller — supaya tidak ada
 * jalur masuk yang bisa melewatinya:
 *
 *   * kode 6 digit, berlaku 10 menit
 *   * maksimal 5 percobaan salah per kode; setelah itu kodenya dimatikan
 *   * kirim ulang maksimal 3x per 15 menit
 *   * sesi login berlaku 7 hari
 *
 * Kelas ini TIDAK mengirim email; pengirimannya ada di Pld2026Email supaya
 * jalur kirim tetap satu (lihat catatan di kelas itu).
 */
class Pld2026KolektifOtp
{
    public const MASA_BERLAKU_MENIT = 10;
    public const MAKS_PERCOBAAN      = 5;
    public const MAKS_KIRIM         = 3;
    public const JENDELA_KIRIM_MENIT = 15;
    public const SESI_HARI          = 7;

    public const NAMA_COOKIE = 'pld2026_kolektif';

    /**
     * Hasil permintaan kode.
     *
     * `dikirim` menentukan apakah email benar-benar harus dikirim. Kalau
     * false, `pesan` sudah berisi alasan yang bisa ditampilkan ke pengunjung.
     *
     * @return array{dikirim:bool, kode:?string, pesan:string, tunggu_detik:int}
     */
    public function mintaKode(string $email): array
    {
        $email = strtolower(trim($email));
        $sekarang = Carbon::now();

        $baris = OtpModel::untukEmail($email);

        if ($baris !== null) {
            $jendela = $baris->kirim_terakhir_at
                ? $baris->kirim_terakhir_at->copy()->addMinutes(self::JENDELA_KIRIM_MENIT)
                : null;

            // Jendela 15 menit sudah lewat -> hitungan kirim dimulai dari nol
            // lagi, karena pembatasan ini untuk mencegah orang menekan tombol
            // berulang kali, bukan untuk menghukum pengunjung yang kembali
            // keesokan harinya.
            if ($jendela === null || $sekarang->greaterThanOrEqualTo($jendela)) {
                $jumlahKirim = 0;
            } else {
                $jumlahKirim = (int) $baris->jumlah_kirim;

                if ($jumlahKirim >= self::MAKS_KIRIM) {
                    $sisaDetik = max(0, (int) $sekarang->diffInSeconds($jendela, false));

                    return [
                        'dikirim'      => false,
                        'kode'         => null,
                        'pesan'        => 'Kode sudah dikirim ' . self::MAKS_KIRIM . ' kali. Coba lagi dalam '
                            . max(1, (int) ceil($sisaDetik / 60)) . ' menit.',
                        'tunggu_detik' => $sisaDetik,
                    ];
                }
            }
        } else {
            $jumlahKirim = 0;
        }

        $kode = (string) random_int(100000, 999999);

        OtpModel::updateOrCreate(
            ['email' => $email],
            [
                'otp_hash'          => $this->hash($kode),
                'expired_at'        => $sekarang->copy()->addMinutes(self::MASA_BERLAKU_MENIT),
                'percobaan'         => 0,
                'jumlah_kirim'      => $jumlahKirim + 1,
                'kirim_terakhir_at' => $sekarang,
            ]
        );

        return [
            'dikirim'      => true,
            'kode'         => $kode,
            'pesan'        => '',
            'tunggu_detik' => 0,
        ];
    }

    /**
     * Periksa kode yang diketik pengunjung.
     *
     * @return array{ok:bool, pesan:string}
     */
    public function periksa(string $email, string $kode): array
    {
        $email = strtolower(trim($email));
        $kode  = preg_replace('/[^0-9]/', '', $kode);

        $baris = OtpModel::untukEmail($email);

        if ($baris === null) {
            return ['ok' => false, 'pesan' => 'Kode tidak ditemukan. Minta kode baru terlebih dahulu.'];
        }

        if ($baris->expired_at->isPast()) {
            $baris->delete();

            return ['ok' => false, 'pesan' => 'Kode sudah kedaluwarsa. Minta kode baru.'];
        }

        if ((int) $baris->percobaan >= self::MAKS_PERCOBAAN) {
            $baris->delete();

            return [
                'ok'    => false,
                'pesan' => 'Terlalu banyak percobaan salah. Minta kode baru.',
            ];
        }

        if (!hash_equals((string) $baris->otp_hash, $this->hash($kode))) {
            $baris->increment('percobaan');

            $sisa = self::MAKS_PERCOBAAN - ((int) $baris->percobaan);

            return [
                'ok'    => false,
                'pesan' => $sisa > 0
                    ? 'Kode salah. Sisa percobaan: ' . $sisa . '.'
                    : 'Terlalu banyak percobaan salah. Minta kode baru.',
            ];
        }

        $baris->delete();

        return ['ok' => true, 'pesan' => ''];
    }

    /**
     * Buat sesi login baru; mengembalikan token mentah untuk cookie.
     *
     * Sesi lama milik email yang sama TIDAK dihapus: satu unit bisa membuka
     * halaman ini dari beberapa perangkat, dan memaksa keluar di perangkat
     * lain hanya karena satu perangkat login ulang akan mengganggu.
     */
    public function buatSesi(string $email): string
    {
        $token = bin2hex(random_bytes(32));

        SesiModel::create([
            'email'      => strtolower(trim($email)),
            'token_hash' => hash('sha256', $token),
            'expired_at' => Carbon::now()->addDays(self::SESI_HARI),
        ]);

        return $token;
    }

    /** Email pemilik sesi yang masih berlaku, atau null. */
    public function emailDariSesi(?string $token): ?string
    {
        $sesi = SesiModel::dariToken((string) $token);

        if ($sesi === null) {
            return null;
        }

        // last_used_at diperbarui tanpa menyentuh updated_at supaya jejak
        // "kapan terakhir dipakai" tidak terbaca sebagai perubahan data.
        $sesi->timestamps = false;
        $sesi->forceFill(['last_used_at' => Carbon::now()])->save();

        return (string) $sesi->email;
    }

    /** Hapus sesi (keluar). */
    public function hapusSesi(?string $token): void
    {
        $token = trim((string) $token);

        if ($token === '') {
            return;
        }

        try {
            SesiModel::where('token_hash', hash('sha256', $token))->delete();
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal menghapus sesi kolektif', ['error' => $e->getMessage()]);
        }
    }

    /** Bersihkan sesi & OTP yang sudah kedaluwarsa (dipanggil sesekali). */
    public function bersihkan(): void
    {
        try {
            SesiModel::where('expired_at', '<=', Carbon::now())->delete();
            OtpModel::where('expired_at', '<=', Carbon::now())->delete();
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal membersihkan data kolektif kedaluwarsa', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function hash(string $kode): string
    {
        return hash('sha256', $kode . '|' . config('app.key'));
    }
}
