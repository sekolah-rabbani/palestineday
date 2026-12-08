<?php

namespace App\Services;

use App\Models\Pld2026KolektifBatch;
use App\Models\Pld2026Pendaftaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sumber data pendaftaran kolektif untuk halaman tiket di project ini.
 *
 * Datanya hidup di `sekolah_db` (koneksi mysql_secondary) dan ditulis oleh
 * project sekolahrabbani. Kelas ini HANYA membaca — tidak ada satu pun
 * penulisan ke tabel pendaftaran di sini.
 */
class Pld2026Kolektif
{
    /**
     * Apakah email ini terdaftar sebagai email batch kolektif.
     *
     * Dipakai sebagai penjaga login OTP: email di luar daftar ini ditolak
     * dengan pesan generik, tanpa membocorkan email mana yang terdaftar.
     */
    public function emailTerdaftar(string $email): bool
    {
        $email = strtolower(trim($email));

        if ($email === '') {
            return false;
        }

        return Pld2026KolektifBatch::where('email', $email)->exists();
    }

    /**
     * Seluruh batch milik satu email unit.
     *
     * @return Collection<int, Pld2026KolektifBatch>
     */
    public function batchEmail(string $email): Collection
    {
        return Pld2026KolektifBatch::untukEmail($email);
    }

    /**
     * Peserta yang tiketnya sudah tersedia untuk satu email unit.
     *
     * Hanya pendaftaran berstatus `terverifikasi` yang diambil: tiket memang
     * baru dibuat setelah verifikasi, jadi menampilkan yang belum terverifikasi
     * hanya akan menghasilkan baris yang tombol unduhnya tidak berfungsi.
     *
     * @return Collection<int, Pld2026Pendaftaran>
     */
    public function pesertaTerverifikasi(string $email, string $cari = '', string $bagian = ''): Collection
    {
        $email = strtolower(trim($email));

        if ($email === '') {
            return collect();
        }

        $kueri = Pld2026Pendaftaran::query()
            ->whereIn(
                'id_kolektif_batch',
                Pld2026KolektifBatch::where('email', $email)->pluck('id')->all()
            )
            ->where('status_bayar', 'terverifikasi')
            ->with('peserta');

        $cari = trim($cari);

        if ($cari !== '') {
            $kueri->where(function ($q) use ($cari) {
                $q->where('id_pendaftaran', 'like', '%' . $cari . '%')
                    ->orWhereHas('peserta', function ($p) use ($cari) {
                        $p->where('nama_lengkap', 'like', '%' . $cari . '%');
                    });
            });
        }

        // Saringan bagian/departemen. Berguna untuk unit yang mendaftar
        // kolektif dengan ratusan peserta dan ingin mengunduh tiket satu
        // bagian saja.
        $bagian = trim($bagian);

        if ($bagian !== '') {
            $kueri->whereHas('peserta', function ($p) use ($bagian) {
                $p->where('bagian', $bagian);
            });
        }

        return $kueri->orderBy('id_pendaftaran')->get();
    }

    /**
     * Daftar bagian yang benar-benar ada pada peserta terverifikasi satu email.
     *
     * Hanya nilai yang ADA, bukan daftar tebakan: bagian yang sudah tidak
     * dipakai tidak perlu muncul di pilihan filter. Nilai kosong (NULL/'')
     * dilewati karena tidak bisa dipilih dengan berguna.
     *
     * @return array<int, string>
     */
    public function daftarBagian(string $email): array
    {
        $email = strtolower(trim($email));

        if ($email === '') {
            return [];
        }

        return Pld2026Pendaftaran::query()
            ->whereIn(
                'id_kolektif_batch',
                Pld2026KolektifBatch::where('email', $email)->pluck('id')->all()
            )
            ->where('status_bayar', 'terverifikasi')
            ->whereHas('peserta', function ($p) {
                $p->whereNotNull('bagian')->where('bagian', '!=', '');
            })
            ->with('peserta')
            ->get()
            ->flatMap(function ($p) {
                return $p->peserta->pluck('bagian');
            })
            ->filter(function ($b) {
                return trim((string) $b) !== '';
            })
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Ringkasan satu email untuk kepala halaman.
     *
     * @return array{batch:int, unit:string, kota:string, peserta:int, tiket:int, status:string}
     */
    public function ringkasan(string $email): array
    {
        $batch = $this->batchEmail($email);

        $semua = Pld2026Pendaftaran::query()
            ->whereIn('id_kolektif_batch', $batch->pluck('id')->all())
            ->get(['id_pendaftaran', 'status_bayar']);

        $terverifikasi = $semua->where('status_bayar', 'terverifikasi')->count();

        $status = 'menunggu_pembayaran';

        if ($batch->isNotEmpty() && $batch->every(function ($b) {
            return $b->status === Pld2026KolektifBatch::STATUS_TERVERIFIKASI;
        })) {
            $status = 'terverifikasi';
        } elseif ($batch->contains(function ($b) {
            return $b->status === Pld2026KolektifBatch::STATUS_TERVERIFIKASI;
        })) {
            $status = 'sebagian';
        }

        return [
            'batch'   => $batch->count(),
            'unit'    => (string) optional($batch->first())->unit,
            'kota'    => (string) optional($batch->first())->kota,
            'peserta' => $semua->count(),
            'tiket'   => $terverifikasi,
            'status'  => $status,
        ];
    }

    /**
     * Cari satu pendaftaran kolektif yang boleh diakses sebuah email.
     *
     * Penjaganya bukan hanya id_pendaftaran: barisnya harus benar-benar milik
     * email yang sedang login. Tanpa pemeriksaan itu, siapa pun yang tahu
     * nomor pendaftaran orang lain bisa mengunduh tiketnya.
     */
    public function milikEmail(string $idPendaftaran, string $email): ?Pld2026Pendaftaran
    {
        $email = strtolower(trim($email));

        if ($email === '') {
            return null;
        }

        return Pld2026Pendaftaran::query()
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNotNull('id_kolektif_batch')
            ->whereIn(
                'id_kolektif_batch',
                Pld2026KolektifBatch::where('email', $email)->pluck('id')->all()
            )
            ->with('peserta')
            ->first();
    }

    /**
     * Nama peserta pertama, untuk ditampilkan di daftar.
     */
    public function namaPeserta(Pld2026Pendaftaran $pendaftaran): string
    {
        $nama = trim((string) optional($pendaftaran->peserta->first())->nama_lengkap);

        return $nama !== '' ? $nama : $pendaftaran->id_pendaftaran;
    }

    /** Bagian/departemen peserta, atau string kosong bila tidak diisi. */
    public function bagianPeserta(Pld2026Pendaftaran $pendaftaran): string
    {
        return trim((string) optional($pendaftaran->peserta->first())->bagian);
    }

    /**
     * Nama berkas tiket: "{bagian} - {no_pendaftaran} - {nama}.png".
     *
     * Bagian ditaruh PALING DEPAN supaya berkas terurut per bagian saat
     * diunduh massal — itulah yang dibutuhkan unit ketika menyerahkan KIT:
     * mereka membuka satu bagian, mencetak semuanya, lalu lanjut ke bagian
     * berikutnya. Tanpa awalan itu, berkas terurut menurut nomor pendaftaran
     * dan bagiannya bercampur.
     *
     * Bagian yang KOSONG dilewati seluruhnya (tidak menghasilkan awalan
     * " - " yang menggantung). Karakter yang tidak sah untuk nama berkas
     * dibuang, bukan diganti, supaya namanya tetap mudah dibaca.
     */
    public function namaBerkasTiket(Pld2026Pendaftaran $pendaftaran): string
    {
        $bagian = $this->bagianPeserta($pendaftaran);
        $nama = $this->namaPeserta($pendaftaran);

        $bersih = function ($teks) {
            // Buang karakter yang bermasalah di Windows/macOS/Linux:
            // backslash, garis miring, titik dua, bintang, tanda tanya,
            // kutip, lebih-kecil, lebih-besar, dan pipa.
            $teks = preg_replace('~[\\\\/:*?"<>|]+~u', '', (string) $teks);
            $teks = preg_replace('/\s+/', ' ', $teks);

            return trim((string) $teks);
        };

        $potongan = [];

        if ($bagian !== '') {
            $potongan[] = $bersih($bagian);
        }

        $potongan[] = $bersih($pendaftaran->id_pendaftaran);
        $potongan[] = $bersih($nama);

        $nama = implode(' - ', array_filter($potongan, function ($p) {
            return $p !== '';
        }));

        return ($nama !== '' ? $nama : 'tiket') . '.png';
    }

    /**
     * Apakah tabel batch kolektif sudah ada.
     *
     * Dipakai halaman login untuk memberi pesan yang jelas saat berkas SQL
     * fitur ini belum dijalankan di sekolah_db — bukan error 500 yang tidak
     * menjelaskan apa pun.
     */
    public function tabelSiap(): bool
    {
        try {
            return DB::connection('mysql_secondary')
                ->getSchemaBuilder()
                ->hasTable('pl_2026_kolektif_batch');
        } catch (\Throwable $e) {
            Log::warning('PLD2026: tabel kolektif tidak bisa diperiksa', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
