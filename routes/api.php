<?php

use App\Http\Controllers\BotTelegramController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\CallbackManualController;
use App\Http\Controllers\DoJerseyController;
use App\Http\Controllers\Pld2026BatalVerifikasiController;
use App\Http\Controllers\Pld2026CekEmailController;
use App\Http\Controllers\Pld2026EmailTestController;
use App\Http\Controllers\Pld2026KolektifController;
use App\Http\Controllers\Pld2026PengingatController;
use App\Http\Controllers\Pld2026VerifikasiController;
use App\Http\Controllers\PrayerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::get('setWebhook', [BotTelegramController::class, 'setWebHook'])->name('setWebhook');
Route::post('palestineday/webhook', [BotTelegramController::class, 'commandHandlerWebHook'])->name('commandHandlerWebHook');


Route::post('/test-api-suho', [PendaftaranController::class, 'testSuho'])->name('suho.test');

// Group untuk callback manual
Route::prefix('callback-manual')->group(function () {
    
    // 1. Notifikasi untuk satu peserta (berdasarkan status)
    Route::get('notifikasi/peserta/{idPendaftaran}', [CallbackManualController::class, 'sendNotifPesertaManually']);
    Route::get('notifikasi/peserta/{idPendaftaran}/{status}', [CallbackManualController::class, 'sendNotifPesertaManually']);
    
    // 2. Notifikasi pendaftaran baru manual
    Route::get('notifikasi/pendaftaran/{idPendaftaran}', [CallbackManualController::class, 'sendNotifPendaftaranBaruManual']);
    
    // 3. Notifikasi bulk (banyak peserta)
    Route::post('notifikasi/bulk', [CallbackManualController::class, 'sendNotifPesertaBulk']);
    
    Route::get('/cron/run-one-notif', [CallbackManualController::class, 'runCronNotifOneUser']);
    Route::get('/cron/run-bulk-notif', [CallbackManualController::class, 'runCronNotifBulk25']);    
});

Route::get('test/cek-donasi', [CallbackManualController::class, 'checkDonasi']);
Route::get('test/cek-donasi-detail', [CallbackManualController::class, 'checkDonasiDetail']);

// Endpoint utama untuk menyimpan data DO Jersey (POST)
Route::post('/simpan_data_do_jersey', [DoJerseyController::class, 'simpanDataDoJersey'])
    ->name('api.dojersey.simpan');

// Endpoint untuk testing (GET)
Route::get('/simpan_data_do_jersey', [DoJerseyController::class, 'testConnection'])
    ->name('api.dojersey.test');

/*
|--------------------------------------------------------------------------
| Panel uji email Palestine Day 2026
|--------------------------------------------------------------------------
| Endpoint di bawah ini bisa MENGIRIM EMAIL SUNGGUHAN lewat akun Gmail
| panitia, jadi dikunci dua lapis:
|
|   pld2026.token — wajib ?token=… yang nilainya dari PLD2026_TEST_TOKEN
|                   (.env). Selama nilainya kosong, semua permintaan ditolak.
|   throttle      — dibatasi 60 permintaan/menit, supaya salah ketik atau
|                   tombol yang tertahan tidak berubah jadi puluhan email.
|                   Angkanya sengaja lega: panel ini dipakai dengan cara
|                   memuat ulang pratinjau berulang kali, dan batas yang
|                   terlalu ketat menghukum justru pemakaian yang wajar.
|
| Tanpa `kirim=1` tidak ada email yang keluar; hanya HTML-nya yang
| dikembalikan. Alamat tujuan selalu diambil dari `ke`, tidak pernah dari
| alamat pendaftar yang datanya dipakai.
*/
Route::prefix('pld2026/email')
    ->name('api.pld2026.email.')
    ->middleware(['pld2026.token:pld2026.api.test.token', 'throttle:60,1'])
    ->group(function () {
        Route::get('jenis', [Pld2026EmailTestController::class, 'jenis'])
            ->name('jenis');

        // 'jenis' didaftarkan lebih dulu di atas; kalau {jenis} didaftarkan
        // lebih dulu, "jenis" akan tertangkap sebagai nama jenis email.
        Route::get('{jenis}', [Pld2026EmailTestController::class, 'coba'])
            ->name('coba');
    });

/*
|--------------------------------------------------------------------------
| API verifikasi pembayaran Palestine Day 2026
|--------------------------------------------------------------------------
| Dipanggil project lain yang melakukan verifikasi pembayaran. Project itu
| berbagi database sekolah_db dan bisa memperbarui isinya sendiri, tetapi TIDAK
| bisa mengirim email — server surat dan templatenya tinggal di project ini.
|
| Satu panggilan mengerjakan salah satu dari DUA hal, tergantung tipe_email:
|
|   MODE VERIFIKASI  (tipe_email 'terverifikasi' / 'terverifikasi-ots', atau
|                     tidak dikirim sama sekali — itu nilai bawaannya):
|       menandai pendaftaran terverifikasi, memeriksa uang yang benar-benar
|       masuk, mencatat barisnya di tbl_daftar_donasi, lalu mengirim email
|       pemberitahuan ke pendaftar.
|
|       Tipe_email WAJIB salah satu dari dua nilai itu. Nilai lain membelokkan
|       permintaan ke mode kirim-saja, dan tidak ada status maupun donasi yang
|       disentuh.
|
|       KHUSUS pendaftaran on-the-spot, dua hal berbeda:
|
|         1. Statusnya dinaikkan dari 'terverifikasi_ots' ke 'terverifikasi'.
|            Itu memang verifikasi ulang oleh panitia keuangan, setelah uangnya
|            diterima panitia di meja.
|         2. Email TIDAK dikirim sama sekali. Tiketnya sudah dikirim saat
|            pendaftaran diselesaikan di meja, sedangkan email "pembayaran
|            terverifikasi" memuat tautan bayar — kalimat yang salah untuk uang
|            yang sudah diterima.
|
|       Pemanggil TIDAK perlu memberi tahu apa pun soal ini. Aturannya dibaca
|       dari barisnya sendiri (tipe_pendaftaran), bukan dari parameter, jadi
|       tidak ada field baru dan tidak ada urutan rilis yang perlu dijaga.
|       Mana pun dari dua tipe_email itu, hasilnya sama untuk on-the-spot.
|
|       Kalau project sebelah sudah lebih dulu menaikkan status_bayar menjadi
|       'terverifikasi' sebelum memanggil endpoint ini — dan itu memang bisa
|       dilakukan dari sana — panggilan tetap mencatat baris donasinya. Yang
|       dilewati hanya pengubahan status (tidak ada yang perlu diubah) dan
|       pengiriman email. Ini penting: tanpa itu, pendaftaran yang statusnya
|       dinaikkan lebih dulu akan selamanya kehilangan baris donasinya.
|
|       UANG YANG MASUK MENENTUKAN ANGKA DONASINYA. Yang dicatat ke
|       tbl_daftar_donasi bukan lagi selalu nominal_donasi + kode_unik,
|       melainkan hasil perbandingan nominal yang benar-benar diterima dengan
|       total_pembayaran:
|
|         tidak ada info    -> nominal_donasi + kode_unik (perilaku lama)
|         lebih / sama      -> ditambah kelebihannya, ikut dicatat sebagai donasi
|         kurang <= kode_unik -> kode uniknya yang terserap, sisanya dicatat
|         kurang >  kode_unik -> TIDAK dicatat, status dibatalkan (lihat bawah)
|
|       Nominal yang diterima itu dibaca dari kolom `nominal_dibayar` di baris
|       pendaftarannya — panel admin berbagi sekolah_db dan menulis kolom itu
|       sendiri sebelum memanggil endpoint ini. Field `nominal_dibayar` di isi
|       permintaan tetap diterima dan MENANG bila dikirim, supaya nilai yang
|       tertulis di kolom dan angka yang dicatat ke pembukuan tidak pernah bisa
|       berbeda.
|
|       Batas `kurang <= kode_unik` bukan angka sembarangan: membayar
|       total_tanpa_kode_unik menghasilkan selisih TEPAT sebesar kode uniknya,
|       jadi batas itulah garis antara pendaftar yang cuma melewatkan ujung
|       ganjil nominal (biasa) dan yang uangnya memang tidak cukup (perlu
|       ditangani manusia).
|
|       KURANG BAYAR YANG TIDAK BISA DISERAP membalas HTTP 200, BUKAN 500:
|       endpoint-nya bekerja seperti yang dimaksud. Yang terjadi adalah
|       status_bayar-nya DITURUNKAN kembali ke 'menunggu_verifikasi' (online)
|       atau 'terverifikasi_ots' (on-the-spot), kolom is_minus diisi 1, TIDAK
|       ada baris donasi yang dibuat, dan email TIDAK dikirim. Pembacanya
|       mengenalinya dari `dibalikkan: true` di balasan. Baris ber-is_minus 1
|       TIDAK PERNAH dikembalikan ke 0 oleh endpoint ini — penandanya catatan
|       fakta bahwa baris itu pernah kurang bayar, dan yang menutup kasusnya
|       adalah keputusan panitia, bukan penghapusan jejak.
|
|   MODE KIRIM-SAJA (tipe_email lain yang diizinkan):
|       mengirim email yang diminta saja. Status pendaftaran dan pencatatan
|       donasi TIDAK disentuh — mengirim pengingat bayar tidak mungkin menandai
|       pendaftaran lunas, sekalipun satu field salah isi.
|
| Tipe 'akses' ditolak (422). Isinya daftar SEMUA pendaftaran milik satu alamat
| email, bukan satu baris pendaftaran, jadi tidak bisa dibangun dari
| id_pendaftaran saja. Daftar tipe yang boleh dikembalikan di 'jenis_yang_ada'.
|
| Tokennya BEDA dari panel uji email, dan sengaja begitu. Panel uji adalah
| alat pengembangan yang sebaiknya dimatikan begitu tidak dipakai; endpoint
| ini justru harus hidup terus. Satu token bersama berarti mematikan salah
| satunya ikut mematikan yang lain — dan yang mati di sini adalah verifikasi
| pembayaran.
|
| POST, bukan GET: permintaan ini mengubah data. GET yang mengubah status
| pembayaran bisa terpicu tanpa sengaja oleh perayap, pratinjau tautan, atau
| tombol muat-ulang di peramban.
|
| Isi permintaan (JSON atau form):
|   id_pendaftaran  wajib
|   tipe_email      opsional   jenis email yang dikirim; bawaan 'terverifikasi'
|   nominal_dibayar opsional   nominal yang benar-benar masuk. Ditulis ke
|                              kolomnya DAN dipakai menghitung angka donasi;
|                              tidak dikirim = pakai isi kolomnya di database
|   via_bayar       opsional   cara pembayarannya
|   tgl_konfirmasi  opsional   waktu verifikasinya
|   catatan_bayar   opsional   catatan panitia
|   ulangi          opsional   true = kirim ulang emailnya saja
|   sent_by         opsional   siapa di project sebelah yang memicunya;
|                              tersimpan sebagai dikirim_oleh di riwayat
|   request_id      opsional   penanda permintaan, untuk melacak lintas project
|
| Memanggil dua kali untuk pendaftaran yang sama TIDAK menggandakan donasi:
| baris donasi dikunci pada reference = id_pendaftaran, jadi panggilan kedua
| menemukan barisnya sudah ada dan tidak membuat yang baru.
|
| Balasan memuat 'langkah' berisi tiga penanda — status, donasi, email — yang
| masing-masing menjawab "apakah langkah ini benar-benar dikerjakan sekarang".
| Semuanya boolean, KECUALI email; lihat di bawah.
|
| Balasan juga memuat angka pembayarannya, semuanya rupiah BULAT:
|
|   status_bayar       keadaan barisnya SESUDAH permintaan ini — dibaca dari
|                      database, bukan disusun dari dugaan
|   total_pembayaran   yang seharusnya dibayar
|   nominal_dibayar    yang benar-benar diterima; null kalau tidak ada infonya
|   selisih            nominal_dibayar - total_pembayaran; NEGATIF = kurang
|   is_minus           1 kalau barisnya pernah ditandai kurang bayar
|   dibalikkan         true kalau statusnya baru saja diturunkan karena kurang
|                      bayar. Bila true: tidak ada donasi dicatat, email tidak
|                      dikirim, dan `donasi`/`donasi_id` bernilai null
|   donasi             angka yang ADA di tbl_daftar_donasi untuk pendaftaran
|                      ini; null kalau memang tidak ada barisnya
|
| PENTING bagi project sebelah: langkah.email punya TIGA nilai, bukan dua.
|
|   true   email dikirim dan berhasil
|   false  email dicoba, tapi GAGAL  <-- hanya ini yang berarti kegagalan
|   null   email sengaja TIDAK dicoba  (pendaftaran on-the-spot, statusnya
|          sudah terverifikasi lebih dulu, atau kurang bayar sehingga
|          statusnya dibatalkan — yang terakhir terlihat dari `dibalikkan`)
|
| Jadi jangan menguji dengan `if (!langkah.email)` — null akan ikut terhitung
| sebagai gagal, padahal itu memang perilaku yang benar. Pakai
| `langkah.email === false` kalau ingin tahu apakah ada email yang perlu
| dikirim ulang. Field 'catatan' di balasan menyebutkan alasannya dengan kata.
|
| Setiap percobaan kirim — berhasil MAUPUN gagal — meninggalkan satu baris di
| pl_2026_notif_ulang_log (sumber 'api', kanal 'email'). Baris yang gagal justru
| yang paling berguna: ia daftar kerja panitia. Kegagalan mengirim email tidak
| pernah menggagalkan permintaan, karena status dan donasinya sudah tersimpan
| lebih dulu.
|
| Pengecualiannya permintaan yang dibatalkan karena kurang bayar: emailnya
| memang tidak pernah dicoba, jadi TIDAK ADA baris di pl_2026_notif_ulang_log.
| Jejaknya ada di kolom is_minus dan catatan_bayar pendaftarannya, plus baris
| log aplikasi bertingkat warning.
|
| Kalau email verifikasinya benar-benar terkirim, pl_2026_pendaftaran ikut
| ditandai: notif_email_at diisi waktu kirimnya, has_notif = 1, ket_notif = 'OK'.
| Penandaannya hanya berlaku untuk tipe verifikasi, dan hanya kalau
| notif_email_at-nya MASIH KOSONG — jadi kirim ulang tidak menimpa waktu kirim
| yang pertama, dan kegagalan tidak membuat pendaftar tampak sudah dikabari.
| Tipe kirim-saja ('pengingat-bayar' dan sejenisnya) tidak menandai apa pun.
*/
Route::prefix('pld2026')
    ->name('api.pld2026.')
    ->middleware(['pld2026.token:pld2026.api.verifikasi.token', 'throttle:60,1'])
    ->group(function () {
        Route::post('verifikasi', [Pld2026VerifikasiController::class, 'terima'])
            ->name('verifikasi');

        /*
        |--------------------------------------------------------------------------
        | API pembatalan verifikasi (POST /api/pld2026/batal-verifikasi)
        |--------------------------------------------------------------------------
        |     Header: X-Pld2026-Token: <PLD2026_VERIFIKASI_TOKEN>
        |
        | Dipakai saat verifikasi keuangan ternyata SALAH INPUT: status_bayar
        | sudah 'terverifikasi' dan barisnya sudah PAID di tbl_daftar_donasi.
        | Endpoint ini menurunkannya kembali dan me-void baris donasinya, supaya
        | verifikasi dengan angka yang benar bisa dikirim ulang.
        |
        | Kenapa panggilan ulang `verifikasi` saja tidak cukup: status hanya
        | diklaim lewat UPDATE bersyarat `status_bayar != 'terverifikasi'`, dan
        | catatDonasi() berhenti begitu menemukan baris dengan reference yang
        | sama. Keduanya SENGAJA, jadi pembatalannya harus eksplisit.
        |
        |     id_pendaftaran  wajib   pendaftaran yang akan dibatalkan
        |     alasan          wajib   salah inputnya apa
        |     oleh            wajib   panitia yang membatalkan
        |     request_id      opsional penanda lintas project
        |     paksa           opsional true bila donasinya sudah masuk jurnal
        |                             atau pesertanya sudah menerima kit
        |
        | Balasan `sudah_dibatalkan: true` (HTTP 200) berarti tidak ada yang
        | perlu diubah — bukan kegagalan. Endpoint ini idempoten: permintaan
        | yang sama boleh dikirim berkali-kali.
        |
        | Baris donasinya TIDAK dihapus, melainkan di-void (status 'VOID' +
        | is_hapus 1, beserta alasan dan pelakunya). Rekonsiliasi yang menyaring
        | status 'PAID' otomatis tidak lagi menghitungnya, dan jejak uang yang
        | pernah tercatat tetap ada. Verifikasi ulang sesudahnya memakai kembali
        | baris yang sama.
        |
        | Setiap perubahan dicatat di pl_2026_verifikasi_log — lihat
        | __sql_pld_2026/__pld2026_barulagi_08_verifikasi_log.sql.
        */
        Route::post('batal-verifikasi', [Pld2026BatalVerifikasiController::class, 'batal'])
            ->name('batal-verifikasi');

        /*
        |--------------------------------------------------------------------------
        | API pemeriksaan kesiapan email (POST /api/pld2026/cek-email)
        |--------------------------------------------------------------------------
        |     Header: X-Pld2026-Token: <PLD2026_VERIFIKASI_TOKEN>
        |     Body  : ke=alamat@tujuan.com
        |
        | Mengirim SATU email percobaan, lalu menjawab `siap: true/false` beserta
        | ringkasan sebabnya. Dipakai tombol "Cek kesiapan email" di panel admin
        | sebelum panitia menekan kirim ulang puluhan email.
        |
        | Sengaja mengirim sungguhan, bukan sekadar menyambung ke SMTP: kuota
        | harian Gmail baru menolak di tahap DATA, jadi pemeriksaan yang lebih
        | ringan akan menjawab "siap" justru saat kuotanya habis. Satu email per
        | klik, dan alamat tujuannya ditentukan pemanggil.
        */
        Route::post('cek-email', [Pld2026CekEmailController::class, 'cek'])
            ->name('cek-email');

        /*
        |--------------------------------------------------------------------------
        | API pendaftaran kolektif (POST /api/pld2026/kolektif/*)
        |--------------------------------------------------------------------------
        |     Header: X-Pld2026-Token: <PLD2026_VERIFIKASI_TOKEN>
        |
        | Dipanggil project sekolahrabbani, yang punya panel Pendaftaran Kolektif
        | tetapi TIDAK bisa mengirim email. Tokennya SAMA dengan API verifikasi
        | karena konsekuensinya sama besar: endpoint di bawah menandai peserta
        | sebagai sudah dibayar dan mencatat donasi.
        |
        |   email             — kirim satu email batch (daftar pendaftar + PDF)
        |   verifikasi        — verifikasi pembayaran satu batch
        |   batal-verifikasi  — batalkan verifikasi satu batch
        |
        | Semuanya idempoten: permintaan yang sama boleh dikirim berkali-kali
        | tanpa menggandakan email, donasi, atau perubahan status. Kegagalan
        | email TIDAK membatalkan data — dicatat di batch dan bisa dikirim ulang.
        */
        Route::prefix('kolektif')->group(function () {
            Route::post('email', [Pld2026KolektifController::class, 'email'])
                ->name('kolektif.email');

            Route::post('verifikasi', [Pld2026KolektifController::class, 'verifikasi'])
                ->name('kolektif.verifikasi');

            Route::post('batal-verifikasi', [Pld2026KolektifController::class, 'batalVerifikasi'])
                ->name('kolektif.batal-verifikasi');
        });

        /*
        |--------------------------------------------------------------------------
        | API pengingat email (GET /api/pld2026/pengingat)
        |--------------------------------------------------------------------------
        |     ?token=<PLD2026_VERIFIKASI_TOKEN>&tipe_email=pengingat-bayar
        |     ?token=<PLD2026_VERIFIKASI_TOKEN>&tipe_email=pengingat-hari-h
        |     ...&uji=1  -> hanya daftar penerimanya, tanpa mengirim
        |
        | BEDA dari `verifikasi` di atas, dan sengaja begitu: endpoint ini TIDAK
        | menerima id_pendaftaran. Penerimanya dipilih oleh WAKTU, bukan
        | dikirim pemanggil — cron cukup HIT sekali sehari dan server yang
        | memutuskan siapa yang menerima.
        |
        | Tokennya sama dengan verifikasi, dan itu memang yang dikehendaki:
        | keduanya milik modul 2026, hidup di server yang sama, dan sama-sama
        | berurusan dengan pengiriman email ke pendaftar. Yang TIDAK disamakan
        | hanya haknya — endpoint ini tidak pernah menyentuh status_bayar
        | maupun tbl_daftar_donasi, jadi token yang bocor tidak bisa dipakai
        | menandai pendaftaran lunas.
        |
        | GET, bukan POST, walau ia menulis riwayat pengiriman: yang diubahnya
        | hanya pl_2026_notif_ulang_log, dan seluruh jalurnya idempoten — HIT
        | berapa kali pun menghasilkan perilaku yang sama. Yang benar-benar
        | mengubah data (verifikasi pembayaran) tetap POST di atas.
        |
        | Tipe yang sah hanya dua, keduanya pengingat:
        |
        |   pengingat-bayar   yang mendaftar TEPAT 3 hari lalu dan status_bayar-nya
        |                     masih menunggu_pembayaran. Berhenti sendiri setelah
        |                     3 hari lewat batas_pendaftaran.
        |   pengingat-hari-h  hanya hidup pada H-1 dari hari_h.tanggal, dan hanya
        |                     untuk status_bayar 'terverifikasi' — peserta
        |                     on-the-spot (terverifikasi_ots) tidak ikut.
        |                     SAAT INI DINONAKTIFKAN lewat
        |                     config('pld2026.pengingat_hari_h_aktif') = false:
        |                     ia mengirim ke seluruh pendaftar terverifikasi
        |                     sekaligus dan melampaui kuota harian akun email.
        |                     Selama saklar itu false, HIT-nya menjawab
        |                     `dijalankan: false` beserta alasannya.
        |
        | Tipe lain ditolak 422. Yang sudah pernah menerima email jenis itu
        | dengan berhasil dilewati, jadi tidak ada yang menerima dua kali
        | walau cron-nya jalan dobel.
        |
        | Balasan memuat `dijalankan` dan `alasan`. `dijalankan: false` BUKAN
        | kegagalan — itu artinya hari ini memang bukan harinya (mis. HIT
        | pengingat H-1 di hari biasa), dan cron tidak perlu mengulang.
        | Kegagalan kirim per orang terbaca di `gagal` dan di `detail[].hasil`.
        */
        Route::get('pengingat', [Pld2026PengingatController::class, 'kirim'])
            ->name('pengingat');
    });

Route::prefix('v1')->group(function () {

    // GET lokasi sekolah
    Route::get('schools', [PrayerController::class, 'getSchools']);

    // GET jadwal sholat
    Route::get('prayer-schedule', [PrayerController::class, 'getSchedule']);
    
    // GET daftar kota
    Route::get('cities', [PrayerController::class, 'getCities']);
    
    // POST konversi koordinat ke city_id
    Route::post('geocode', [PrayerController::class, 'geocode']);
    
});