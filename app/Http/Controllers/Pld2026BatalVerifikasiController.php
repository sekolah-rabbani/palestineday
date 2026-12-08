<?php

namespace App\Http\Controllers;

use App\Models\DaftarDonasi;
use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026VerifikasiLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API pembatalan verifikasi pembayaran Palestine Day 2026.
 *
 *     POST /api/pld2026/batal-verifikasi
 *     Header: X-Pld2026-Token: <rahasia>
 *
 * Dipakai ketika verifikasi keuangan ternyata SALAH INPUT (human error):
 * statusnya sudah naik ke `terverifikasi` dan barisnya sudah tercatat PAID di
 * tbl_daftar_donasi, padahal angkanya atau keputusannya keliru. Tanpa endpoint
 * ini, satu-satunya jalan adalah mengedit dua database dengan tangan — dan
 * jalur itu tidak meninggalkan jejak apa pun tentang apa yang diubah, oleh
 * siapa, dan mengapa.
 *
 * =============================================================================
 * KENAPA TIDAK CUKUP MEMANGGIL ULANG /api/pld2026/verifikasi
 * =============================================================================
 * Dua penjaga di jalur verifikasi membuat panggilan ulang TIDAK bisa
 * memperbaiki apa pun:
 *
 *   1. Status hanya diklaim lewat UPDATE bersyarat `status_bayar !=
 *      'terverifikasi'`. Baris yang sudah terverifikasi tidak berubah lagi,
 *      termasuk saat `ulangi` dikirim.
 *   2. catatDonasi() menganggap baris dengan reference = id_pendaftaran sudah
 *      ada, lalu BERHENTI tanpa memperbarui nominalnya.
 *
 * Jadi urutannya harus dibalik lebih dulu: batalkan, baru verifikasi lagi
 * dengan angka yang benar. Endpoint inilah langkah pembatalannya.
 *
 * =============================================================================
 * URUTAN LANGKAH — DAN KENAPA BEGITU
 * =============================================================================
 * pl_2026_pendaftaran (sekolah_db) dan tbl_daftar_donasi (_sdr) ada di dua
 * database yang tidak bisa dibungkus satu transaksi. Karena itu urutannya
 * disusun seperti jalur verifikasi, hanya dibalik:
 *
 *   1. Tulis baris riwayat berstatus `proses` — supaya pembatalan yang berhenti
 *      di tengah jalan bisa ditemukan, bukan hilang tanpa jejak.
 *   2. Turunkan status_bayar dengan UPDATE bersyarat. 0 baris berarti statusnya
 *      memang sudah turun (panggilan ulang, atau percobaan sebelumnya yang
 *      sempat berhenti) — bukan kegagalan.
 *   3. Void baris donasi yang masih PAID. Kalau langkah ini gagal, statusnya
 *      DIKEMBALIKAN ke keadaan semula, persis seperti jalur verifikasi
 *      mengembalikan status ketika pencatatan donasi gagal. Tanpa kompensasi
 *      itu, yang tertinggal adalah pendaftaran yang tampak belum terverifikasi
 *      padahal uangnya masih tercatat di pembukuan.
 *   4. Tutup baris riwayat menjadi `selesai` atau `gagal`.
 *
 * Seluruh langkahnya IDEMPOTEN: permintaan yang sama boleh dikirim berkali-kali
 * dan hasil akhirnya tetap satu pembatalan. Itu bukan kemewahan — pemanggil di
 * project sebelah tidak punya cara mengetahui apakah permintaannya sempat
 * diproses ketika koneksinya putus.
 *
 * =============================================================================
 * BARIS DONASI TIDAK DIHAPUS, TETAPI DI-VOID
 * =============================================================================
 * `status` diubah menjadi 'VOID' dan `is_hapus` menjadi 1, dengan alasan serta
 * pelakunya ikut dicatat di kolom `alasan_hapus` / `hapus_by`. Nominal aslinya
 * TIDAK disentuh.
 *
 * Dua alasan:
 *
 *   - Pembukuan harus tetap bisa menjelaskan uang yang pernah tercatat. Baris
 *     yang hilang tanpa sisa membuat selisih di laporan tidak bisa ditelusuri.
 *   - Rekonsiliasi yang sudah ada (CallbackManualController::checkDonasi())
 *     menyaring `status = 'PAID'`, sehingga baris berstatus VOID otomatis
 *     keluar dari perhitungan tanpa perlu mengubah query-nya.
 *
 * `is_hapus` ikut diisi karena itu penanda hapus milik aplikasi _sdr sendiri;
 * dengan begitu baris ini juga tidak muncul di layar yang menyaringnya.
 *
 * Verifikasi ulang sesudahnya akan MENGAKTIFKAN KEMBALI baris yang sama —
 * lihat catatDonasi() di Pld2026VerifikasiController — bukan membuat baris
 * kedua. Satu pendaftaran tetap satu baris donasi, dan riwayat perubahannya
 * tinggal di pl_2026_verifikasi_log.
 */
class Pld2026BatalVerifikasiController extends Controller
{
    /** Nilai kolom `sumber` di pl_2026_verifikasi_log. */
    private const SUMBER = 'api';

    /** Nilai kolom `updateby` di tbl_daftar_donasi. */
    private const UPDATEBY = 'api-pld2026-batal';

    public function batal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_pendaftaran' => 'required|string|max:30',
            // Alasan dan pelaku WAJIB. Inilah satu-satunya keterangan yang
            // membedakan "dibatalkan karena salah input" dari "dibatalkan
            // entah kenapa" enam bulan kemudian.
            'alasan' => 'required|string|max:500',
            'oleh' => 'required|string|max:100',
            'request_id' => 'nullable|string|max:100',
            // Untuk keadaan yang memang tidak lazim: baris yang sudah masuk
            // jurnal, atau pesertanya sudah menerima kit.
            'paksa' => 'nullable',
        ], [
            'id_pendaftaran.required' => 'id_pendaftaran wajib dikirim.',
            'alasan.required' => 'alasan wajib dikirim — jelaskan salah inputnya apa.',
            'oleh.required' => 'oleh wajib dikirim — siapa panitia yang membatalkan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Permintaan tidak lengkap.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $id = trim((string) $request->input('id_pendaftaran'));
        $alasan = trim((string) $request->input('alasan'));
        $oleh = trim((string) $request->input('oleh'));
        $requestId = $this->teks($request->input('request_id'));
        $paksa = $this->benar($request->input('paksa'));

        $pendaftaran = Pld2026Pendaftaran::where('id_pendaftaran', $id)->first();

        if (!$pendaftaran) {
            return response()->json([
                'message' => 'Pendaftaran tidak ditemukan.',
                'id_pendaftaran' => $id,
            ], 404);
        }

        $statusSebelum = $pendaftaran->status_bayar;
        $tujuan = $this->bayarDiMeja($pendaftaran)
            ? 'terverifikasi_ots'
            : 'menunggu_verifikasi';

        $donasi = $this->donasiAktif($id);
        $perluTurunkan = $statusSebelum === 'terverifikasi';

        // Tidak ada yang bisa dibatalkan: statusnya sudah bukan hasil
        // verifikasi keuangan, dan tidak ada donasi aktif yang menunggu
        // di-void. Dibalas 200, bukan 404/409 — bagi pemanggil, keadaannya
        // sudah seperti yang diminta.
        if (!$perluTurunkan && !$donasi) {
            return response()->json([
                'id_pendaftaran' => $id,
                'dibatalkan' => false,
                'sudah_dibatalkan' => true,
                'status_bayar' => $statusSebelum,
                'catatan' => 'Pendaftaran ini tidak sedang terverifikasi dan tidak punya '
                    . 'baris donasi aktif. Tidak ada yang diubah.',
            ], 200);
        }

        // --- Penjaga ------------------------------------------------------
        // Baris donasi yang sudah masuk jurnal tidak boleh dibatalkan diam-diam:
        // pembukuannya sudah bergerak, dan pembatalan di sini tidak menariknya
        // kembali. Peserta yang sudah menerima kit juga tidak boleh berubah
        // statusnya tanpa keputusan yang disadari.
        $alasanPaksa = $this->alasanPaksa($pendaftaran, $donasi);

        if ($alasanPaksa !== null && !$paksa) {
            return response()->json([
                'id_pendaftaran' => $id,
                'dibatalkan' => false,
                'butuh_paksa' => true,
                'status_bayar' => $statusSebelum,
                'message' => $alasanPaksa,
            ], 409);
        }

        // --- Langkah 1: catat niatnya --------------------------------------
        // Ditulis SEBELUM perubahan pertama. Kalau prosesnya berhenti di sini
        // karena server mati, baris `proses` inilah yang memberi tahu bahwa
        // ada pembatalan yang belum tuntas.
        $catatan = Pld2026VerifikasiLog::catat([
            'id_pendaftaran' => $id,
            'aksi' => Pld2026VerifikasiLog::AKSI_BATAL,
            'status' => Pld2026VerifikasiLog::STATUS_PROSES,
            'status_sebelum' => $statusSebelum,
            'status_sesudah' => $perluTurunkan ? $tujuan : null,
            'nominal_sebelum' => $donasi ? (int) round((float) $donasi->nominal) : null,
            'donasi_id' => $donasi ? (int) $donasi->id : null,
            'alasan' => $alasan,
            'oleh' => $oleh,
            'sumber' => self::SUMBER,
            'request_id' => $requestId,
        ]);

        // --- Langkah 2: turunkan status ------------------------------------
        $terturunkan = 0;

        if ($perluTurunkan) {
            $terturunkan = Pld2026Pendaftaran::where('id_pendaftaran', $id)
                ->where('status_bayar', 'terverifikasi')
                ->update(['status_bayar' => $tujuan]);

            Log::warning('PLD2026: verifikasi dibatalkan oleh panitia', [
                'id_pendaftaran' => $id,
                'status_dari' => $statusSebelum,
                'status_ke' => $tujuan,
                'baris_diubah' => $terturunkan,
                'alasan' => $alasan,
                'oleh' => $oleh,
            ]);
        }

        // --- Langkah 3: void baris donasinya -------------------------------
        $nominalDivoid = null;
        $divoid = false;

        if ($donasi) {
            $nominalDivoid = (int) round((float) $donasi->nominal);

            try {
                $donasi->status = DaftarDonasi::STATUS_VOID;
                $donasi->is_hapus = 1;
                $donasi->alasan_hapus = 'Batal verifikasi: ' . $alasan;
                $donasi->hapus_by = $oleh;
                $donasi->updateby = self::UPDATEBY;
                $donasi->save();

                $divoid = true;
            } catch (\Throwable $e) {
                // Kompensasi: kembalikan status kalau tadi sempat diturunkan.
                // Syarat `status_bayar = $tujuan` membuat pengembalian ini
                // tidak menimpa perubahan lain yang datang bersamaan.
                if ($terturunkan > 0) {
                    Pld2026Pendaftaran::where('id_pendaftaran', $id)
                        ->where('status_bayar', $tujuan)
                        ->update(['status_bayar' => $statusSebelum]);
                }

                Log::error('PLD2026: gagal membatalkan donasi, status dikembalikan', [
                    'id_pendaftaran' => $id,
                    'status_dikembalikan_ke' => $terturunkan > 0 ? $statusSebelum : null,
                    'error' => $e->getMessage(),
                ]);

                $this->tutupCatatan($catatan, Pld2026VerifikasiLog::STATUS_GAGAL, $e->getMessage(), null);

                // Dibaca ulang, bukan disusun dari dugaan: kalau pengembalian
                // di atas tidak mengubah apa pun (mis. ada permintaan lain yang
                // lebih dulu), yang benar adalah isi barisnya.
                $segar = $pendaftaran->fresh();

                return response()->json([
                    'id_pendaftaran' => $id,
                    'dibatalkan' => false,
                    'status_bayar' => $segar ? $segar->status_bayar : $statusSebelum,
                    'message' => 'Gagal membatalkan baris donasi, sehingga status pendaftaran '
                        . 'dikembalikan seperti semula. Perbaiki penyebabnya lalu kirim ulang '
                        . 'permintaan yang sama.',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        $segar = $pendaftaran->fresh();
        $this->tutupCatatan($catatan, Pld2026VerifikasiLog::STATUS_SELESAI, null, 0);

        return response()->json([
            'id_pendaftaran' => $id,
            'dibatalkan' => true,
            'sudah_dibatalkan' => false,
            'status_sebelum' => $statusSebelum,
            'status_bayar' => $segar ? $segar->status_bayar : $tujuan,
            'status_diturunkan' => $terturunkan > 0,
            'donasi' => [
                'id' => $donasi ? (int) $donasi->id : null,
                'nominal_dibatalkan' => $nominalDivoid,
                'status' => $divoid ? DaftarDonasi::STATUS_VOID : null,
                'diubah' => $divoid,
            ],
            'log_id' => $catatan ? (int) $catatan->id : null,
            'catatan' => 'Verifikasi dibatalkan. Kirim ulang POST /api/pld2026/verifikasi '
                . 'dengan nominal_dibayar yang benar untuk mencatat ulang pembayarannya — '
                . 'baris donasi yang sama akan dipakai kembali, bukan dibuat baru.',
        ], 200);
    }

    /**
     * Baris donasi yang masih dihitung sebagai uang masuk.
     *
     * `is_hapus` ikut diperiksa karena _sdr memakai kolom itu untuk menandai
     * baris yang sudah dihapus; baris seperti itu tidak boleh dianggap aktif
     * hanya karena `status`-nya belum sempat diubah.
     */
    private function donasiAktif(string $id): ?DaftarDonasi
    {
        return DaftarDonasi::where('reference', $id)
            ->where('status', DaftarDonasi::STATUS_PAID)
            ->where(function ($q) {
                $q->whereNull('is_hapus')->orWhere('is_hapus', 0);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Sebab pembatalan ini butuh `paksa: true`, atau null kalau tidak perlu.
     *
     * Dua keadaan yang tidak lazim, dan keduanya butuh keputusan sadar:
     *
     *   - baris donasinya sudah masuk jurnal (`is_jurnal` = 1). Membatalkan di
     *     sini tidak menarik jurnal yang sudah dibuat di _sdr.
     *   - pesertanya sudah menerima kit. Uang yang ditarik kembali setelah kit
     *     berpindah tangan bukan lagi urusan pembukuan saja.
     */
    private function alasanPaksa(Pld2026Pendaftaran $pendaftaran, ?DaftarDonasi $donasi): ?string
    {
        if ($donasi && (int) $donasi->is_jurnal === 1) {
            return 'Baris donasi ini sudah masuk jurnal (is_jurnal = 1). Membatalkannya di sini '
                . 'tidak menarik jurnal yang sudah dibuat. Kirim ulang dengan "paksa": true '
                . 'setelah jurnalnya dibereskan di _sdr.';
        }

        $sudahAmbilKit = DB::connection('mysql_secondary')
            ->table('pl_2026_kit_scan')
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->exists();

        if ($sudahAmbilKit) {
            return 'Peserta sudah menerima kit (ada baris di pl_2026_kit_scan). Kirim ulang '
                . 'dengan "paksa": true bila pembatalannya memang disengaja.';
        }

        return null;
    }

    /**
     * Tutup baris riwayat yang tadi ditulis.
     *
     * Gagal menutup BUKAN kegagalan pembatalan: perubahan datanya sudah
     * selesai. Yang perlu diketahui panitia hanyalah bahwa jejaknya belum
     * lengkap, dan itu masuk ke log Laravel.
     */
    private function tutupCatatan(
        ?Pld2026VerifikasiLog $catatan,
        string $status,
        ?string $galat,
        ?int $nominalSesudah
    ): void {
        if (!$catatan) {
            return;
        }

        try {
            $catatan->status = $status;
            $catatan->nominal_sesudah = $nominalSesudah;
            $catatan->save();
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal menutup riwayat verifikasi', [
                'log_id' => $catatan->id,
                'status' => $status,
                'error' => $e->getMessage(),
                'galat_sebelumnya' => $galat,
            ]);
        }
    }

    private function bayarDiMeja(Pld2026Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->tipe_pendaftaran === 'on_the_spot';
    }

    private function teks($nilai): ?string
    {
        $nilai = trim((string) $nilai);

        return $nilai === '' ? null : $nilai;
    }

    private function benar($nilai): bool
    {
        if (is_bool($nilai)) {
            return $nilai;
        }

        if ($nilai === null) {
            return false;
        }

        return in_array(strtolower((string) $nilai), ['1', 'true', 'on', 'yes'], true);
    }
}
