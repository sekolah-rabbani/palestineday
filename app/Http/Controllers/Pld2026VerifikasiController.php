<?php

namespace App\Http\Controllers;

use App\Models\DaftarDonasi;
use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026VerifikasiLog;
use App\Services\Pld2026Email;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API verifikasi pembayaran Palestine Day 2026.
 *
 *     POST /api/pld2026/verifikasi
 *     Header: X-Pld2026-Token: <rahasia>
 *
 * Dipanggil project lain yang melakukan verifikasi pembayaran dan berbagi
 * database sekolah_db. Project itu bisa memperbarui database sendiri, tetapi
 * TIDAK bisa mengirim email — server surat dan templatenya tinggal di sini.
 *
 * =============================================================================
 * DUA MODE, DIBEDAKAN OLEH `tipe_email`
 * =============================================================================
 * Satu permintaan mengerjakan salah satu dari dua hal, tergantung tipe email
 * yang diminta:
 *
 *   A. MODE VERIFIKASI — tipe_email 'terverifikasi' atau 'terverifikasi-ots'
 *      (juga berlaku kalau tipe_email tidak dikirim sama sekali; itu nilai
 *      bawaannya, dan menjaga pemanggil lama tetap bekerja):
 *
 *        1. menandai pendaftaran sebagai terverifikasi — termasuk menaikkan
 *           baris on-the-spot dari `terverifikasi_ots` ke `terverifikasi`,
 *           yaitu verifikasi ulang oleh panitia keuangan
 *        2. memeriksa uang yang BENAR-BENAR masuk terhadap total pembayarannya.
 *           Kurang bayar yang tidak bisa diserap kode unik tidak dicatat dan
 *           tidak dikirimi email: statusnya diturunkan lagi dan barisnya
 *           ditandai kurang bayar, menunggu keputusan panitia. Lihat
 *           hitungPembayaran() dan tolakKurangBayar().
 *        3. mencatat barisnya di tbl_daftar_donasi — DILEWATI bila angka yang
 *           dihasilkan langkah 2 tidak lebih dari nol. Di _sdr donasi dan kode
 *           unik menjadi satu angka, jadi satu pun yang berisi sudah cukup
 *           untuk dicatat. Lihat catatDonasi().
 *        4. mengirim email pemberitahuan ke pendaftar — KECUALI pendaftaran
 *           on-the-spot, yang emailnya sudah dikirim di meja saat uangnya
 *           diterima. Lihat bayarDiMeja().
 *
 *   B. MODE KIRIM-SAJA — tipe email lain ('pendaftaran', 'pengingat-bayar',
 *      'pengingat-hari-h'), atau jenis apa pun bila `hanya_email` dikirim
 *      bernilai benar:
 *
 *        mengirim email yang diminta saja. Status pendaftaran dan pencatatan
 *        donasi TIDAK disentuh. `hanya_email` ada supaya TIKET (jenis
 *        'terverifikasi') bisa dikirim ulang dari panel admin tanpa
 *        menjalankan mode verifikasi — permintaan kirim ulang tidak boleh
 *        bisa menurunkan status pendaftaran yang sudah lunas.
 *
 * Pembedaannya sengaja tidak diserahkan ke pemanggil lewat parameter terpisah.
 * Kalau ada, project sebelah bisa mengirim pengingat bayar sambil menandai
 * pendaftarannya lunas hanya karena satu field salah isi. Dengan cara ini,
 * satu-satunya hal yang menentukan tercatat atau tidaknya pembayaran adalah
 * TIPE EMAILNYA — dan mengirim pengingat tidak mungkin menandai lunas.
 *
 * Jenis 'akses' DITOLAK. Isinya daftar semua pendaftaran milik satu ALAMAT
 * email, bukan satu baris pendaftaran, jadi ia tidak bisa dibangun dari
 * id_pendaftaran saja — butuh email dan token.
 *
 * URUTANNYA SENGAJA BEGITU, dan bukan sekadar mengikuti alur cerita:
 * penandaan status dikerjakan lewat UPDATE bersyarat, sehingga MySQL sendiri
 * yang memutuskan panggilan mana yang berhak memproses. Dua permintaan
 * bersamaan untuk pendaftaran yang sama tidak bisa sama-sama lolos — yang
 * kalah melihat statusnya sudah berubah, lalu berhenti tanpa mencatat donasi
 * kedua. Kalau pencatatan donasi gagal, statusnya DIKEMBALIKAN seperti semula
 * supaya panggilan ulang bisa mengerjakan seluruhnya dari awal, bukan
 * meninggalkan pendaftaran yang terverifikasi tanpa catatan donasi.
 *
 * DUA DATABASE YANG BERBEDA. pl_2026_pendaftaran ada di sekolah_db
 * (mysql_secondary), sedangkan tbl_daftar_donasi ada di u8…_sdr (mysql).
 * Karena itu keduanya TIDAK BISA dibungkus satu transaksi, dan urutan di atas
 * beserta pengembalian statusnya adalah pengganti transaksi itu.
 *
 * `langkah.email` DI BALASAN BERNILAI TIGA KEADAAN, dan pembacanya perlu
 * membedakannya:
 *
 *     true   email terkirim
 *     false  email dicoba, tetapi gagal
 *     null   email TIDAK PERNAH DICOBA — salah satu dari empat sebab:
 *            pendaftaran on-the-spot (emailnya sudah dikirim di meja),
 *            pendaftaran yang statusnya sudah terverifikasi (tidak dikirim
 *            ulang), permintaan yang berhenti sebelum langkah itu, atau
 *            pembayaran yang kurang sehingga statusnya dibatalkan oleh
 *            tolakKurangBayar() — yang terakhir ini terlihat dari
 *            `dibalikkan: true` di balasannya
 *
 * null bukan kegagalan. Kode yang memeriksanya dengan `if ($langkah['email'])`
 * akan membaca null sebagai gagal; pakailah `=== false` untuk kegagalan
 * sungguhan. Konvensi yang sama dipakai Pld2026OtsController::kirimEmail().
 */
class Pld2026VerifikasiController extends Controller
{
    /**
     * Jenis email yang ditolak walau terdaftar di Pld2026Email::jenis().
     *
     * 'akses' digerakkan oleh alamat email, bukan id_pendaftaran: isinya daftar
     * SEMUA pendaftaran milik satu alamat. Karena API ini menerima
     * id_pendaftaran, jenis itu tidak bisa dibangun dari masukannya.
     */
    private const JENIS_DITOLAK = ['akses'];

    /**
     * Jenis email yang menandakan pembayaran benar-benar diverifikasi.
     *
     * Keduanya — online dan on-the-spot — mencatat donasi. Untuk baris
     * on-the-spot, keduanya kini berperilaku SAMA PERSIS: statusnya dinaikkan
     * dan donasinya dicatat, tetapi emailnya tidak dikirim sama sekali. Jadi
     * pemanggil tidak perlu tahu bedanya, dan tidak ada pilihan yang bisa
     * salah — mana pun yang dikirim, hasilnya sama. Lihat bayarDiMeja().
     */
    private const JENIS_VERIFIKASI = ['terverifikasi', 'terverifikasi-ots'];

    /**
     * Nilai kolom `sumber` untuk baris di pl_2026_notif_ulang_log.
     *
     * 'api', bukan 'api-verifikasi': kolom yang sama juga diisi jalur lain
     * (panel admin, cron), dan pembacanya di project sebelah perlu bisa
     * menyaring "yang datang dari sini" dengan satu kata, bukan dengan nama
     * panjang yang harus dihafal dan gampang salah tulis.
     */
    private const SUMBER = 'api';

    /**
     * Nilai kolom `kanal`.
     *
     * Kolomnya menerima wa dan telegram juga, tetapi jalur ini hanya mengirim
     * email — server surat dan templatenya tinggal di project ini, sedangkan
     * WA dan Telegram dikirim dari tempat lain.
     */
    private const KANAL = 'email';

    /** @var Pld2026Email */
    private $email;

    public function __construct(Pld2026Email $email)
    {
        $this->email = $email;
    }

    /**
     * Terima dan proses satu permintaan.
     */
    public function terima(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_pendaftaran' => 'required|string|max:30',
            // Isinya diperiksa terhadap Pld2026Email::jenis() di bawah, bukan
            // lewat aturan `in:` — supaya daftarnya cuma ada di satu tempat dan
            // jenis yang baru ditambahkan di sana langsung ikut berlaku.
            'tipe_email' => 'nullable|string|max:40',
            // Minta emailnya saja, walau jenisnya jenis verifikasi. Dipakai
            // pengiriman ulang tiket dari panel admin; lihat catatan di
            // terima().
            'hanya_email' => 'nullable',
            'nominal_dibayar' => 'nullable|numeric|min:0',
            'via_bayar' => 'nullable|string|max:100',
            // Diterima dalam bentuk apa pun yang bisa dibaca strtotime, supaya
            // project sebelah tidak perlu tahu format yang kita mau.
            'tgl_konfirmasi' => 'nullable|string|max:40',
            'catatan_bayar' => 'nullable|string|max:500',
            // Siapa di project sebelah yang memicu pengiriman ini. Tidak
            // dipakai untuk apa pun selain kolom dikirim_oleh, supaya saat ada
            // kirim ulang yang tidak dijelaskan, penelusurannya berhenti di
            // orang, bukan di "entah siapa".
            'sent_by' => 'nullable|string|max:100',
            // Penanda permintaan dari project sebelah, supaya satu kejadian
            // bisa dilacak lintas project.
            'request_id' => 'nullable|string|max:100',
        ], [
            'id_pendaftaran.required' => 'id_pendaftaran wajib dikirim.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data yang dikirim belum lengkap atau tidak sah.',
                'galat' => $validator->errors()->toArray(),
            ], 422);
        }

        $id = trim((string) $request->input('id_pendaftaran'));
        $ulangi = $this->benar($request->input('ulangi'));

        // Tidak dikirim = terverifikasi. Pemanggil lama yang belum tahu soal
        // tipe_email karena itu berperilaku persis seperti sebelum field ini ada.
        $jenis = trim((string) $request->input('tipe_email', '')) ?: 'terverifikasi';

        $ditolak = $this->jenisDitolak($jenis);

        if ($ditolak !== null) {
            return response()->json([
                'message' => $ditolak,
                'tipe_email' => $jenis,
                'jenis_yang_ada' => $this->jenisYangBoleh(),
            ], 422);
        }

        $pendaftaran = Pld2026Pendaftaran::with('peserta')
            ->where('id_pendaftaran', $id)
            ->first();

        if (!$pendaftaran) {
            return response()->json([
                'message' => 'Pendaftaran tidak ditemukan.',
                'id_pendaftaran' => $id,
            ], 404);
        }

        if (!$this->jenisVerifikasi($jenis)) {
            return $this->kirimSaja($request, $jenis, $pendaftaran);
        }

        // Jenis VERIFIKASI pun boleh dikirim tanpa menyentuh apa pun, asalkan
        // pemanggil menyatakannya lewat `hanya_email`. Panel admin memakainya
        // untuk mengirim ulang TIKET: isinya sama dengan email verifikasi,
        // tetapi kirim ulang TIDAK BOLEH menurunkan status pendaftaran yang
        // sudah lunas hanya karena nominalnya kebetulan tidak cocok saat
        // diperiksa ulang di sini.
        //
        // Tanpa flag ini, tombol "kirim ulang tiket" di panel admin akan
        // menjalankan seluruh mode verifikasi — termasuk klaim status dan
        // pencatatan donasi — untuk pekerjaan yang sebenarnya hanya mengirim
        // surat.
        if ($this->benar($request->input('hanya_email'))) {
            return $this->kirimSaja($request, $jenis, $pendaftaran);
        }

        // =====================================================================
        // MODE VERIFIKASI
        // =====================================================================

        // Sudah pernah diverifikasi: statusnya tidak perlu diklaim lagi dan
        // emailnya tidak perlu dikirim ulang.
        //
        // TAPI JANGAN PULANG DI SINI. Pencatatan donasi di langkah 2 tetap
        // wajib dijalankan, karena permintaan yang tiba dalam keadaan sudah
        // terverifikasi BELUM TENTU donasinya sudah tercatat. Panel admin
        // berbagi sekolah_db dan menaikkan statusnya sendiri lebih dulu,
        // sehingga panggilan PERTAMA dari sana pun tiba seperti ini — dan
        // dengan `return` di sini, donasinya tidak pernah tercatat sama sekali.
        //
        // Berlaku untuk keduanya: pendaftaran online yang dinaikkan panel, dan
        // pendaftaran on-the-spot yang verifikasi keuangannya menaikkan
        // `terverifikasi_ots` lebih dulu sebelum memanggil endpoint ini.
        //
        // Penjaga penggandaan yang sebenarnya ada DI DALAM catatDonasi():
        // pemeriksaan idempoten `reference = id_pendaftaran`. Jadi melanjutkan
        // alur ini tidak akan menggandakan donasi — lihat catatan lengkapnya di
        // langkah 2.
        $sudahTerverifikasi = $pendaftaran->status_bayar === 'terverifikasi' && !$ulangi;

        // --- Langkah 1: klaim ----------------------------------------------
        // UPDATE bersyarat: hanya satu permintaan yang bisa mengubah baris
        // dari "belum terverifikasi" menjadi "terverifikasi". Yang kalah
        // mendapat 0 baris terpengaruh dan berhenti di bawah.
        $diklaim = false;

        if (!$sudahTerverifikasi && $pendaftaran->status_bayar !== 'terverifikasi') {
            $terklaim = Pld2026Pendaftaran::where('id_pendaftaran', $id)
                ->where('status_bayar', '!=', 'terverifikasi')
                ->update($this->kolomStatus($request));

            if ($terklaim === 0) {
                // Ada permintaan lain yang mendahului, tepat di sela ini.
                return response()->json([
                    'id_pendaftaran' => $id,
                    'baru' => false,
                    'tipe_email' => $jenis,
                    'status_bayar' => 'terverifikasi',
                    'langkah' => [
                        'status' => false,
                        'donasi' => false,
                        'email' => $this->bayarDiMeja($pendaftaran) ? null : false,
                    ],
                    'catatan' => 'Permintaan lain untuk pendaftaran ini sedang diproses. '
                        . 'Tidak ada yang dikerjakan ulang.',
                ]);
            }

            $diklaim = true;
        }

        $sebelum = $pendaftaran->status_bayar;

        // --- Langkah 1b: uang yang masuk menentukan angka donasinya --------
        // Sampai di sini statusnya sudah terklaim terverifikasi. Yang dihitung
        // berikutnya adalah berapa yang BENAR-BENAR masuk, karena angka itulah
        // yang boleh dicatat ke pembukuan — bukan angka yang seharusnya dibayar.
        //
        // Perhitungannya murni, tanpa I/O; lihat hitungPembayaran(). Yang perlu
        // ditindaklanjuti di sini hanya satu hasilnya: kurang bayar yang tidak
        // bisa diserap kode unik.
        $rencana = $this->hitungPembayaran($pendaftaran, $request);

        if ($rencana['is_minus']) {
            return $this->tolakKurangBayar($jenis, $pendaftaran, $sebelum, $rencana);
        }

        // --- Langkah 2: catat donasi ---------------------------------------
        // SELALU dijalankan, tanpa syarat — termasuk pada panggilan ulang dan
        // termasuk saat statusnya tidak diklaim karena sudah terverifikasi.
        //
        // Tidak ada percabangan di sini, dan itu SENGAJA. Dulu cabang
        // "panggilan-ulang" melewatinya dengan alasan donasinya sudah tercatat,
        // dan alasan itu keliru untuk pemanggil yang menandai statusnya sendiri
        // lebih dulu — panel admin melakukan tepat itu, karena ia berbagi
        // sekolah_db, sehingga panggilan PERTAMA dari sana sudah tiba dalam
        // keadaan terverifikasi dan donasinya tidak pernah tercatat sama sekali.
        //
        // Penjaga yang menggantikannya ada di dalam catatDonasi() sendiri:
        // pemeriksaan idempoten `reference = id_pendaftaran`. Panggilan kedua
        // menemukan barisnya dan menjawab 'sudah-ada' tanpa menyisipkan apa pun.
        // Menjalankannya tanpa syarat karena itu tidak menggandakan donasi, dan
        // sebaliknya — melewatinya — adalah satu-satunya cara donasi hilang
        // tanpa jejak.
        try {
            $donasi = $this->catatDonasi($request, $pendaftaran, $rencana);
        } catch (\Throwable $e) {
            // Statusnya dikembalikan seperti semula. Tanpa ini,
            // pendaftarannya tercatat terverifikasi padahal donasinya
            // tidak pernah masuk ke pembukuan — dan panggilan ulang tidak
            // akan memperbaikinya, karena statusnya sudah dianggap selesai.
            Pld2026Pendaftaran::where('id_pendaftaran', $id)
                ->update(['status_bayar' => $sebelum]);

            Log::error('PLD2026: gagal mencatat donasi, status dikembalikan', [
                'id_pendaftaran' => $id,
                'status_dikembalikan_ke' => $sebelum,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'id_pendaftaran' => $id,
                'baru' => false,
                'tipe_email' => $jenis,
                'status_bayar' => $sebelum,
                // null, bukan false: langkah emailnya tidak pernah tercapai,
                // jadi bukan emailnya yang gagal. Yang perlu ditindaklanjuti
                // terbaca dari status HTTP 500 dan `message` di bawah.
                'langkah' => ['status' => false, 'donasi' => false, 'email' => null],
                'message' => 'Gagal mencatat donasi, sehingga status pendaftaran dikembalikan '
                    . 'seperti semula. Perbaiki penyebabnya lalu kirim ulang permintaan yang sama.',
                'error' => $e->getMessage(),
            ], 500);
        }

        // --- Langkah 3: beritahu pendaftar ---------------------------------
        // Kegagalannya TIDAK membatalkan apa pun: statusnya sudah benar dan
        // donasinya sudah tercatat. Yang perlu diketahui panitia hanyalah
        // bahwa emailnya tidak sampai, dan itu terbaca di 'langkah.email'.
        //
        // Untuk pendaftaran on-the-spot langkah ini DILEWATI SEUTUHNYA,
        // berikut catatLog()-nya. Bukan penghematan: tiketnya sudah dikirim
        // Pld2026OtsController::selesai() saat uangnya diterima di meja,
        // sedangkan verifikasi keuangan ini terjadi SETELAH itu. Email 4
        // ("pembayaran terverifikasi") justru memuat tautan bayar — kalimat
        // yang salah untuk uang yang sudah diterima. Lihat bayarDiMeja().
        //
        // Lognya ikut dilewati karena kolom `status`-nya hanya mengenal
        // terkirim dan gagal; menulis baris untuk email yang sengaja tidak
        // dicoba akan memunculkan pekerjaan palsu di daftar kerja panitia.
        $segar = $pendaftaran->fresh(['peserta']);

        // DILEWATI karena dua sebab yang berbeda, dan keduanya bukan kegagalan:
        // pendaftaran on-the-spot (lihat di atas), atau panggilan yang tiba
        // untuk pendaftaran yang statusnya sudah terverifikasi — mengirim ulang
        // surat yang sama kepada orang yang sudah menerimanya bukan memperbaiki
        // apa pun. Yang kedua hanya berlaku selama `ulangi` tidak diminta.
        //
        // null = sengaja tidak dicoba. Dibedakan dari false yang berarti
        // gagal, sama seperti Pld2026OtsController::kirimEmail().
        $terkirim = null;
        $galat = null;

        if (!$sudahTerverifikasi && !$this->bayarDiMeja($segar)) {
            $terkirim = $this->email->kirimJenis($jenis, ['p' => $segar], null);
            $galat = $terkirim ? null : $this->email->galatTerakhir();

            $this->catatLog($request, $id, $jenis, $segar->email, $terkirim, $galat);
            $this->tandaiEmailTerkirim($jenis, $id, $terkirim);
        }

        if ($terkirim === false) {
            Log::warning('PLD2026: verifikasi tersimpan tetapi emailnya gagal terkirim', [
                'id_pendaftaran' => $id,
                'tipe_email' => $jenis,
                'email' => $segar->email,
                'galat' => $galat,
            ]);
        }

        return response()->json([
            'id_pendaftaran' => $id,
            'baru' => $diklaim,
            'tipe_email' => $jenis,

            // Dibaca dari BARISNYA, bukan ditulis 'terverifikasi' sebagai
            // literal. Keduanya sama selama alur ini berjalan normal, tetapi
            // barisnya adalah satu-satunya yang tahu keadaan sebenarnya kalau
            // ada yang mengubahnya di sela — dan balasan yang menyelisihi
            // database lebih buruk daripada balasan yang tidak lengkap.
            'status_bayar' => $segar->status_bayar,

            // --- Angka pembayarannya, dalam rupiah bulat --------------------
            // Dibaca project sebelah untuk menampilkan selisihnya kepada
            // panitia. `selisih` bertanda: negatif berarti kurang bayar.
            // Ketiganya null/kosong pada pendaftaran yang belum punya info
            // nominal sama sekali — lihat hitungPembayaran().
            'total_pembayaran' => $rencana['total'],
            'nominal_dibayar' => $rencana['dibayar'],
            'selisih' => $rencana['selisih'],

            // Selalu 0 di jalur ini: kurang bayar yang sungguhan sudah dipulangkan
            // lebih awal oleh tolakKurangBayar(), jadi baris yang sampai ke sini
            // tidak pernah ditandai. Field-nya tetap ada supaya pembaca di project
            // sebelah bisa memakai satu bentuk untuk kedua balasan.
            'is_minus' => (int) ($segar->is_minus ?? 0),
            'dibalikkan' => false,

            'langkah' => [
                'status' => $diklaim,
                'donasi' => !isset($donasi['dilewati']),
                'email' => $terkirim,
            ],
            'donasi_id' => $donasi['id'] ?? null,

            // Angka yang BENAR-BENAR ada di tbl_daftar_donasi untuk pendaftaran
            // ini — bukan angka yang baru dihitung. Pada panggilan ulang keduanya
            // bisa berbeda: nominal_dibayar-nya sudah diubah panitia sesudah baris
            // donasinya tercatat, dan yang berlaku di pembukuan adalah yang
            // tercatat. null berarti memang tidak ada barisnya.
            'donasi' => $donasi['nominal'] ?? null,

            'ke' => $segar->email,
            'catatan' => $this->catatanAkhir($diklaim, $terkirim, $galat, $donasi, $sudahTerverifikasi),
        ]);
    }

    /* =================================================================
     | Mode kirim-saja
     ================================================================= */

    /**
     * Kirim satu email tanpa menyentuh status maupun donasi.
     *
     * Dipakai untuk jenis di luar JENIS_VERIFIKASI. Bentuk balasannya sengaja
     * SAMA dengan mode verifikasi supaya project sebelah bisa memakai satu
     * pembaca untuk keduanya — yang berbeda hanya isi `langkah`, yang di sini
     * selalu false untuk status dan donasi.
     */
    private function kirimSaja(Request $request, string $jenis, Pld2026Pendaftaran $pendaftaran)
    {
        $id = $pendaftaran->id_pendaftaran;

        $terkirim = $this->email->kirimJenis($jenis, ['p' => $pendaftaran], null);
        $galat = $terkirim ? null : $this->email->galatTerakhir();

        $this->catatLog($request, $id, $jenis, $pendaftaran->email, $terkirim, $galat);

        if (!$terkirim) {
            Log::warning('PLD2026: email gagal terkirim lewat API verifikasi', [
                'id_pendaftaran' => $id,
                'tipe_email' => $jenis,
                'email' => $pendaftaran->email,
                'galat' => $galat,
            ]);
        }

        return response()->json([
            'id_pendaftaran' => $id,
            'baru' => false,
            'tipe_email' => $jenis,
            'status_bayar' => $pendaftaran->status_bayar,
            'langkah' => ['status' => false, 'donasi' => false, 'email' => $terkirim],
            'ke' => $pendaftaran->email,
            'catatan' => $terkirim
                ? ($this->jenisVerifikasi($jenis)
                    ? 'Email terkirim ulang. Status pendaftaran dan pencatatan donasi '
                        . 'tidak disentuh karena permintaannya memang hanya meminta email.'
                    : 'Email terkirim. Status pendaftaran dan pencatatan donasi tidak disentuh, '
                        . 'karena tipe emailnya bukan email verifikasi.')
                : 'Email gagal terkirim. ' . (Pld2026Email::ringkasGalat($galat) ?? ''),
        ]);
    }

    /* =================================================================
     | Riwayat pengiriman
     ================================================================= */

    /**
     * Catat satu percobaan kirim ke pl_2026_notif_ulang_log.
     *
     * Dipanggil untuk SETIAP percobaan, berhasil maupun gagal. Baris yang gagal
     * justru yang paling berguna: ia jadi daftar kerja panitia — pendaftar di
     * baris itu belum menerima suratnya.
     *
     * TIDAK ADA penanda "ini kirim ulang atau bukan" di barisnya, dan itu
     * disengaja: pertanyaan itu terjawab dengan menghitung baris sebelumnya
     * yang (id_pendaftaran, jenis_notif)-nya sama. Hasilnya selalu benar dengan
     * sendirinya, tidak bisa menyimpang dari kenyataan seperti kolom penanda
     * yang bisa lupa diperbarui. Index gabungan
     * (id_pendaftaran, created_at) yang membuat hitungan itu murah.
     *
     * Kegagalan menulis log TIDAK PERNAH menggagalkan permintaan. Verifikasinya
     * sudah tersimpan dan emailnya mungkin sudah terkirim; menolak seluruh
     * permintaan hanya karena catatannya gagal berarti membuang pekerjaan yang
     * sudah berhasil.
     */
    private function catatLog(
        Request $request,
        string $id,
        string $jenis,
        ?string $tujuan,
        bool $terkirim,
        ?string $galat
    ): void {
        try {
            Pld2026NotifUlangLog::create([
                'id_pendaftaran' => $id,
                'jenis_notif' => $jenis,
                'sumber' => self::SUMBER,
                'status' => $terkirim
                    ? Pld2026NotifUlangLog::STATUS_TERKIRIM
                    : Pld2026NotifUlangLog::STATUS_GAGAL,
                'kanal' => self::KANAL,
                'tujuan' => $tujuan,
                'kode_respons' => $this->kodeRespons($galat),
                // Ringkasan berbahasa Indonesia, bukan pesan mentah SMTP:
                // pembacanya panitia, bukan programmer. Pesan aslinya tetap
                // utuh di storage/logs/laravel.log kalau nanti diperlukan.
                'respons_ringkas' => Pld2026Email::ringkasGalat($galat),
                'request_id' => $this->teks($request->input('request_id')),
                'dikirim_oleh' => $this->teks($request->input('sent_by')),
            ]);
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal mencatat riwayat pengiriman email', [
                'id_pendaftaran' => $id,
                'jenis_notif' => $jenis,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Tandai di pl_2026_pendaftaran bahwa email verifikasinya sudah dikirim.
     *
     * pl_2026_pendaftaran punya tiga kolom pelacakan yang menjawab "pendaftar ini
     * sudah dikabari belum": notif_email_at (kapan lewat email), has_notif
     * (pernah dikabari sama sekali), dan ket_notif (keterangannya). Sebelum ini
     * TIDAK ADA satu pun kode PLD2026 yang mengisinya — kolomnya ada, tetapi
     * selalu kosong. Endpoint ini yang mengisinya sekarang.
     *
     * HANYA kalau emailnya benar-benar terkirim. Kalau gagal, kolomnya
     * dibiarkan kosong supaya kirim ulang berikutnya masih terbaca sebagai
     * "belum pernah dikabari" — dan itu memang keadaannya. Riwayat lengkap
     * kegagalannya tetap tersimpan di pl_2026_notif_ulang_log, jadi tidak ada
     * yang hilang; yang dijaga di sini hanya arti kolomnya.
     *
     * HANYA untuk email verifikasi (tiket). Pengingat bayar dan pengingat H-1
     * sengaja tidak menandai apa pun: kolom ini menjawab "tiketnya sudah
     * sampai belum", bukan "pernah dikirimi email apa saja".
     *
     * 'masih kosong' ditegakkan lewat WHERE, bukan lewat membaca lalu menulis.
     * Selisih di antara keduanya cukup untuk membuat dua permintaan bersamaan
     * saling menimpa, dan kolom ini justru dimaksudkan mencatat peristiwa
     * PERTAMA. UPDATE bersyarat membuat MySQL sendiri yang memutuskan, sama
     * seperti klaim status di terima().
     */
    private function tandaiEmailTerkirim(string $jenis, string $id, ?bool $terkirim): void
    {
        // `!== true`, bukan `!$terkirim`: null berarti emailnya sengaja tidak
        // dicoba (pendaftaran on-the-spot), dan itu sama-sama bukan alasan
        // untuk menandai pendaftar sudah dikabari.
        if ($terkirim !== true || !$this->jenisVerifikasi($jenis)) {
            return;
        }

        try {
            // `ket_notif` = 'OK' mengikuti konvensi yang sudah dipakai jalur
            // notifikasi lain di project ini (lihat CallbackManualController),
            // supaya pembaca yang sudah mengenalinya tidak perlu tahu kolom ini
            // datang dari endpoint yang berbeda.
            //
            // Pada pl_2026_pendaftaran tidak ada penulis lain untuk ketiga kolom
            // ini, jadi tidak ada pesan siapa pun yang tertimpa. Kalau nanti
            // panel admin 2026 ikut mengabari lewat WhatsApp, pemeriksaannya
            // perlu dipisah per kanal — ket_notif saat itu bisa sudah berisi
            // pesan galat yang sayang untuk ditimpa.
            Pld2026Pendaftaran::where('id_pendaftaran', $id)
                ->whereNull('notif_email_at')
                ->update([
                    'notif_email_at' => now(),
                    'has_notif' => 1,
                    'ket_notif' => 'OK',
                ]);
        } catch (\Throwable $e) {
            // Sengaja tidak menggagalkan permintaan: emailnya SUDAH terkirim dan
            // statusnya sudah tersimpan. Membalas galat di sini akan membuat
            // pemanggil mengirim ulang, dan pendaftar menerima surat kedua.
            Log::warning('PLD2026: gagal menandai email verifikasi terkirim di pl_2026_pendaftaran', [
                'id_pendaftaran' => $id,
                'jenis_notif' => $jenis,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Tarik kode balasan server surat dari pesan galatnya, atau null.
     *
     * Dua pola saja, keduanya diambil dari bentuk yang benar-benar dikeluarkan
     * Symfony Mailer dan balasan SMTP mentah:
     *
     *   Expected response code 250 but got code "535", with message "535-5.7.8 …"
     *                                                      ^^^^      ^^^
     *
     * Polanya sengaja KETAT. Mencari sekadar "tiga digit berawalan 4 atau 5"
     * akan cocok dengan nomor port 587 di pesan "Unable to connect to
     * tcp://smtp.gmail.com:587" — dan kegagalan koneksi lalu tercatat seolah
     * server suratnya menolak dengan kode 587. Lebih baik null daripada salah:
     * kolom ini bisa dikosongkan, tetapi kode yang keliru menyesatkan orang
     * yang sedang mencari sebabnya.
     */
    private function kodeRespons(?string $galat): ?string
    {
        if ($galat === null || trim($galat) === '') {
            return null;
        }

        $pola = [
            '/\bcode\s*"?\s*([45]\d{2})\b/i',  // …but got code "535", with message…
            '/\b([45]\d{2})-\d\.\d/',          // 535-5.7.8 Username and Password not accepted
        ];

        foreach ($pola as $satu) {
            if (preg_match($satu, $galat, $cocok)) {
                return $cocok[1];
            }
        }

        return null;
    }

    /**
     * Rapikan satu nilai teks dari isi permintaan, atau null kalau kosong.
     *
     * Dipakai untuk kolom jejak (request_id, dikirim_oleh) yang boleh tidak
     * ada. String kosong dan spasi diperlakukan sama dengan tidak dikirim,
     * supaya kolomnya berisi NULL — bukan "" yang tampak seperti terisi saat
     * dibaca dari project sebelah.
     */
    private function teks($nilai): ?string
    {
        $nilai = trim((string) $nilai);

        return $nilai === '' ? null : $nilai;
    }

    /* =================================================================
     | Pemeriksaan jenis email
     ================================================================= */

    /**
     * Nama jenis yang boleh diminta lewat API ini.
     *
     * Diturunkan dari Pld2026Email::jenis() — bukan daftar yang ditulis ulang di
     * sini — supaya jenis baru langsung ikut berlaku dan jenis yang dihapus di
     * sana langsung hilang dari sini.
     */
    private function jenisYangBoleh(): array
    {
        return array_values(array_diff(array_keys(Pld2026Email::jenis()), self::JENIS_DITOLAK));
    }

    /**
     * Pesan penolakan untuk jenis yang tidak boleh, atau null kalau boleh.
     */
    private function jenisDitolak(string $jenis): ?string
    {
        if (in_array($jenis, self::JENIS_DITOLAK, true)) {
            return 'Jenis email ' . $jenis . ' tidak bisa dikirim lewat API ini: isinya daftar '
                . 'semua pendaftaran milik satu alamat email, bukan satu baris pendaftaran, '
                . 'jadi tidak bisa dibangun dari id_pendaftaran saja.';
        }

        if (!array_key_exists($jenis, Pld2026Email::jenis())) {
            return 'Jenis email tidak dikenal.';
        }

        return null;
    }

    /**
     * Apakah jenis ini menandakan pembayaran diverifikasi?
     */
    private function jenisVerifikasi(string $jenis): bool
    {
        return in_array($jenis, self::JENIS_VERIFIKASI, true);
    }

    /**
     * Apakah pendaftaran ini dibayar di tempat, bukan lewat transfer.
     *
     * Dibaca dari BARISNYA, bukan dari parameter permintaan. Itu disengaja:
     * "dibayar di meja" adalah fakta yang sudah tercatat, bukan niat pemanggil
     * yang perlu dikirim ulang tiap permintaan. Akibatnya project sebelah tidak
     * perlu tahu apa-apa soal aturan ini — tidak ada field baru, dan tidak ada
     * urutan rilis yang harus dijaga antara kedua sisi.
     *
     * `tipe_pendaftaran` dipakai, BUKAN `status_bayar`. Statusnya boleh sudah
     * dinaikkan panel admin sebelum permintaan ini tiba — panel berbagi
     * sekolah_db dan memang menandai statusnya sendiri lebih dulu; lihat
     * catatan yang sama di langkah 2 terima(). `tipe_pendaftaran` tidak pernah
     * berubah setelah barisnya dibuat.
     */
    private function bayarDiMeja(Pld2026Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->tipe_pendaftaran === 'on_the_spot';
    }

    /* =================================================================
     | Nominal yang masuk
     ================================================================= */

    /**
     * Hitung angka donasi dari uang yang BENAR-BENAR masuk.
     *
     * Sampai fungsi ini ada, angkanya selalu `nominal_donasi + kode_unik` —
     * berapa pun yang masuk rekening. Pendaftar yang mentransfer 14.000 untuk
     * tagihan 15.050 tetap tercatat berdonasi penuh, dan selisihnya tidak
     * pernah muncul di pembukuan mana pun. Itu salah catat yang senyap.
     *
     * Fungsi ini MURNI: tidak membaca database, tidak menulis apa pun. Seluruh
     * I/O-nya — termasuk keputusan menurunkan status — tinggal di terima().
     *
     * ---------------------------------------------------------------------
     * ATURANNYA
     * ---------------------------------------------------------------------
     * Nominal yang masuk dibandingkan dengan `total_pembayaran`:
     *
     *   lebih/sama  kelebihannya ikut dicatat sebagai donasi. Uang yang masuk
     *               rekening memang sebanyak itu; mencatat lebih sedikit berarti
     *               menyembunyikan uang, dan mencatatnya sebagai kode unik
     *               berarti mengubah penanda pembayaran pendaftar.
     *
     *   kurang      kekurangannya diserap `kode_unik` lebih dulu, karena kode
     *               unik adalah SATU-SATUNYA komponen yang ada di kedua rumus
     *               — tagihan (`total_tanpa_kode_unik + kode_unik`) dan donasi
     *               (`nominal_donasi + kode_unik`) — dan ia pula yang
     *               ditambahkan paling akhir. Pendaftar yang mentransfer
     *               `total_tanpa_kode_unik` persis memang cuma melewatkan ujung
     *               ganjilnya, dan itu kejadian biasa, bukan kecurangan.
     *
     *               Hasilnya nol berarti tidak ada yang tersisa untuk dicatat,
     *               sama seperti pendaftaran yang memang tanpa donasi.
     *
     *   kurang >    TIDAK dicatat sama sekali. Ini bukan lagi soal ujung ganjil
     *   kode_unik   yang terlewat, melainkan uang yang tidak cukup — dan
     *               mencatat donasi dari uang yang tidak masuk adalah mengarang
     *               angka di pembukuan. Barisnya dikembalikan ke panitia lewat
     *               tolakKurangBayar(); lihat di sana.
     *
     * BATASNYA `<=`, BUKAN `<`, dan itu bukan pilihan sembarang: membayar
     * `total_tanpa_kode_unik` menghasilkan selisih TEPAT sebesar kode uniknya,
     * jadi batas itulah garis antara "lupa ujung ganjil" dan "kurang bayar
     * sungguhan". Menggesernya jadi `<` akan membuat setiap pendaftar yang
     * membayar pas tanpa ujung ganjil diturunkan statusnya.
     *
     * @return array{dibayar:?int, total:int, selisih:?int, donasi:?int, is_minus:bool, alasan:?string}
     */
    private function hitungPembayaran(Pld2026Pendaftaran $pendaftaran, Request $request): array
    {
        // Seluruh perbandingan dikerjakan dalam rupiah BULAT. Kolom bertipe
        // decimal:2 dikembalikan Eloquent sebagai string ("14000.00"), dan
        // konversinya harus lewat (float) lebih dulu — Pld2026Uang::nominalRupiah()
        // TIDAK boleh dipakai di sini, karena ia membuang titik sebagai pemisah
        // ribuan sehingga "14000.00" menjadi 1400000.
        $total = (int) round((float) $pendaftaran->total_pembayaran);
        $donasi = (int) round((float) $pendaftaran->nominal_donasi);
        $kode = (int) $pendaftaran->kode_unik;

        $dibayar = $this->nominalDiterima($pendaftaran, $request);

        // Tidak ada info nominal sama sekali: perilakunya SAMA PERSIS seperti
        // sebelum fungsi ini ada. Itu penting bukan cuma untuk pemanggil lama —
        // pendaftaran on-the-spot yang donasinya nol dan tunai juga tidak punya
        // nominal_dibayar, dan barisnya harus tetap tercatat seperti dulu.
        if ($dibayar === null) {
            $sisa = $donasi + $kode;

            return [
                'dibayar' => null,
                'total' => $total,
                'selisih' => null,
                'donasi' => $sisa,
                'is_minus' => false,
                'alasan' => $sisa <= 0 ? 'tanpa-nominal' : null,
            ];
        }

        $selisih = $dibayar - $total;

        if ($selisih >= 0) {
            return [
                'dibayar' => $dibayar,
                'total' => $total,
                'selisih' => $selisih,
                'donasi' => $donasi + $kode + $selisih,
                'is_minus' => false,
                // Kelebihan bayar selalu bernilai lebih dari nol di sini, jadi
                // sebetulnya tidak pernah tersisa nol. Tetap dihitung lewat
                // aturan yang sama supaya tidak ada cabang yang perlu dipercaya
                // terpisah.
                'alasan' => ($donasi + $kode + $selisih) <= 0 ? 'tanpa-nominal' : null,
            ];
        }

        $kurang = -$selisih;

        if ($kurang <= $kode) {
            $sisa = $donasi + ($kode - $kurang);

            return [
                'dibayar' => $dibayar,
                'total' => $total,
                'selisih' => $selisih,
                'donasi' => $sisa,
                'is_minus' => false,
                // Kode uniknya habis terserap DAN donasinya juga nol. Kode
                // uniknya sendiri TIDAK nol di keadaan ini, jadi keterangan
                // "keduanya nol" di catatanAkhir() tidak boleh dipakai.
                'alasan' => $sisa <= 0 ? 'kode-unik-habis' : null,
            ];
        }

        return [
            'dibayar' => $dibayar,
            'total' => $total,
            'selisih' => $selisih,
            'donasi' => null,
            'is_minus' => true,
            'alasan' => 'kurang-bayar',
        ];
    }

    /**
     * Nominal yang benar-benar diterima, atau null kalau tidak ada infonya.
     *
     * DUA SUMBER, dan urutannya disengaja:
     *
     *   1. `nominal_dibayar` di isi permintaan — bila pemanggil mengirimnya.
     *      Nilai inilah yang ditulis ke kolomnya oleh kolomStatus(), jadi
     *      memakai sumber yang sama berarti kolom dan angka donasinya tidak
     *      pernah bisa berbeda.
     *
     *   2. Kolom `nominal_dibayar` di barisnya. Ini sumber yang biasa dipakai:
     *      panel admin berbagi sekolah_db dan menulis kolom itu SENDIRI sebelum
     *      memanggil endpoint ini, jadi nilainya sudah segar saat dibaca di
     *      sini.
     *
     * Nilai yang tidak dikirim, NULL, atau nol dibaca sebagai "tidak ada info"
     * dan bukan sebagai "dibayar nol" — konvensi yang sama dipakai template
     * email terverifikasi saat memilih nominal mana yang ditampilkan. Nol
     * sebagai nominal yang sungguh-sungguh diterima tidak punya arti di jalur
     * ini: tidak ada orang yang datang menyerahkan uang Rp 0.
     */
    private function nominalDiterima(Pld2026Pendaftaran $pendaftaran, Request $request): ?int
    {
        $nilai = $request->filled('nominal_dibayar')
            ? $request->input('nominal_dibayar')
            : $pendaftaran->nominal_dibayar;

        if ($nilai === null) {
            return null;
        }

        $nilai = (int) round((float) $nilai);

        return $nilai > 0 ? $nilai : null;
    }

    /**
     * Batalkan verifikasi karena uangnya kurang dan kode uniknya tidak cukup
     * menyerapnya.
     *
     * Barisnya TIDAK dicatat ke tbl_daftar_donasi dan emailnya TIDAK dikirim.
     * Yang dikerjakan hanya dua: menurunkan status_bayar kembali ke keadaan
     * "belum diverifikasi", dan menandai barisnya supaya panitia bisa
     * menyaringnya dan memutuskan sendiri.
     *
     * ---------------------------------------------------------------------
     * KENAPA MEMBALAS 200, BUKAN 500
     * ---------------------------------------------------------------------
     * Ini BUKAN kegagalan sistem. Endpoint-nya bekerja persis seperti yang
     * dimaksud: permintaannya diterima, diperiksa, dan jawabannya adalah
     * "uangnya belum cukup". Membedakannya dari galat sungguhan penting karena
     * pemanggil di project sebelah menandai kegagalan HTTP sebagai masalah
     * teknis yang perlu dikirim ulang — dan mengirim ulang permintaan ini
     * seratus kali pun hasilnya sama.
     *
     * Karena itu jalurnya TIDAK lewat `throw` seperti kegagalan pencatatan
     * donasi di terima(): blok catch di sana membalas 500.
     *
     * ---------------------------------------------------------------------
     * KENAPA TUJUANNYA DIPETAKAN DARI TIPE, BUKAN DARI STATUS SEBELUMNYA
     * ---------------------------------------------------------------------
     * Pemanggilnya SELALU mengirim `ulangi: true` — panel admin sengaja begitu
     * supaya pencatatannya tetap berjalan untuk baris yang statusnya sudah
     * dinaikkannya sendiri. Akibatnya klaim di terima() sering DILEWATI karena
     * barisnya sudah terverifikasi, dan status "sebelum" yang tersimpan di
     * sana sudah tidak menggambarkan keadaan aslinya.
     *
     * Pemetaan menurut tipe benar di ketiga keadaan yang mungkin: baris online
     * yang baru diklaim, baris on-the-spot yang baru diklaim, dan baris yang
     * sudah terverifikasi sehingga klaimnya dilewati.
     *
     * ---------------------------------------------------------------------
     * `is_minus` TIDAK PERNAH DIKEMBALIKAN KE 0
     * ---------------------------------------------------------------------
     * Tidak di sini, dan tidak juga saat panggilan berikutnya berhasil. Ia
     * catatan fakta bahwa baris itu pernah kurang bayar — bukan daftar kerja.
     * Yang menutup kasusnya adalah keputusan panitia, bukan penghapusan jejak.
     */
    private function tolakKurangBayar(
        string $jenis,
        Pld2026Pendaftaran $pendaftaran,
        ?string $sebelum,
        array $rencana
    ) {
        $id = $pendaftaran->id_pendaftaran;

        $tujuan = $this->bayarDiMeja($pendaftaran)
            ? 'terverifikasi_ots'
            : 'menunggu_verifikasi';

        // UPDATE bersyarat, dan syaratnya yang membuat fungsi ini aman dipanggil
        // berkali-kali: baris yang statusnya sudah turun tidak disentuh lagi,
        // sehingga statusnya tidak hidup-matikan di antara dua permintaan yang
        // datang bersamaan. is_minus-nya sendiri tetap ikut ditulis.
        $diturunkan = Pld2026Pendaftaran::where('id_pendaftaran', $id)
            ->where('status_bayar', 'terverifikasi')
            ->update(['status_bayar' => $tujuan, 'is_minus' => 1]);

        Log::warning('PLD2026: kurang bayar, verifikasi dibatalkan', [
            'id_pendaftaran' => $id,
            'total_pembayaran' => $rencana['total'],
            'nominal_dibayar' => $rencana['dibayar'],
            'selisih' => $rencana['selisih'],
            'status_sebelum_diklaim' => $sebelum,
            'status_dikembalikan_ke' => $tujuan,
            'baris_diubah' => $diturunkan,
        ]);

        // Dibaca ulang, bukan disusun dari $tujuan. Kalau ada permintaan lain
        // yang mendahului menurunkan baris yang sama, `$diturunkan` bernilai 0
        // dan yang benar adalah isi barisnya — bukan dugaan kita.
        $segar = $pendaftaran->fresh();

        return response()->json([
            'id_pendaftaran' => $id,
            'baru' => false,
            'tipe_email' => $jenis,
            'status_bayar' => $segar->status_bayar,

            'total_pembayaran' => $rencana['total'],
            'nominal_dibayar' => $rencana['dibayar'],
            // Negatif. Dikirim apa adanya supaya project sebelah tidak perlu
            // menghitung ulang tandanya, dan bisa mencetaknya apa adanya di
            // pesan panitia.
            'selisih' => $rencana['selisih'],

            'is_minus' => (int) $segar->is_minus,
            'dibalikkan' => true,

            // Tidak ada satu pun langkah yang dikerjakan. `email` bernilai null,
            // BUKAN false: emailnya memang tidak pernah dicoba, jadi bukan
            // emailnya yang gagal. Pembacanya perlu membedakan keduanya —
            // lihat catatan tiga keadaan `langkah.email` di atas kelas ini.
            'langkah' => ['status' => false, 'donasi' => false, 'email' => null],
            'donasi_id' => null,
            'donasi' => null,

            'ke' => $segar->email,
            'catatan' => 'Nominal yang diterima Rp ' . number_format($rencana['dibayar'], 0, ',', '.')
                . ' kurang Rp ' . number_format(-$rencana['selisih'], 0, ',', '.')
                . ' dari total pembayaran Rp ' . number_format($rencana['total'], 0, ',', '.')
                . '. Kekurangannya melebihi kode unik pendaftaran ini (Rp '
                . number_format((int) $pendaftaran->kode_unik, 0, ',', '.')
                . '), sehingga tidak ada donasi yang dicatat, email tidak dikirim, dan '
                . 'status pembayarannya dikembalikan ke "' . $segar->status_bayar
                . '". Baris ini ditandai kurang bayar dan menunggu keputusan panitia.',
        ], 200);
    }

    /**
     * Susun kalimat penutup untuk balasan mode verifikasi.
     *
     * Dipisah supaya `terima()` tidak tenggelam oleh percabangan bersarang di
     * dalam literal balasannya.
     */
    private function catatanAkhir(
        bool $diklaim,
        ?bool $terkirim,
        ?string $galat,
        array $donasi,
        bool $sudahTerverifikasi
    ): ?string {
        // Frasa ini dipakai dua cabang donasi di bawah, dan isinya harus ikut
        // berubah saat emailnya sengaja dilewati. Tanpa ini, balasan untuk
        // pendaftaran on-the-spot akan mengklaim "email terkirim" padahal tidak
        // ada surat yang dikirim.
        //
        // Sebabnya DIBEDAKAN: "sudah terverifikasi" tidak boleh berbunyi
        // seperti "dibayar di meja" — pendaftar online yang statusnya
        // dinaikkan panel akan diberi keterangan yang tidak ada hubungannya
        // dengan dirinya.
        if ($terkirim !== null) {
            $soalEmail = 'email terkirim';
        } elseif ($sudahTerverifikasi) {
            $soalEmail = 'email tidak dikirim ulang karena pendaftarannya sudah terverifikasi';
        } else {
            $soalEmail = 'email sengaja tidak dikirim karena pembayarannya diterima di meja';
        }

        // Keadaan donasi diperiksa LEBIH DULU, sebelum pesan kirim-ulang di
        // bawah. Pada jalur panel admin $diklaim selalu false — panel
        // menandai statusnya sendiri lebih dulu — jadi pesan kirim-ulang
        // akan menutupi keterangan donasi yang justru perlu terbaca.
        //
        // Keduanya juga berlaku untuk email yang SENGAJA DILEWATI, jadi
        // diperiksa sebelum cabang email mana pun.
        // Baris donasi yang sudah ada TIDAK diubah nominalnya di sini, walau
        // hasil perhitungan terbaru berbeda. Yang benar adalah membatalkan
        // verifikasi lebih dulu, baru mengirim ulang — dan pemanggil perlu
        // diberi tahu bahwa angka di pembukuan masih angka yang lama.
        if (!empty($donasi['beda_nominal'])) {
            return 'Status tersimpan dan ' . $soalEmail . '. Baris donasi TIDAK diubah: yang '
                . 'tercatat Rp ' . number_format((float) ($donasi['nominal'] ?? 0), 0, ',', '.')
                . ', sedangkan perhitungan sekarang Rp '
                . number_format((float) ($donasi['nominal_baru'] ?? 0), 0, ',', '.')
                . '. Untuk mengoreksinya, batalkan verifikasi lebih dulu lewat '
                . 'POST /api/pld2026/batal-verifikasi, lalu kirim ulang verifikasi ini.';
        }

        if (($donasi['alasan'] ?? null) === 'tanpa-nominal') {            // Pendaftaran yang donasi DAN kode uniknya sama-sama nol memang
            // tidak punya baris di tbl_daftar_donasi — dilaporkan sebagai
            // keterangan, bukan dibiarkan terbaca sebagai donasi yang gagal
            // tercatat.
            return 'Status tersimpan dan ' . $soalEmail . '. Tidak ada baris donasi yang dibuat '
                . 'karena pendaftaran ini tidak punya donasi maupun kode unik — keduanya nol.';
        }

        if (($donasi['alasan'] ?? null) === 'kode-unik-habis') {
            // Kurang bayarnya terserap habis oleh kode unik, dan donasinya
            // memang nol — jadi hasilnya sama dengan pendaftaran tanpa donasi,
            // tetapi SEBABNYA berbeda dan tidak boleh diterangkan dengan
            // kalimat yang sama: kode unik pendaftaran ini TIDAK nol, ia habis.
            return 'Status tersimpan dan ' . $soalEmail . '. Tidak ada baris donasi yang dibuat '
                . 'karena kekurangan bayarnya menyerap seluruh kode unik pendaftaran ini, '
                . 'sehingga tidak ada yang tersisa untuk dicatat.';
        }

        if (($donasi['alasan'] ?? null) === 'dimatikan') {
            // Hanya tercapai kalau blok penyisipan di catatDonasi() dimatikan
            // lagi. Keadaan itu normal dan TIDAK boleh dilaporkan sebagai
            // kegagalan — tidak ada insert yang gagal.
            return 'Status tersimpan dan ' . $soalEmail . ', tetapi pencatatan donasi sedang '
                . 'dimatikan di kode sehingga belum ada baris yang dibuat di tbl_daftar_donasi.';
        }

        if ($terkirim === null) {
            // Email yang sengaja dilewati bukan kegagalan, dan balasan ini
            // tidak boleh terbaca seperti kegagalan. Cabang ini sengaja
            // diletakkan SEBELUM cabang `false` di bawah supaya keduanya tidak
            // bisa tertukar.
            //
            // Keadaan donasinya ikut disebut, karena pada jalur ini panggilan
            // ulang adalah hal biasa: "barisnya baru dicatat" dan "barisnya
            // sudah ada dari sebelumnya" menuntut tindakan yang berbeda kalau
            // ternyata ada yang perlu ditelusuri.
            $soalDonasi = ($donasi['alasan'] ?? null) === 'sudah-ada'
                ? 'Baris donasi untuk pendaftaran ini sudah ada sebelumnya, jadi tidak dibuat lagi.'
                : 'Status tersimpan dan baris donasi dicatat.';

            if ($sudahTerverifikasi) {
                return $soalDonasi . ' Email tidak dikirim ulang karena pendaftarannya sudah '
                    . 'terverifikasi sebelumnya. Tambahkan "ulangi": true untuk mengirimnya lagi.';
            }

            return $soalDonasi . ' Email sengaja tidak dikirim: pembayarannya diterima di meja, '
                . 'dan tiketnya sudah dikirim saat pendaftaran diselesaikan.';
        }

        if ($terkirim) {
            if (!$diklaim) {
                // Panggilan ulang. Pada jalur panel admin SEMUA panggilan adalah
                // panggilan ulang, karena panel sudah menandai statusnya sebelum
                // permintaan ini tiba. Dua keadaannya berbeda dan tidak boleh
                // disamakan: donasinya baru dicatat oleh panggilan ini, atau
                // memang sudah ada dari sebelumnya.
                if (!isset($donasi['dilewati'])) {
                    return 'Email dikirim ulang. Baris donasi baru dicatat untuk pendaftaran ini.';
                }

                return 'Email dikirim ulang. Donasi sengaja tidak dicatat lagi.';
            }

            return null;
        }

        return 'Status tersimpan, tetapi emailnya gagal terkirim. '
            . (Pld2026Email::ringkasGalat($galat) ?? '')
            . ' Pendaftar perlu diberi tahu manual.';
    }

    /* =================================================================
     | Penyusun data
     ================================================================= */

    /**
     * Kolom pl_2026_pendaftaran yang diubah saat verifikasi.
     *
     * Yang tidak dikirim project sebelah TIDAK diubah — dibiarkan apa adanya,
     * bukan dikosongkan. Dengan begitu pengirimnya tidak perlu tahu seluruh
     * kolom, dan nilai yang sudah ada tidak hilang hanya karena satu field
     * lupa disertakan.
     */
    private function kolomStatus(Request $request): array
    {
        $kolom = ['status_bayar' => 'terverifikasi'];

        if ($request->filled('nominal_dibayar')) {
            $kolom['nominal_dibayar'] = (float) $request->input('nominal_dibayar');
        }

        if ($request->filled('via_bayar')) {
            $kolom['via_bayar'] = trim((string) $request->input('via_bayar'));
        }

        if ($request->filled('catatan_bayar')) {
            $kolom['catatan_bayar'] = trim((string) $request->input('catatan_bayar'));
        }

        $kolom['tgl_konfirmasi'] = $this->waktu($request->input('tgl_konfirmasi')) ?? now();

        return $kolom;
    }

    /**
     * Tulis satu baris ke tbl_daftar_donasi.
     *
     * =========================================================================
     * PENYISIPANNYA AKTIF — `DaftarDonasi::create()` DI BAWAH DIJALANKAN
     * =========================================================================
     * Untuk mematikannya sementara: beri tanda komentar pada blok bertanda
     * "MULAI BLOK PENYISIPAN" sampai "AKHIR BLOK PENYISIPAN" di bawah. Tidak ada
     * hal lain yang perlu diubah — `return` cadangan di bawah blok itu sudah
     * disiapkan untuk keadaan tersebut.
     *
     * Selama dimatikan, fungsi ini mengembalikan 'dilewati' sehingga
     * `langkah.donasi` bernilai false. Itu SENGAJA bukan kegagalan: jalur
     * "gagal mencatat donasi → status dikembalikan" di terima() tidak boleh
     * ikut berjalan, karena tidak ada insert yang gagal.
     *
     * Yang TETAP berjalan walau dimatikan adalah pemeriksaan idempoten di
     * bawah, karena ia hanya membaca. Dengan begitu, begitu penyisipannya
     * dinyalakan, aturan "satu pendaftaran = paling banyak satu baris donasi"
     * sudah aktif sejak detik pertama.
     *
     * Kolom yang TIDAK boleh diubah sembarangan adalah empat kolom wajib berisi
     * di tbl_daftar_donasi: nama_lengkap, via_bayar, nominal, dan no_hp. Semua
     * bertipe NOT NULL tanpa nilai bawaan, jadi barisnya akan ditolak database
     * kalau salah satunya kosong.
     *
     * @param  array  $rencana  hasil hitungPembayaran() untuk pendaftaran ini
     * @return array{id?:int, nominal?:int, dilewati?:bool, alasan?:string}
     */
    private function catatDonasi(Request $request, Pld2026Pendaftaran $pendaftaran, array $rencana): array
    {
        $id = $pendaftaran->id_pendaftaran;

        // --- Penjaga "tidak ada yang perlu dicatat" ------------------------
        // Angka yang dicatat ke _sdr BUKAN lagi nominal_donasi + kode_unik
        // mentah, melainkan hasil hitungPembayaran() — donasi yang disesuaikan
        // dengan uang yang benar-benar masuk. Penjaganya karena itu memeriksa
        // hasil itu, bukan kedua kolomnya.
        //
        // Yang sampai ke sini bernilai nol adalah dua keadaan yang berbeda,
        // dan `alasan`-nya ikut dibedakan karena kalimat penutup di
        // catatanAkhir() menyebut sebabnya kepada panitia:
        //
        //   tanpa-nominal    — pendaftaran yang donasi DAN kode uniknya
        //                      sama-sama nol. Donasi di jalur on-the-spot
        //                      memang OPSIONAL (lihat Pld2026OtsController::
        //                      simpan()), dan pendaftar TUNAI juga kehilangan
        //                      kode uniknya — tunai menolkan kode unik, lihat
        //                      Pld2026OtsController::selesai().
        //
        //   kode-unik-habis  — kode uniknya terserap habis oleh kekurangan
        //                      bayarnya, dan donasinya memang nol. Di sini
        //                      kode uniknya TIDAK nol (mis. 50), jadi kalimat
        //                      lama "keduanya nol" akan salah menerangkan.
        //
        // Menuliskan baris donasi Rp 0 untuk keduanya sama tidak bergunanya:
        // ia tidak bisa dibedakan dari donasi yang gagal tersimpan.
        //
        // PERHATIAN: jangan menyempitkan penjaga ini menjadi "nominal_donasi
        // saja yang nol". Pendaftar QRIS yang tidak berdonasi tetap punya kode
        // unik (ujung unitnya, mis. 50), dan angka itu DONASI di _sdr — barisnya
        // harus tetap tercatat.
        if (($rencana['donasi'] ?? 0) <= 0) {
            Log::info('PLD2026: tidak ada donasi yang perlu dicatat ke tbl_daftar_donasi', [
                'id_pendaftaran' => $id,
                'alasan' => $rencana['alasan'] ?? 'tanpa-nominal',
                'nominal_donasi' => $pendaftaran->nominal_donasi,
                'kode_unik' => $pendaftaran->kode_unik,
                'nominal_dibayar' => $rencana['dibayar'] ?? null,
            ]);

            return ['dilewati' => true, 'alasan' => $rencana['alasan'] ?? 'tanpa-nominal'];
        }

        // --- Penjaga idempoten ---------------------------------------------
        // reference diisi id_pendaftaran, jadi kolom itu yang menjawab "donasi
        // untuk pendaftaran ini sudah pernah tercatat belum". Tidak ada unique
        // key di kolomnya, jadi pemeriksaan ini yang menegakkan aturannya —
        // dan ia hanya bisa dipercaya kalau SEMUA penulis tabel memakai
        // reference yang sama. Jalur Tripay 2025 tidak; ia memakai referensi
        // merchant Tripay, dan itu memang alur yang berbeda.
        //
        // `status` DAN `is_hapus` ikut diperiksa karena baris yang sudah
        // dibatalkan (lihat Pld2026BatalVerifikasiController) sengaja TIDAK
        // dihapus — ia hanya di-void. Tanpa dua syarat itu, baris yang sudah
        // dibatalkan akan tetap dianggap "sudah tercatat", verifikasi ulangnya
        // dilewati, dan angka yang benar tidak pernah masuk ke pembukuan.
        $sudahAda = DaftarDonasi::where('reference', $id)
            ->where('status', DaftarDonasi::STATUS_PAID)
            ->where(function ($q) {
                $q->whereNull('is_hapus')->orWhere('is_hapus', 0);
            })
            ->first();

        if ($sudahAda) {
            $nominalTercatat = (int) round((float) $sudahAda->nominal);
            $nominalBaru = (int) round((float) ($rencana['donasi'] ?? 0));

            Log::info('PLD2026: donasi untuk pendaftaran ini sudah pernah tercatat, dilewati', [
                'id_pendaftaran' => $id,
                'donasi_id' => $sudahAda->id,
                'nominal_tercatat' => $nominalTercatat,
                'nominal_baru' => $nominalBaru,
            ]);

            return [
                'dilewati' => true,
                'alasan' => 'sudah-ada',
                'id' => (int) $sudahAda->id,
                // Angka yang SUDAH ADA di _sdr, bukan yang baru dihitung.
                // Keduanya bisa berbeda — nominal_dibayar-nya bisa sudah diubah
                // panitia sesudah barisnya tercatat — dan yang berlaku di
                // pembukuan adalah yang tercatat.
                'nominal' => $nominalTercatat,
                // Selisih ini TIDAK diperbaiki di sini. Mengubah nominal baris
                // yang sudah PAID tanpa jejak berarti menulis ulang pembukuan
                // secara diam-diam; jalurnya adalah batal-verifikasi lebih dulu,
                // lalu verifikasi ulang. Penandanya dipakai catatanAkhir() untuk
                // mengatakan itu kepada pemanggil.
                'beda_nominal' => $nominalTercatat !== $nominalBaru,
                'nominal_baru' => $nominalBaru,
            ];
        }

        // --- Baris yang pernah dibatalkan -----------------------------------
        // Satu pendaftaran tetap satu baris donasi: baris yang di-void oleh
        // batal-verifikasi DIPAKAI LAGI di bawah, bukan ditinggalkan lalu
        // ditambah baris baru. Kalau dibiarkan, setiap koreksi menambah satu
        // baris mati, dan pertanyaan "berapa sebenarnya donasi pendaftaran ini"
        // hanya bisa dijawab dengan membaca riwayat.
        $dibatalkan = DaftarDonasi::where('reference', $id)
            ->where('status', DaftarDonasi::STATUS_VOID)
            ->orderByDesc('id')
            ->first();

        $pesertaPertama = $pendaftaran->peserta->first();

        // Waktu konfirmasi: yang tercatat di pendaftarannya lebih dipercaya
        // daripada yang dikirim project sebelah, karena baris itu yang jadi
        // acuan panitia. Yang dikirim dipakai kalau pendaftarannya belum punya.
        $dikonfirmasi = $pendaftaran->konfirmasi_bayar_at
            ?? $pendaftaran->tgl_konfirmasi
            ?? $this->waktu($request->input('tgl_konfirmasi'))
            ?? now();

        // Donasi dan kode unik DISATUKAN di sini, dan itu memang aturan
        // pemetaannya — bukan pembulatan atau kemalasan.
        //
        // Di sekolah_db keduanya sengaja terpisah: `nominal_donasi` adalah
        // pilihan pendaftar, sedangkan `kode_unik` ditentukan server sebagai
        // penanda pembayaran (lihat Pld2026KodeUnik). Pemisahan itu berguna di
        // sana — laporan, kunci unik harian, dan halaman pembayaran membacanya
        // satu per satu.
        //
        // Di _sdr pemisahan itu tidak ada artinya lagi: yang dicatat cuma
        // "berapa yang masuk sebagai donasi", dan uang kode unik juga masuk ke
        // rekening yang sama. Jadi keduanya menjadi satu angka di sini.
        //
        // Konsekuensinya disadari: pendaftar yang tidak berdonasi tetapi
        // membayar QRIS tetap punya donasi sebesar kode uniknya (mis. Rp 50),
        // dan itulah sebabnya penjaga di atas memeriksa jumlahnya, bukan
        // nominal_donasi-nya saja — baris seperti itu justru harus tetap
        // tercatat.
        //
        // Angkanya datang dari hitungPembayaran(), BUKAN dari kedua kolom itu
        // langsung. Bedanya persis satu hal: uang yang benar-benar masuk.
        // Pendaftar yang membayar lebih menyumbang kelebihannya, yang kurang
        // sedikit kehilangan sebagian kode uniknya, dan yang kurang banyak
        // tidak sampai ke sini sama sekali — lihat tolakKurangBayar().
        $donasiSdr = $rencana['donasi'];

        // via_bayar di tbl_daftar_donasi memakai kosakata yang BERBEDA dari
        // pl_2026_pendaftaran. Di sana isinya cara bayar pendaftar ('qris' /
        // 'tunai'), di sini isinya kode akun penerima yang dipakai pembukuan
        // _sdr ('TFBSI5', 'CASH', 'TFMDR2', ...). Jadi nilainya DITERJEMAHKAN,
        // bukan disalin mentah — menyalin 'qris' apa adanya menghasilkan baris
        // yang tidak bisa dijumlahkan laporan mana pun di sana.
        //
        // Sumbernya tetap dua dan urutannya tidak berubah: kiriman project
        // sebelah menang, kolom pendaftaran jadi cadangannya.
        $viaBayar = $request->filled('via_bayar')
            ? trim((string) $request->input('via_bayar'))
            : trim((string) $pendaftaran->via_bayar);

        switch ($viaBayar) {
            case 'qris':
                $viaBayar = 'TFBSI5';
                break;

            case 'tunai':
                $viaBayar = 'CASH';
                break;
        }

        // Kolomnya NOT NULL tanpa nilai bawaan, jadi baris kosong tetap
        // ditolak database kalau tidak ditambal.
        if ($viaBayar === '') {
            $viaBayar = '-';
        }

        $baris = [
            // --- Kolom wajib: tidak boleh kosong ---------------------------
            'nama_lengkap' => trim((string) optional($pesertaPertama)->nama_lengkap)
                ?: (string) $pendaftaran->email,
            'no_hp' => (string) $pendaftaran->no_kontak,
            'via_bayar' => $viaBayar,

            // Nominal dan amount_received SAMA, dan keduanya $donasiSdr —
            // donasi ditambah kode unik, disesuaikan dengan uang yang
            // benar-benar masuk. Lihat penyusunannya di atas.
            //
            // Kesamaannya bukan kebetulan, melainkan invarian tabel ini yang
            // datang dari Tripay:
            //
            //     nominal (yang dibayar) = amount_received (yang diterima)
            //                            + total_fee (biaya admin)
            //
            // Lihat TripayCallbackController: `$total_bayar = $amountReceived
            // + $totalFee`. Karena `total_fee` di baris ini selalu 0 — tidak ada
            // gerbang pembayaran yang memotong apa pun di jalur ini — kedua
            // kolomnya WAJIB berisi angka yang sama. Baris yang menyelisihi itu
            // (nominal 100.050, amount_received 100.000, total_fee 0) terbaca
            // sebagai "ada Rp 50 dipotong biaya admin" padahal tidak ada.
            'nominal' => $donasiSdr,
            'amount_received' => $donasiSdr,

            // --- Nilai pembukuan -------------------------------------------
            'tgl_donasi' => $pendaftaran->tgl_real_transaksi ?? $dikonfirmasi,
            'tgl_konfirmasi' => $dikonfirmasi,
            'kategori' => '1',
            'id_peruntukan' => '23',
            'doa' => '-',
            'status' => 'PAID',

            // --- Rujukan ----------------------------------------------------
            // reference = id_pendaftaran sekaligus kunci idempoten di atas.
            'reference' => $id,
            'tripay_ref' => '-',
            'total_fee' => 0,

            'has_notif' => 1,

            // CATATAN: `is_manual` TIDAK ADA di DaftarDonasi::$fillable, jadi
            // nilai ini dibuang diam-diam oleh mass assignment — sama seperti
            // di TripayCallbackController dan di versi sebelumnya berkas ini.
            // Belum diperbaiki karena keputusannya (tambah ke $fillable,
            // pakai forceFill, atau andalkan nilai bawaan kolom) belum diambil.
            'is_manual' => 0,

            // Dipertahankan dari versi sebelumnya walau tidak ada di sketsa
            // terbaru: kolom ini mencatat SIAPA yang menulis barisnya, dan itu
            // satu-satunya jejak bahwa barisnya datang dari API, bukan diketik
            // panitia.
            'updateby' => 'api-pld2026',
        ];

        // ---------------------------------------------------------------------
        // >>> MULAI BLOK PENYISIPAN — AKTIF <<<
        //
        // Untuk mematikannya sementara, beri tanda komentar pada baris-baris
        // di bawah sampai penanda AKHIR. `return` cadangan sesudah blok ini
        // akan mengambil alih dan mengembalikan 'dilewati' — perilaku yang
        // sudah ditangani catatanAkhir() dan langkah.donasi.
        // ---------------------------------------------------------------------

        // Baris yang pernah dibatalkan DIPAKAI LAGI, bukan dibuat baru. Semua
        // kolom diisi ulang dari $baris — termasuk nominal hasil perhitungan
        // terbaru — lalu penanda void-nya dicabut.
        if ($dibatalkan) {
            $nominalSebelum = (int) round((float) $dibatalkan->nominal);

            $dibatalkan->fill($baris);
            $dibatalkan->status = 'PAID';
            $dibatalkan->is_hapus = 0;
            $dibatalkan->alasan_hapus = null;
            $dibatalkan->hapus_by = null;
            $dibatalkan->updateby = 'api-pld2026';
            $dibatalkan->save();

            Log::info('PLD2026: baris donasi yang pernah dibatalkan diaktifkan kembali', [
                'id_pendaftaran' => $id,
                'donasi_id' => $dibatalkan->id,
                'nominal' => $baris['nominal'],
            ]);

            Pld2026VerifikasiLog::catat([
                'id_pendaftaran' => $id,
                'aksi' => Pld2026VerifikasiLog::AKSI_KOREKSI,
                'status' => Pld2026VerifikasiLog::STATUS_SELESAI,
                'status_sebelum' => $pendaftaran->status_bayar,
                'status_sesudah' => 'terverifikasi',
                'nominal_sebelum' => $nominalSebelum,
                'nominal_sesudah' => (int) round((float) $donasiSdr),
                'donasi_id' => (int) $dibatalkan->id,
                'alasan' => 'verifikasi ulang memakai kembali baris donasi yang pernah dibatalkan',
                'oleh' => 'api',
                'request_id' => $this->teks($request->input('request_id')),
            ]);

            return [
                'id' => (int) $dibatalkan->id,
                'nominal' => (int) round((float) $donasiSdr),
                'diaktifkan_ulang' => true,
            ];
        }

        $donasi = DaftarDonasi::create($baris);

        Log::info('PLD2026: donasi tercatat dari API verifikasi', [
            'id_pendaftaran' => $id,
            'donasi_id' => $donasi->id,
            'nominal' => $baris['nominal'],
        ]);

        Pld2026VerifikasiLog::catat([
            'id_pendaftaran' => $id,
            'aksi' => Pld2026VerifikasiLog::AKSI_VERIFIKASI,
            'status' => Pld2026VerifikasiLog::STATUS_SELESAI,
            'status_sebelum' => $pendaftaran->status_bayar,
            'status_sesudah' => 'terverifikasi',
            'nominal_sesudah' => (int) round((float) $donasiSdr),
            'donasi_id' => (int) $donasi->id,
            'oleh' => 'api',
            'request_id' => $this->teks($request->input('request_id')),
        ]);

        return ['id' => (int) $donasi->id, 'nominal' => (int) round((float) $donasiSdr)];

        // ---------------------------------------------------------------------
        // >>> AKHIR BLOK PENYISIPAN <<<
        // ---------------------------------------------------------------------

        // Tidak tercapai selama blok di atas aktif. Dibiarkan dengan sengaja:
        // inilah yang membuat bloknya bisa dimatikan lagi tanpa mengubah apa
        // pun selain menambah tanda komentar.
        return ['dilewati' => true, 'alasan' => 'dimatikan'];
    }

    /**
     * Baca tanggal dari string apa pun, atau null kalau tidak terbaca.
     *
     * Sengaja tidak menolak permintaan hanya karena tanggalnya tidak bisa
     * dibaca: statusnya lebih penting daripada tanggalnya, dan waktu sekarang
     * adalah dugaan yang lebih berguna daripada menggagalkan seluruh
     * verifikasi. Yang tidak terbaca tetap dicatat ke log supaya ketahuan.
     */
    private function waktu($nilai): ?\Illuminate\Support\Carbon
    {
        $nilai = trim((string) $nilai);

        if ($nilai === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($nilai);
        } catch (\Throwable $e) {
            Log::warning('PLD2026: tgl_konfirmasi dari API tidak bisa dibaca, dipakai waktu sekarang', [
                'nilai' => $nilai,
            ]);

            return null;
        }
    }

    /**
     * Baca penanda boolean dari isi permintaan.
     *
     * Menerima boolean sungguhan (isi JSON) maupun teks, karena project
     * sebelah bisa mengirim keduanya.
     */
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
