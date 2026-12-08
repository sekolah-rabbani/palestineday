<?php

namespace App\Http\Controllers;

use App\Models\DaftarDonasi;
use App\Models\Pld2026KolektifBatch;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use App\Services\Pld2026Kolektif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API pendaftaran kolektif Palestine Day 2026.
 *
 *     POST /api/pld2026/kolektif/email            — email batch baru
 *     POST /api/pld2026/kolektif/verifikasi       — verifikasi pembayaran batch
 *     POST /api/pld2026/kolektif/batal-verifikasi — batalkan verifikasi batch
 *
 * Dipanggil project sekolahrabbani, yang MEMILIKI panelnya tetapi tidak bisa
 * mengirim email: server surat dan seluruh template email ada di sini.
 *
 * Pembagian tugasnya sengaja mengikuti pola /api/pld2026/verifikasi yang sudah
 * ada: project sebelah menulis kolom-kolom keputusan panitia (nominal, catatan,
 * pelaku), sedangkan STATUS dan pencatatan donasi ditulis di sini. Kalau
 * keduanya menulis status, panggilan pertama akan terbaca sebagai panggilan
 * ulang dan donasinya tidak pernah tercatat.
 *
 * SEMUA endpoint idempoten: permintaan yang sama boleh dikirim berkali-kali
 * tanpa menggandakan email, donasi, atau perubahan status.
 */
class Pld2026KolektifController extends Controller
{
    /**
     * Batas jumlah peserta yang dirinci di BADAN email.
     *
     * Gmail memotong email di ~102 KB dan menyisipkan "Pesan dipotong". Satu
     * baris peserta di badan email ~400 byte, jadi 600 peserta saja sudah
     * 244 KB — petunjuk bayar dan QRIS yang ada DI BAWAH daftar tidak akan
     * pernah terlihat oleh penerima.
     *
     * Karena itu badan email hanya memuat sekian baris pertama; sisanya
     * disebut jumlahnya dan diarahkan ke lampiran PDF (yang memuat daftar
     * lengkap) serta halaman tiket kolektif.
     *
     * 15 baris dipilih supaya email tetap di bawah ~25 KB bahkan untuk nama
     * terpanjang — jauh dari batas pemotongan mana pun, dan masih cukup untuk
     * memastikan unit melihat bahwa daftarnya benar.
     */
    private const MAKS_BARIS_EMAIL = 15;

    /** @var Pld2026Email */
    private $email;

    /** @var Pld2026Kolektif */
    private $kolektif;

    public function __construct(Pld2026Email $email, Pld2026Kolektif $kolektif)
    {
        $this->email = $email;
        $this->kolektif = $kolektif;
    }

    /**
     * Kirim email pendaftaran kolektif (satu email untuk satu batch).
     *
     *     kode_bayar  wajib   kode batch, mis. 056
     *     sent_by     opsional nama panitia di project sebelah
     *     ulangi      opsional true untuk mengirim ulang
     */
    public function email(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_bayar' => 'required|string|max:3',
            'sent_by' => 'nullable|string|max:100',
            'ulangi' => 'nullable',
            'verifikasi' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data yang dikirim belum lengkap atau tidak sah.',
                'galat' => $validator->errors()->toArray(),
            ], 422);
        }

        $batch = $this->cariBatch($request->input('kode_bayar'));

        if ($batch === null) {
            return response()->json([
                'message' => 'Batch kolektif tidak ditemukan.',
                'kode_bayar' => $request->input('kode_bayar'),
            ], 404);
        }

        // Pengiriman ulang yang eksplisit tetap dikirim walau sudah pernah
        // terkirim; yang dicegah hanya kiriman ganda tak sengaja.
        //
        // `verifikasi=1` memilih template email verifikasi (daftar tiket),
        // bukan email pendaftaran. Panel di project sebelah memakainya untuk
        // mengirim ulang email setelah batch terverifikasi.
        $verifikasi = $this->benar($request->input('verifikasi'));

        $jejak = $verifikasi ? $batch->email_verif_terkirim_at : $batch->email_terkirim_at;

        if ($jejak !== null && !$this->benar($request->input('ulangi'))) {
            return response()->json([
                'message' => 'Email batch ini sudah pernah terkirim.',
                'sudah_terkirim' => true,
                'terkirim_at' => optional($jejak)->toDateTimeString(),
            ]);
        }

        $hasil = $this->kirimEmailBatch($batch, $verifikasi);

        if (!$hasil['terkirim']) {
            // 422, BUKAN 502.
            //
            // 502 berarti "Bad Gateway" — gateway gagal menghubungi server di
            // belakangnya. Di sini servernya justru menjawab dengan benar; yang
            // gagal adalah operasi kirim emailnya. Akibat pemakaian 502:
            //
            //   * project pemanggil menerjemahkannya sebagai "server Palestine
            //     Day mengalami gangguan", sehingga pesan asli yang menjelaskan
            //     sebabnya (mis. SMTP tidak bisa di-resolve) TERTUTUP;
            //   * uptime monitor dan load balancer membaca 502 sebagai server
            //     mati, padahal hidup.
            //
            // 422 = permintaan diterima dan diproses, tetapi tidak bisa
            // diselesaikan. Pemanggil meneruskan `message` apa adanya.
            return response()->json([
                'message' => 'Email gagal dikirim: ' . $hasil['pesan'],
                'terkirim' => false,
            ], 422);
        }

        return response()->json([
            'message' => $verifikasi
                ? 'Email verifikasi kolektif terkirim.'
                : 'Email pendaftaran kolektif terkirim.',
            'terkirim' => true,
            'kode_bayar' => $batch->kode_bayar,
            'penerima' => $batch->email,
            'jumlah_peserta' => $hasil['jumlah'],
        ]);
    }

    /**
     * Verifikasi pembayaran satu batch.
     *
     *     kode_bayar       wajib   kode batch
     *     nominal_dibayar  opsional nominal yang benar-benar diterima
     *     kode_unik        opsional nominal tambahan batch (056 -> 56)
     *     catatan          opsional
     *     sent_by          opsional panitia yang memutuskan
     *     tgl_konfirmasi   opsional
     */
    public function verifikasi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_bayar' => 'required|string|max:3',
            'nominal_dibayar' => 'nullable|numeric|min:0',
            'kode_unik' => 'nullable|integer|min:0|max:999',
            'catatan' => 'nullable|string|max:500',
            'sent_by' => 'nullable|string|max:100',
            'tgl_konfirmasi' => 'nullable|string|max:40',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data yang dikirim belum lengkap atau tidak sah.',
                'galat' => $validator->errors()->toArray(),
            ], 422);
        }

        $batch = $this->cariBatch($request->input('kode_bayar'));

        if ($batch === null) {
            return response()->json([
                'message' => 'Batch kolektif tidak ditemukan.',
                'kode_bayar' => $request->input('kode_bayar'),
            ], 404);
        }

        if ($batch->status === Pld2026KolektifBatch::STATUS_DITOLAK
            || $batch->status === Pld2026KolektifBatch::STATUS_DIBATALKAN) {
            return response()->json([
                'message' => 'Batch ini berstatus ' . $batch->status . ' dan tidak bisa diverifikasi.',
                'status' => $batch->status,
            ], 409);
        }

        $nominal = $request->filled('nominal_dibayar')
            ? (float) $request->input('nominal_dibayar')
            : (float) $batch->total_tagihan;

        // Kurang bayar tidak bisa diserap kode unik di jalur kolektif — tidak
        // ada kode unik per baris di sini. Karena itu nominal di bawah tagihan
        // ditolak, bukan dicatat sebagai kurang bayar: yang perlu dilakukan
        // panitia adalah memeriksa ulang transfernya, bukan menyetujui angka
        // yang tidak sesuai.
        if ($nominal + 0.01 < (float) $batch->total_tagihan) {
            return response()->json([
                'message' => 'Nominal diterima (Rp ' . number_format($nominal, 0, ',', '.')
                    . ') kurang dari total tagihan batch (Rp '
                    . number_format((float) $batch->total_tagihan, 0, ',', '.') . ').',
                'nominal_dibayar' => $nominal,
                'total_tagihan' => (float) $batch->total_tagihan,
            ], 422);
        }

        $sudahTerverifikasi = $batch->status === Pld2026KolektifBatch::STATUS_TERVERIFIKASI;

        if ($sudahTerverifikasi) {
            // Statusnya sudah benar. Pencatatan donasi tetap dilanjutkan:
            // permintaan yang tiba dalam keadaan ini BELUM TENTU donasinya
            // sudah tercatat (mis. panggilan sebelumnya gagal di tengah jalan).
            $donasi = $this->catatDonasi($batch, $nominal, $request);

            // EMAIL VERIFIKASI TETAP HARUS TERKIRIM.
            //
            // Project sekolahrabbani menandai statusnya SENDIRI sebelum
            // memanggil endpoint ini (lihat Pl2026KolektifService::setujui()),
            // sehingga panggilan PERTAMA dari sana selalu tiba dalam keadaan
            // "sudah terverifikasi". Kalau cabang ini langsung pulang tanpa
            // mengirim apa pun, email verifikasi tidak akan pernah keluar sama
            // sekali — bukan cuma pada kiriman ulang.
            //
            // Penjaganya karena itu bukan statusnya, melainkan jejak
            // pengiriman: hanya dikirim bila `email_verif_terkirim_at` masih
            // kosong. Kirim ulang yang disengaja tetap lewat endpoint `email`.
            $email = [
                'terkirim' => false,
                'pesan' => 'Sudah pernah dikirim.',
            ];

            if ($batch->email_verif_terkirim_at === null) {
                $kirim = $this->kirimEmailBatch($batch->fresh(), true);

                $email = [
                    'terkirim' => $kirim['terkirim'],
                    'pesan' => $kirim['pesan'],
                ];
            }

            return response()->json([
                'message' => 'Batch ini sudah terverifikasi.',
                'sudah_terverifikasi' => true,
                'donasi' => $donasi,
                'email' => $email,
            ]);
        }

        $hasil = DB::connection('mysql_secondary')->transaction(function () use ($batch, $nominal, $request) {
            $waktu = $this->waktu($request->input('tgl_konfirmasi')) ?? now();

            // Seluruh peserta batch naik ke terverifikasi. Dibatasi
            // id_kolektif_batch, bukan unit: satu unit boleh punya lebih dari
            // satu batch (mis. 056 dan 057), dan memverifikasi yang satu tidak
            // boleh ikut meloloskan yang lain.
            $terupdate = Pld2026Pendaftaran::query()
                ->where('id_kolektif_batch', $batch->id)
                ->where('status_bayar', '!=', 'terverifikasi')
                ->update([
                    'status_bayar'      => 'terverifikasi',
                    'nominal_dibayar'   => (float) $batch->biaya_per_peserta,
                    'tgl_konfirmasi'    => $waktu,
                    'tgl_real_transaksi' => $waktu,
                    'verifikasi_by'     => $request->input('sent_by') ?: 'panel-kolektif',
                    'updated_at'        => now(),
                ]);

            $batch->forceFill([
                'status' => Pld2026KolektifBatch::STATUS_TERVERIFIKASI,
                'nominal_dibayar' => $nominal,
                'verifikasi_by' => $request->input('sent_by') ?: 'panel-kolektif',
                'verifikasi_at' => $waktu,
                'catatan' => $request->filled('catatan') ? $request->input('catatan') : $batch->catatan,
            ])->save();

            $donasi = $this->catatDonasi($batch, $nominal, $request);

            return ['terupdate' => $terupdate, 'donasi' => $donasi];
        });

        $kirim = $this->kirimEmailBatch($batch->fresh(), true);

        return response()->json([
            'message' => 'Pembayaran kolektif terverifikasi.',
            'kode_bayar' => $batch->kode_bayar,
            'peserta_terupdate' => $hasil['terupdate'],
            'donasi' => $hasil['donasi'],
            'email' => [
                'terkirim' => $kirim['terkirim'],
                'pesan' => $kirim['pesan'],
            ],
        ]);
    }

    /**
     * Batalkan verifikasi satu batch.
     *
     *     kode_bayar  wajib
     *     alasan      wajib
     *     oleh        opsional panitia yang membatalkan
     */
    public function batalVerifikasi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_bayar' => 'required|string|max:3',
            'alasan' => 'required|string|max:255',
            'oleh' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data yang dikirim belum lengkap atau tidak sah.',
                'galat' => $validator->errors()->toArray(),
            ], 422);
        }

        $batch = $this->cariBatch($request->input('kode_bayar'));

        if ($batch === null) {
            return response()->json([
                'message' => 'Batch kolektif tidak ditemukan.',
            ], 404);
        }

        if ($batch->status !== Pld2026KolektifBatch::STATUS_TERVERIFIKASI) {
            // TETAP VOID DONASINYA.
            //
            // Project sekolahrabbani menurunkan statusnya SENDIRI sebelum
            // memanggil endpoint ini, sehingga permintaan pembatalan yang
            // PERTAMA selalu tiba dalam keadaan "belum terverifikasi". Kalau
            // di sini langsung pulang, baris donasi yang sudah PAID tidak
            // pernah di-void — pembukuan tetap menghitung uang yang sudah
            // dibatalkan panitia.
            //
            // Void-nya idempoten: voidDonasi() hanya menyentuh baris yang
            // masih PAID, jadi permintaan berulang tidak mengubah apa pun.
            $divoid = $this->voidDonasi($batch, trim((string) $request->input('alasan')));

            return response()->json([
                'message' => 'Batch ini belum terverifikasi.',
                'sudah_dibatalkan' => true,
                'status' => $batch->status,
                'donasi_divoid' => $divoid,
            ]);
        }

        $alasan = trim((string) $request->input('alasan'));

        $hasil = DB::connection('mysql_secondary')->transaction(function () use ($batch, $alasan, $request) {
            $terupdate = Pld2026Pendaftaran::query()
                ->where('id_kolektif_batch', $batch->id)
                ->where('status_bayar', 'terverifikasi')
                ->update([
                    'status_bayar' => 'menunggu_pembayaran',
                    'updated_at' => now(),
                ]);

            $batch->forceFill([
                'status' => Pld2026KolektifBatch::STATUS_MENUNGGU_PEMBAYARAN,
                'nominal_dibayar' => null,
                'verifikasi_by' => null,
                'verifikasi_at' => null,
                'batal_by' => $request->input('oleh') ?: 'panel-kolektif',
                'batal_at' => now(),
                'alasan_batal' => $alasan,
            ])->save();

            return $terupdate;
        });

        $divoid = $this->voidDonasi($batch, $alasan);

        return response()->json([
            'message' => 'Verifikasi batch dibatalkan.',
            'kode_bayar' => $batch->kode_bayar,
            'peserta_dikembalikan' => $hasil,
            'donasi_divoid' => $divoid,
        ]);
    }

    /* =================================================================
     | Pembantu
     ================================================================= */

    private function cariBatch(?string $kode): ?Pld2026KolektifBatch
    {
        $kode = trim((string) $kode);

        if ($kode === '') {
            return null;
        }

        return Pld2026KolektifBatch::where('kode_bayar', str_pad($kode, 3, '0', STR_PAD_LEFT))->first();
    }

    /**
     * Susun data + kirim satu email batch.
     *
     * @return array{terkirim:bool, pesan:string, jumlah:int}
     */
    private function kirimEmailBatch(Pld2026KolektifBatch $batch, bool $verifikasi): array
    {
        $pendaftaran = Pld2026Pendaftaran::query()
            ->where('id_kolektif_batch', $batch->id)
            ->with('peserta')
            ->orderBy('id_pendaftaran')
            ->get();

        $peserta = $pendaftaran->map(function ($p) {
            return [
                'nama' => (string) optional($p->peserta->first())->nama_lengkap,
                'id_pendaftaran' => (string) $p->id_pendaftaran,
                // Keterangan bagian/departemen — kolom tersendiri di PDF
                // supaya unit bisa melihat asal peserta saat menyerahkan KIT.
                'bagian' => (string) optional($p->peserta->first())->bagian,
                // Tautan gambar tiket peserta ini. Dipakai kolom "Lihat" di
                // PDF daftar tiket — panitia tidak perlu lagi menyuruh unit
                // mencari nomornya sendiri.
                'tautan_tiket' => route('pld2026.tiket.gambar', [
                    'idPendaftaran' => $p->id_pendaftaran,
                    'email' => $p->email,
                ]),
            ];
        })->all();

        $ringkas = [
            'kode_bayar' => (string) $batch->kode_bayar,
            'unit' => (string) $batch->unit,
            'kota' => (string) $batch->kota,
            'email' => (string) $batch->email,
            'no_hp' => (string) $batch->no_hp,
            'jumlah' => count($peserta),
            'total' => (float) $batch->total_tagihan,
            // Dipakai PDF untuk memisahkan biaya pendaftaran dari kode unik
            // pada rincian tagihan.
            'kode_unik' => (int) $batch->kode_unik,
            'nominal_dibayar' => $batch->nominal_dibayar !== null ? (float) $batch->nominal_dibayar : null,
            // Dipakai blok tanda tangan PDF: "Bandung, 10 November 2026".
            // Tanggalnya tanggal batch dibuat, bukan tanggal cetak — berkas
            // yang dicetak ulang bulan depan tetap menyebut tanggal
            // pendaftarannya.
            'tanggal' => optional($batch->created_at)->toDateString(),
        ];

        // BADAN EMAIL HANYA MEMUAT SEBAGIAN, PDF MEMUAT SELURUHNYA.
        //
        // Gmail memotong email di ~102 KB. Dengan 600 peserta, badan email
        // mencapai 244 KB — petunjuk bayar dan QRIS di bawah daftar tidak
        // akan pernah terbaca. Karena itu email memuat 15 baris pertama saja
        // dan menyebut sisanya; daftar lengkap ada di lampiran PDF.
        $untukEmail = array_slice($peserta, 0, self::MAKS_BARIS_EMAIL);

        $terkirim = $verifikasi
            ? $this->email->kolektifTerverifikasi($ringkas, $peserta, null, $untukEmail)
            : $this->email->kolektifBaru($ringkas, $peserta, null, $untukEmail);

        $galat = $terkirim ? null : $this->email->galatTerakhir();

        // Jejak pengiriman dicatat di batch, bukan di baris peserta: satu batch
        // = satu email, dan kolom per baris akan berisi nilai yang sama
        // berulang kali.
        $batch->forceFill($verifikasi
            ? [
                'email_verif_terkirim_at' => $terkirim ? now() : null,
                'email_verif_terakhir_galat' => $galat,
            ]
            : [
                'email_terkirim_at' => $terkirim ? now() : null,
                'email_terakhir_galat' => $galat,
            ])->save();

        if (!$terkirim) {
            Log::error('PLD2026: email kolektif gagal dikirim', [
                'kode_bayar' => $batch->kode_bayar,
                'email' => $batch->email,
                'verifikasi' => $verifikasi,
                'galat' => $galat,
            ]);
        }

        return [
            'terkirim' => $terkirim,
            'pesan' => $terkirim ? '' : (string) ($galat ?: 'Penyebab tidak diketahui.'),
            'jumlah' => count($peserta),
        ];
    }

    /**
     * Catat SATU baris donasi untuk seluruh batch.
     *
     * YANG DICATAT HANYA KODE UNIK + KELEBIHAN BAYAR — bukan seluruh nominal.
     *
     * Aturannya sama dengan jalur pendaftaran online: biaya pendaftaran
     * bukan donasi, sedangkan kode unik memang masuk ke rekening yang sama
     * dan dihitung sebagai donasi. Sebelumnya fungsi ini mencatat seluruh
     * nominal batch, sehingga laporan donasi membengkak sebesar biaya
     * pendaftaran yang sebenarnya bukan sumbangan.
     *
     *     nominal_dibayar 30.056, biaya 30.000, kode unik 56
     *     -> donasi 56
     *
     * Kelebihan bayar ikut dihitung: unit yang mentransfer 30.100 tetap
     * menyumbang 100 di atas kode uniknya.
     *
     * reference-nya diberi awalan `KOL-` supaya tidak mungkin bertabrakan
     * dengan `reference` jalur pendaftaran biasa (yang berisi id_pendaftaran
     * seperti PLD26EXTSUHO202611090001) maupun dengan referensi merchant
     * Tripay. Tabrakan itu berbahaya: pemeriksaan idempoten di bawah akan
     * mengira donasi batch ini sudah tercatat lalu melewatinya.
     *
     * @return array{dilewati:bool, alasan:string, id:?int, nominal:float, rincian:array}
     */
    private function catatDonasi(Pld2026KolektifBatch $batch, float $nominal, Request $request): array
    {
        $ref = 'KOL-' . $batch->kode_bayar;

        // Biaya pendaftaran = total tagihan dikurangi kode unik. Dihitung dari
        // total_tagihan, bukan dari biaya_per_peserta x jumlah: total_tagihan
        // adalah angka yang benar-benar ditagihkan dan sudah mencakup
        // penyesuaian apa pun.
        $kodeUnik = $request->filled('kode_unik')
            ? (int) $request->input('kode_unik')
            : max(0, (int) round((float) $batch->total_tagihan - (float) $batch->biaya_per_peserta * (int) $batch->jumlah_peserta));

        $biaya = max(0.0, (float) $batch->total_tagihan - $kodeUnik);

        $kelebihan = max(0.0, $nominal - (float) $batch->total_tagihan);
        $donasi = $kodeUnik + $kelebihan;

        $rincian = [
            'total_tagihan' => (float) $batch->total_tagihan,
            'biaya_pendaftaran' => $biaya,
            'kode_unik' => $kodeUnik,
            'kelebihan_bayar' => $kelebihan,
            'donasi' => $donasi,
        ];

        if ($donasi <= 0) {
            return ['dilewati' => true, 'alasan' => 'tanpa-nominal', 'id' => null, 'nominal' => 0.0, 'rincian' => $rincian];
        }

        $sudahAda = DaftarDonasi::where('reference', $ref)
            ->where('status', DaftarDonasi::STATUS_PAID)
            ->where(function ($q) {
                $q->whereNull('is_hapus')->orWhere('is_hapus', 0);
            })
            ->first();

        if ($sudahAda) {
            return [
                'dilewati' => true,
                'alasan' => 'sudah-ada',
                'id' => (int) $sudahAda->id,
                'nominal' => (float) $sudahAda->nominal,
                'rincian' => $rincian,
            ];
        }

        // Baris yang pernah di-void DIPAKAI LAGI, bukan ditinggalkan lalu
        // ditambah baris baru: satu batch tetap satu baris donasi, dan
        // riwayat pembatalannya terbaca dari kolomnya sendiri.
        $dibatalkan = DaftarDonasi::where('reference', $ref)
            ->where('status', DaftarDonasi::STATUS_VOID)
            ->orderByDesc('id')
            ->first();

        $waktu = $batch->verifikasi_at ?? now();

        $viaBayar = trim((string) $request->input('via_bayar'));

        switch ($viaBayar) {
            case 'qris':
                $viaBayar = 'TFBSI5';
                break;
            case 'tunai':
                $viaBayar = 'CASH';
                break;
        }

        if ($viaBayar === '') {
            $viaBayar = '-';
        }

        $baris = [
            'nama_lengkap' => 'Kolektif ' . $batch->unit . ' (' . $batch->kode_bayar . ')',
            'no_hp' => (string) $batch->no_hp ?: '-',
            'via_bayar' => $viaBayar,
            // Yang dicatat HANYA donasi (kode unik + kelebihan bayar), bukan
            // nominal batch. Lihat catatan di kepala fungsi ini.
            'nominal' => $donasi,
            'amount_received' => $donasi,
            'tgl_donasi' => $waktu,
            'tgl_konfirmasi' => $waktu,
            'kategori' => '1',
            'id_peruntukan' => '23',
            'doa' => '-',
            'status' => DaftarDonasi::STATUS_PAID,
            'reference' => $ref,
            'tripay_ref' => '-',
            'total_fee' => 0,
            'has_notif' => 1,
            'updateby' => 'api-pld2026-kolektif',
        ];

        if ($dibatalkan) {
            $dibatalkan->fill($baris);
            $dibatalkan->status = DaftarDonasi::STATUS_PAID;
            $dibatalkan->is_hapus = 0;
            $dibatalkan->alasan_hapus = null;
            $dibatalkan->hapus_by = null;
            $dibatalkan->save();

            return ['dilewati' => false, 'alasan' => 'diaktifkan-kembali', 'id' => (int) $dibatalkan->id, 'nominal' => $donasi, 'rincian' => $rincian];
        }

        $baru = DaftarDonasi::create($baris);

        return ['dilewati' => false, 'alasan' => 'dibuat', 'id' => (int) $baru->id, 'nominal' => $donasi, 'rincian' => $rincian];
    }

    /** Void baris donasi batch (tidak dihapus — lihat catatan di batal-verifikasi). */
    private function voidDonasi(Pld2026KolektifBatch $batch, string $alasan): bool
    {
        $ref = 'KOL-' . $batch->kode_bayar;

        $donasi = DaftarDonasi::where('reference', $ref)
            ->where('status', DaftarDonasi::STATUS_PAID)
            ->where(function ($q) {
                $q->whereNull('is_hapus')->orWhere('is_hapus', 0);
            })
            ->first();

        if (!$donasi) {
            return false;
        }

        $donasi->status = DaftarDonasi::STATUS_VOID;
        $donasi->is_hapus = 1;
        $donasi->alasan_hapus = 'Batal verifikasi kolektif: ' . $alasan;
        $donasi->hapus_by = 'api-pld2026-kolektif';
        $donasi->save();

        return true;
    }

    private function waktu($nilai): ?\Illuminate\Support\Carbon
    {
        $nilai = trim((string) $nilai);

        if ($nilai === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($nilai);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function benar($nilai): bool
    {
        return in_array($nilai, [true, 1, '1', 'true', 'ya', 'on'], true);
    }
}
