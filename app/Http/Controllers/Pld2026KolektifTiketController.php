<?php

namespace App\Http\Controllers;

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use App\Services\Pld2026Kolektif;
use App\Services\Pld2026KolektifOtp;
use App\Services\Pld2026QrCode;
use App\Services\Pld2026Zip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Halaman akses tiket pendaftaran kolektif — "seperti Google Drive".
 *
 *     GET  /kolektif                     form email unit
 *     POST /kolektif                     kirim kode OTP
 *     GET  /kolektif/kode                form kode OTP
 *     POST /kolektif/kode                periksa kode -> sesi
 *     GET  /kolektif/tiket               daftar tiket (butuh sesi)
 *     GET  /kolektif/tiket/{id}/unduh    unduh satu tiket PNG
 *     GET  /kolektif/zip                 unduh semua tiket dalam satu ZIP
 *     POST /kolektif/keluar              hapus sesi
 *
 * Hanya peserta berstatus `terverifikasi` yang tampil: tiket memang baru
 * dibuat setelah verifikasi, jadi menampilkan yang lain hanya menghasilkan
 * baris yang tombol unduhnya tidak berfungsi.
 *
 * Halaman /akses/{token} yang lama TIDAK disentuh — ia tetap melayani
 * pendaftar perorangan.
 */
class Pld2026KolektifTiketController extends Controller
{
    /** Jumlah tiket yang disiapkan per permintaan pada unduhan ZIP bertahap. */
    private const ZIP_PER_PERMINTAAN = 10;

    /** @var Pld2026Kolektif */
    private $kolektif;

    /** @var Pld2026KolektifOtp */
    private $otp;

    /** @var Pld2026Email */
    private $email;

    /** @var Pld2026QrCode */
    private $qr;

    public function __construct(
        Pld2026Kolektif $kolektif,
        Pld2026KolektifOtp $otp,
        Pld2026Email $email,
        Pld2026QrCode $qr
    ) {
        $this->kolektif = $kolektif;
        $this->otp = $otp;
        $this->email = $email;
        $this->qr = $qr;
    }

    /** Form email unit. */
    public function index(Request $request)
    {
        if ($this->emailSesi($request) !== null) {
            return redirect()->route('pld2026.kolektif.tiket');
        }

        return view('pld2026.kolektif-masuk', [
            'tabelSiap' => $this->kolektif->tabelSiap(),
        ]);
    }

    /** Kirim kode OTP ke email unit. */
    public function kirimKode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:150',
        ], [
            'email.required' => 'Email unit wajib diisi.',
            'email.email' => 'Format email tidak sah.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $email = strtolower(trim((string) $request->input('email')));

        // Email di luar batch kolektif ditolak dengan pesan yang SAMA dengan
        // email yang terdaftar. Membedakan keduanya berarti memberi tahu
        // pengunjung mana alamat yang punya data di sistem ini.
        if (!$this->kolektif->emailTerdaftar($email)) {
            return back()
                ->withInput()
                ->with('galat', 'Email tersebut tidak terdaftar sebagai email unit pendaftaran kolektif.');
        }

        $hasil = $this->otp->mintaKode($email);

        if (!$hasil['dikirim']) {
            return back()->withInput()->with('galat', $hasil['pesan']);
        }

        $terkirim = $this->email->kolektifOtp(
            $email,
            $hasil['kode'],
            Pld2026KolektifOtp::MASA_BERLAKU_MENIT
        );

        if (!$terkirim) {
            Log::error('PLD2026: email OTP kolektif gagal dikirim', [
                'email' => $email,
                'galat' => $this->email->galatTerakhir(),
            ]);

            return back()->withInput()->with(
                'galat',
                'Kode gagal dikirim ke email tersebut. Coba lagi beberapa saat lagi, '
                . 'atau hubungi panitia bila terus berulang.'
            );
        }

        $request->session()->put('pld2026_kolektif_email', $email);

        return redirect()
            ->route('pld2026.kolektif.kode')
            ->with('sukses', 'Kode akses sudah dikirim ke ' . $email . '.');
    }

    /** Form kode OTP. */
    public function formKode(Request $request)
    {
        $email = (string) $request->session()->get('pld2026_kolektif_email', '');

        if ($email === '') {
            return redirect()->route('pld2026.kolektif.index');
        }

        return view('pld2026.kolektif-kode', [
            'email' => $email,
        ]);
    }

    /** Periksa kode OTP, lalu buat sesi. */
    public function periksaKode(Request $request)
    {
        $email = (string) $request->session()->get('pld2026_kolektif_email', '');

        if ($email === '') {
            return redirect()->route('pld2026.kolektif.index');
        }

        $validator = Validator::make($request->all(), [
            'kode' => 'required|string|max:10',
        ], [
            'kode.required' => 'Kode akses wajib diisi.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $hasil = $this->otp->periksa($email, (string) $request->input('kode'));

        if (!$hasil['ok']) {
            return back()->with('galat', $hasil['pesan']);
        }

        $token = $this->otp->buatSesi($email);

        $request->session()->forget('pld2026_kolektif_email');

        // Cookie bertanda tangan HttpOnly: token sesi tidak bisa dibaca
        // JavaScript, dan masa berlakunya mengikuti SESI_HARI.
        return redirect()
            ->route('pld2026.kolektif.tiket')
            ->withCookie(cookie(
                Pld2026KolektifOtp::NAMA_COOKIE,
                $token,
                Pld2026KolektifOtp::SESI_HARI * 24 * 60,
                null,
                null,
                $request->isSecure(),
                true,   // httpOnly
                false,
                'lax'
            ));
    }

    /** Daftar tiket milik email yang sedang login. */
    public function tiket(Request $request)
    {
        $email = $this->emailSesi($request);

        if ($email === null) {
            return redirect()->route('pld2026.kolektif.index');
        }

        $cari = trim((string) $request->query('cari', ''));
        $bagian = trim((string) $request->query('bagian', ''));

        $daftar = $this->kolektif->pesertaTerverifikasi($email, $cari, $bagian);

        // Nama peserta + bagian ditempelkan ke tiap baris di sini, bukan
        // dihitung di view: view perlu menampilkannya dua kali (daftar & nama
        // berkas), dan memanggil accessor berulang kali berarti query berulang.
        $daftar->each(function ($pendaftaran) {
            $pendaftaran->nama_tampil = $this->kolektif->namaPeserta($pendaftaran);
            $pendaftaran->bagian_tampil = trim((string) optional($pendaftaran->peserta->first())->bagian);
        });

        $ringkas = $this->kolektif->ringkasan($email);

        return view('pld2026.kolektif-tiket', [
            'email' => $email,
            'daftar' => $daftar,
            'ringkas' => $ringkas,
            'cari' => $cari,
            'bagian' => $bagian,
            'daftarBagian' => $this->kolektif->daftarBagian($email),
        ]);
    }

    /** Unduh satu tiket PNG. */
    public function unduhTiket(Request $request, string $idPendaftaran)
    {
        $email = $this->emailSesi($request);

        if ($email === null) {
            return redirect()->route('pld2026.kolektif.index');
        }

        $pendaftaran = $this->kolektif->milikEmail($idPendaftaran, $email);

        if ($pendaftaran === null) {
            abort(404, 'Tiket tidak ditemukan untuk email ini.');
        }

        $png = $this->qr->png($pendaftaran);

        if ($png === null) {
            abort(503, 'Gambar tiket sedang tidak bisa dibuat. Hubungi panitia.');
        }

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'
                . $this->kolektif->namaBerkasTiket($pendaftaran) . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /** Unduh semua tiket sebagai satu ZIP. */
    public function unduhZip(Request $request)
    {
        $email = $this->emailSesi($request);

        if ($email === null) {
            return redirect()->route('pld2026.kolektif.index');
        }

        $daftar = $this->kolektif->pesertaTerverifikasi($email);

        if ($daftar->isEmpty()) {
            return redirect()
                ->route('pld2026.kolektif.tiket')
                ->with('galat', 'Belum ada tiket yang bisa diunduh.');
        }

        // ZIP DITULIS LANGSUNG KE BERKAS, bukan ditampung di memori.
        //
        // Satu tiket PNG sekitar 400 KB. Batch 600 peserta berarti ~250 MB
        // isi arsip — di atas batas memori PHP (512 MB) begitu ditambah
        // ~160 MB yang dipakai pembuatan tiketnya. Uji beban membuktikannya:
        // versi yang menampung isi di memori mati pada tiket ke-500 dengan
        // "Allowed memory size exhausted". Dengan penulisan bertahap, yang
        // ada di memori hanya satu tiket pada satu waktu.
        $sementara = tempnam(sys_get_temp_dir(), 'pld2026-zip-');

        if ($sementara === false) {
            return redirect()
                ->route('pld2026.kolektif.tiket')
                ->with('galat', 'Berkas sementara tidak bisa dibuat. Hubungi panitia.');
        }

        $pegangan = fopen($sementara, 'wb');

        if ($pegangan === false) {
            @unlink($sementara);

            return redirect()
                ->route('pld2026.kolektif.tiket')
                ->with('galat', 'Berkas ZIP tidak bisa ditulis. Hubungi panitia.');
        }

        $zip = new Pld2026Zip($pegangan);
        $gagal = 0;

        try {
            foreach ($daftar as $pendaftaran) {
                // Tiket yang SUDAH ada di disk dibaca langsung (2 ms), bukan
                // digambar ulang (421 ms). Tanpa ini, ZIP 600 tiket butuh
                // ~4 menit; dengan ini tinggal hitungan detik.
                //
                // pastikanAda() hanya menggambar bila berkasnya belum ada —
                // jadi batch yang tiketnya sudah pernah dibuka pendaftar
                // nyaris tidak memakai CPU sama sekali.
                $png = $this->bacaTiket($pendaftaran);

                if ($png === null) {
                    $gagal++;
                    continue;
                }

                $nama = $this->kolektif->namaPeserta($pendaftaran);
                $berkas = $this->kolektif->namaBerkasTiket($pendaftaran);

                $zip->tambah('tiket/' . $berkas, $png);

                // Dilepas segera: tanpa ini, memori menumpuk sebesar seluruh
                // tiket yang sudah diproses.
                unset($png);
            }

            $kosong = $zip->kosong();

            $zip->selesaikan();
            fclose($pegangan);
            $pegangan = null;

            if ($kosong) {
                @unlink($sementara);

                return redirect()
                    ->route('pld2026.kolektif.tiket')
                    ->with('galat', 'Tiket gagal disiapkan. Coba lagi beberapa saat lagi.');
            }
        } catch (\Throwable $e) {
            if (is_resource($pegangan)) {
                fclose($pegangan);
            }

            @unlink($sementara);

            Log::error('PLD2026: gagal menyiapkan ZIP tiket kolektif', [
                'email' => $email,
                'jumlah' => $daftar->count(),
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('pld2026.kolektif.tiket')
                ->with('galat', 'ZIP gagal disiapkan. Coba lagi beberapa saat lagi.');
        }

        $namaZip = 'tiket-kolektif-' . preg_replace('/[^a-z0-9]+/', '-', $email) . '.zip';

        // deleteFileAfterSend: berkas sementaranya dihapus otomatis setelah
        // selesai dikirim, jadi tidak ada sisa di disk.
        return response()->download($sementara, $namaZip, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    /** Keluar: hapus sesi di database dan cookie-nya. */
    public function keluar(Request $request)
    {
        $this->otp->hapusSesi($request->cookie(Pld2026KolektifOtp::NAMA_COOKIE));

        return redirect()
            ->route('pld2026.kolektif.index')
            ->withoutCookie(Pld2026KolektifOtp::NAMA_COOKIE);
    }

    /**
     * Siapkan ZIP bertahap — dipanggil berulang oleh peramban.
     *
     *     POST /kolektif/zip/mulai   -> membuat berkas, mengembalikan token
     *     POST /kolektif/zip/lanjut  -> menambah sekelompok tiket, mengembalikan sisa
     *     GET  /kolektif/zip/unduh/{token} -> mengirim berkasnya
     *
     * KENAPA BERTAHAP: satu tiket butuh ~421 ms untuk digambar, jadi 600
     * tiket ~4 menit. Itu melewati batas waktu gateway (umumnya 30-60 detik),
     * dan pengunjung melihat halaman error padahal prosesnya masih berjalan.
     * Dengan memecahnya, tiap permintaan selesai dalam hitungan detik dan
     * bilah kemajuan bisa ditampilkan.
     *
     * Pola ini sama dengan pengiriman email bertahap di project sekolahrabbani
     * (lihat emailPendaftaranAntrean): satu permintaan mengerjakan sedikit,
     * peramban yang mengulanginya.
     */
    public function zipMulai(Request $request)
    {
        $email = $this->emailSesi($request);

        if ($email === null) {
            return response()->json(['message' => 'Sesi tidak berlaku.'], 401);
        }

        $daftar = $this->kolektif->pesertaTerverifikasi($email);

        if ($daftar->isEmpty()) {
            return response()->json(['message' => 'Belum ada tiket yang bisa diunduh.'], 404);
        }

        $token = bin2hex(random_bytes(16));
        $folder = $this->folderZip($token);

        // Pesan galatnya menyebutkan folder yang dicoba. Tanpa itu, "Folder
        // sementara tidak bisa dibuat" di production tidak memberi tahu apa
        // pun — dan penyebabnya hampir selalu izin tulis, bukan kode.
        if (!$this->pastikanFolder($folder)) {
            Log::error('PLD2026: folder kerja ZIP tidak bisa dibuat', [
                'folder' => $folder,
                'storage_writable' => is_writable(storage_path('app')),
                'temp' => sys_get_temp_dir(),
            ]);

            return response()->json([
                'message' => 'Folder sementara tidak bisa dibuat di server ('
                    . $folder . '). Hubungi panitia.',
            ], 500);
        }

        // Daftar id disimpan supaya tiap permintaan lanjutan tidak perlu
        // mengulang kueri besar; urutannya juga menentukan isi arsip.
        //
        // Hasil penulisan DIPERIKSA. Sebelumnya kegagalan menulis di sini
        // lolos diam-diam: token dikembalikan seolah berhasil, lalu permintaan
        // lanjutan gagal dengan "Sesi unduhan sudah tidak tersedia" — pesan
        // yang menyesatkan, karena yang salah adalah izin tulis folder.
        $ditulis = @file_put_contents($folder . '/daftar.json', json_encode([
            'email' => $email,
            'ids' => $daftar->pluck('id_pendaftaran')->all(),
            'dibuat' => time(),
        ], JSON_UNESCAPED_SLASHES));

        $ditulisKeadaan = @file_put_contents($folder . '/keadaan.json', json_encode([
            'posisi' => 0,
            'pusat' => '',
            'jumlah' => 0,
            'selesai' => 0,
        ], JSON_UNESCAPED_SLASHES));

        if ($ditulis === false || $ditulisKeadaan === false) {
            $this->hapusZip($token);

            Log::error('PLD2026: berkas kerja ZIP tidak bisa ditulis', [
                'folder' => $folder,
                'daftar' => $ditulis,
                'keadaan' => $ditulisKeadaan,
            ]);

            return response()->json([
                'message' => 'Berkas sementara tidak bisa ditulis di server. Hubungi panitia.',
            ], 500);
        }

        return response()->json([
            'token' => $token,
            'total' => $daftar->count(),
            'selesai' => 0,
        ]);
    }

    /** Tambahkan sekelompok tiket ke ZIP yang sedang disiapkan. */
    public function zipLanjut(Request $request)
    {
        $email = $this->emailSesi($request);

        if ($email === null) {
            return response()->json(['message' => 'Sesi tidak berlaku.'], 401);
        }

        $token = preg_replace('/[^a-f0-9]/', '', (string) $request->input('token', ''));

        if ($token === '') {
            return response()->json(['message' => 'Token tidak sah.'], 422);
        }

        $folder = $this->folderZip($token);
        $berkasDaftar = $folder . '/daftar.json';
        $berkasKeadaan = $folder . '/keadaan.json';
        $berkasZip = $folder . '/tiket.zip';

        if (!is_file($berkasDaftar) || !is_file($berkasKeadaan)) {
            return response()->json(['message' => 'Sesi unduhan sudah tidak tersedia. Mulai ulang.'], 410);
        }

        $daftar = json_decode((string) file_get_contents($berkasDaftar), true);
        $keadaan = json_decode((string) file_get_contents($berkasKeadaan), true);

        if (!is_array($daftar) || !is_array($keadaan)) {
            return response()->json(['message' => 'Data unduhan rusak. Mulai ulang.'], 500);
        }

        // Token harus milik email yang sedang login — tanpa ini, token tebakan
        // bisa dipakai mengunduh tiket unit lain.
        if (($daftar['email'] ?? '') !== $email) {
            return response()->json(['message' => 'Sesi tidak berlaku.'], 401);
        }

        $ids = (array) ($daftar['ids'] ?? []);
        $total = count($ids);
        $mulai = (int) ($keadaan['selesai'] ?? 0);

        // Sepuluh tiket per permintaan: ~4 detik, cukup pendek untuk tidak
        // menyentuh batas waktu gateway mana pun.
        $sekelompok = array_slice($ids, $mulai, self::ZIP_PER_PERMINTAAN);

        if (empty($sekelompok)) {
            return response()->json([
                'selesai' => $total,
                'total' => $total,
                'tuntas' => true,
            ]);
        }

        $pegangan = fopen($berkasZip, 'ab');

        if ($pegangan === false) {
            return response()->json(['message' => 'Berkas ZIP tidak bisa ditulis.'], 500);
        }

        try {
            $zip = Pld2026Zip::lanjutkan($pegangan, $keadaan);

            $pendaftaran = Pld2026Pendaftaran::query()
                ->whereIn('id_pendaftaran', $sekelompok)
                ->with('peserta')
                ->get()
                ->keyBy('id_pendaftaran');

            foreach ($sekelompok as $id) {
                $p = $pendaftaran->get($id);

                if ($p === null) {
                    continue;
                }

                $png = $this->bacaTiket($p);

                if ($png === null) {
                    continue;
                }

                $berkas = $this->kolektif->namaBerkasTiket($p);

                $zip->tambah('tiket/' . $berkas, $png);

                unset($png);
            }

            $keadaanBaru = $zip->keadaan();
            $keadaanBaru['selesai'] = $mulai + count($sekelompok);
            $keadaanBaru['selesai_penuh'] = $keadaanBaru['selesai'] >= $total;

            file_put_contents($berkasKeadaan, json_encode($keadaanBaru, JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
            fclose($pegangan);
            $this->hapusZip($token);

            Log::error('PLD2026: gagal menyiapkan ZIP bertahap', [
                'email' => $email,
                'mulai' => $mulai,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'ZIP gagal disiapkan.'], 500);
        }

        fclose($pegangan);

        return response()->json([
            'selesai' => $keadaanBaru['selesai'],
            'total' => $total,
            'tuntas' => $keadaanBaru['selesai'] >= $total,
        ]);
    }

    /** Kirim ZIP yang sudah selesai disiapkan bertahap. */
    public function zipUnduh(Request $request, string $token)
    {
        $email = $this->emailSesi($request);

        if ($email === null) {
            return redirect()->route('pld2026.kolektif.index');
        }

        $token = preg_replace('/[^a-f0-9]/', '', $token);
        $folder = $this->folderZip($token);

        $daftar = @json_decode((string) @file_get_contents($folder . '/daftar.json'), true);
        $keadaan = @json_decode((string) @file_get_contents($folder . '/keadaan.json'), true);

        if (!is_array($daftar) || !is_array($keadaan) || ($daftar['email'] ?? '') !== $email) {
            return redirect()
                ->route('pld2026.kolektif.tiket')
                ->with('galat', 'Sesi unduhan sudah tidak tersedia. Silakan unduh ulang.');
        }

        $berkasZip = $folder . '/tiket.zip';

        if (!is_file($berkasZip)) {
            return redirect()
                ->route('pld2026.kolektif.tiket')
                ->with('galat', 'Berkas ZIP tidak ditemukan. Silakan unduh ulang.');
        }

        // End-of-central-directory baru ditulis di sini: ZIP hanya sah setelah
        // bagian itu ada, dan menulisnya lebih awal membuat arsip tidak bisa
        // ditambahi lagi.
        $pegangan = fopen($berkasZip, 'ab');

        if ($pegangan !== false) {
            Pld2026Zip::lanjutkan($pegangan, $keadaan)->selesaikan();
            fclose($pegangan);
        }

        $namaZip = 'tiket-kolektif-' . preg_replace('/[^a-z0-9]+/', '-', $email) . '.zip';

        return response()->download($berkasZip, $namaZip, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Folder kerja ZIP sementara untuk satu token.
     *
     * DUA LOKASI, DENGAN CADANGAN.
     *
     * Percobaan pertama selalu `storage/app/kolektif-zip` — lokasi yang wajar
     * dan mudah dibersihkan. Tetapi di server production, `storage/` sering
     * dimiliki user web lain (atau dipasang read-only), sehingga mkdir()
     * gagal dan seluruh fitur unduh massal mati dengan pesan yang tidak
     * menjelaskan apa pun.
     *
     * Karena itu bila `storage/app` tidak bisa ditulisi, dipakai folder
     * sementara sistem (sys_get_temp_dir()). Isinya berkas ZIP sementara yang
     * dihapus setelah dikirim, jadi tidak perlu berada di dalam project.
     *
     * FOLDER YANG SUDAH ADA SELALU DIDAHULUKAN. Tanpa urutan itu, permintaan
     * lanjutan akan membuat folder kosong di lokasi utama lalu membacanya —
     * dan seluruh proses kehilangan daftar tiket yang sudah tersimpan di
     * lokasi cadangan.
     *
     * @param  string $token
     * @return string
     */
    private function folderZip(string $token): string
    {
        $utama = storage_path('app/kolektif-zip/' . $token);
        $cadangan = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'pld2026-kolektif-zip' . DIRECTORY_SEPARATOR . $token;

        if (is_dir($utama)) {
            return $utama;
        }

        if (is_dir($cadangan)) {
            return $cadangan;
        }

        // Dibuat di sini, bukan diserahkan ke pemanggil: folder cadangan
        // yang belum ada akan membuat penulisan berkas gagal, dan pemanggil
        // tidak tahu folder mana yang harus dibuat.
        if ($this->pastikanFolder($utama)) {
            return $utama;
        }

        $this->pastikanFolder($cadangan);

        return $cadangan;
    }

    /**
     * Buat folder (beserta induknya) bila belum ada.
     *
     * Mengembalikan true bila folder SIAP dipakai. Pemeriksaan `is_writable`
     * penting: folder yang ada tetapi tidak bisa ditulisi akan lolos
     * `is_dir()` dan baru gagal jauh di kemudian hari, saat menulis berkas.
     */
    private function pastikanFolder(string $folder): bool
    {
        if (!is_dir($folder)) {
            @mkdir($folder, 0775, true);
        }

        return is_dir($folder) && is_writable($folder);
    }

    /** Hapus folder kerja ZIP (dipanggil saat gagal). */
    private function hapusZip(string $token): void
    {
        $folder = $this->folderZip($token);

        foreach (['daftar.json', 'keadaan.json', 'tiket.zip'] as $berkas) {
            @unlink($folder . '/' . $berkas);
        }

        @rmdir($folder);
    }    /** Email pemilik sesi, atau null bila belum/tidak lagi berlaku. */
    private function emailSesi(Request $request): ?string
    {
        return $this->otp->emailDariSesi($request->cookie(Pld2026KolektifOtp::NAMA_COOKIE));
    }

    /**
     * Bytes PNG tiket, memakai berkas di disk bila sudah ada.
     *
     * Menggambar tiket memakan ~421 ms dan ~160 MB puncak memori; membaca
     * berkasnya dari disk 2 ms. Karena tiket jarang berubah setelah dibuat,
     * jalur cepat ini yang dipakai hampir selalu.
     *
     * Mengembalikan null bila tiket tidak bisa disiapkan.
     */
    private function bacaTiket(Pld2026Pendaftaran $pendaftaran): ?string
    {
        try {
            $this->qr->pastikanAda($pendaftaran);

            $path = $pendaftaran->fresh()->qrcode_path;

            if ($path && Storage::disk('public')->exists($path)) {
                $isi = Storage::disk('public')->get($path);

                if (is_string($isi) && $isi !== '') {
                    return $isi;
                }
            }

            // Berkasnya hilang padahal kolomnya bilang ada — digambar ulang
            // langsung ke memori, tanpa menyentuh disk.
            return $this->qr->png($pendaftaran);
        } catch (\Throwable $e) {
            Log::error('PLD2026: gagal menyiapkan tiket untuk ZIP', [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
