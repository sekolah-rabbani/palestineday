<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CallbackManualController extends Controller
{
    /**
     * Fungsi utama: Mengirim notifikasi untuk satu peserta berdasarkan ID pendaftaran
     */
    public function sendNotifPesertaManually($idPendaftaran, $status = null)
    {
        try {
            // Query data peserta
            $data = DB::connection('mysql_secondary')
                ->table('pl_pendaftaran as pl')
                ->select(
                    'pl.id_pendaftaran',
                    'pl.kode_lokasi',
                    'ps.nama_lengkap',
                    'pl.amount_received',
                    'pl.total_fee',
                    'pl.status_bayar',
                    'pl.id_pendaftaran as merchantRef',
                    'ps.no_kontak'
                )
                ->join('pl_pendaftaran_peserta as ps', 'pl.id_pendaftaran', '=', 'ps.id_pendaftaran')
                ->where('ps.id_urutan', 1)
                ->where('pl.id_pendaftaran', $idPendaftaran)
                ->first();

            if (!$data) {
                return [
                    'status' => false,
                    'message' => 'Data pendaftaran tidak ditemukan',
                    'id_pendaftaran' => $idPendaftaran
                ];
            }

            // Jika status tidak ditentukan, gunakan status dari database
            $statusBayar = $status ?? $data->status_bayar;

            // Validasi status
            if (!in_array($statusBayar, ['PAID', 'EXPIRED', 'PENDING'])) {
                return [
                    'status' => false,
                    'message' => 'Status bayar tidak valid. Hanya PAID atau PENDING atau EXPIRED yang diperbolehkan',
                    'id_pendaftaran' => $idPendaftaran,
                    'current_status' => $statusBayar
                ];
            }

            // Format nominal uang
            $totalBayar = number_format($data->amount_received + $data->total_fee, 0, ',', '.');
            
            // Siapkan variabel untuk template
            $namaLengkap = $data->nama_lengkap;
            $merchantRef = $data->merchantRef;
            $citySchool = $data->kode_lokasi;
            
            // Tentukan pesan berdasarkan status_bayar
            $message = '';
            
            if ($statusBayar === 'PAID') {
                $message .= "✅ *[NOTIFIKASI ULANG] - Konfirmasi Pembayaran Berhasil*

Terima kasih *$namaLengkap* 🙏

*Detail Pembayaran:*
💳 Total Pembayaran: *Rp$totalBayar*
📌 No. Registrasi: *$merchantRef*

*⚠️ Alasan Pengiriman Ulang:*
Kami mengirimkan notifikasi ini kembali karena adanya gangguan teknis pada sistem notifikasi untuk periode pendaftaran 15-19 Januari 2026.

*📝 Status Pendaftaran Anda:*
✅ Status pendaftaran Anda telah resmi tercatat dalam sistem Fun Run & Fun Walk Palestine Day 2026.

*🔗 Informasi Penting:*
Silakan mengakses tautan berikut untuk mendapatkan QR Code yang akan digunakan untuk pengambilan Racepack:
🔗 https://palestineday.sedekahrecehan.id/pendaftaran/histori/$merchantRef";

// Tambahkan informasi khusus Cimahi di sini
    if ($citySchool == 'CMH') {
        $message .= "

*📍 Informasi Khusus Lokasi Cimahi:*
- Pengambilan Racepack: Sesuai lokasi pendaftaran Cimahi
- Acara Puncak: Digabung dengan lokasi Bandung";
    }

    $message .= "
    
*Catatan:*
Jika Anda sudah menerima konfirmasi sebelumnya, mohon abaikan notifikasi ini. Status Anda tetap valid dalam sistem kami.

📞 Untuk informasi lebih lanjut atau pertanyaan, silakan menghubungi Panitia di nomor 085117795472 (Admin PalestineDay 2026).

Terima kasih atas partisipasi Anda dalam mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";
            } else if ($statusBayar === 'EXPIRED') {
                $message .= "⚠️ *NOTIFIKASI ULANG - STATUS KEDALUWARSA*

Halo *$namaLengkap*,

Kami mengirim ulang notifikasi tentang status pendaftaran Anda:

📌 No. Registrasi: *$merchantRef*
💳 Total: Rp$totalBayar
📛 Status: *KEDALUWARSA*

*Catatan:*
Notifikasi ini dikirim ulang karena masalah teknis pada sistem (15-19 Jan 2026).

*Status Anda saat ini telah kedaluwarsa.*
Untuk bergabung kembali, silakan daftar ulang melalui sistem kami.

*Jika Anda merasa sudah melakukan pembayaran, mohon konfirmasi ke panitia.*

📞 Kontak: 085117795472 (Admin PalestineDay)

Panitia Fun Run Palestine Day 2026";
            } else if ($statusBayar === 'PENDING') {
    $message .= "⏳ *NOTIFIKASI ULANG - MENUNGGU PEMBAYARAN*

Halo *$namaLengkap*,

Kami mengirim ulang notifikasi tentang status pendaftaran Anda:

📌 No. Registrasi: *$merchantRef*
💳 Total yang harus dibayar: Rp$totalBayar
📋 Status: *MENUNGGU PEMBAYARAN*

*Catatan:*
Notifikasi ini dikirim ulang karena masalah teknis pada sistem notifikasi (15-19 Jan 2026).

*Status Anda saat ini masih menunggu pembayaran.*
Silakan segera selesaikan pembayaran melalui:
🔗 https://palestineday.sedekahrecehan.id/pendaftaran/histori/$merchantRef

*Batas waktu pembayaran:* Segera (status akan kadaluwarsa jika tidak dibayar)

*Jika Anda sudah melakukan pembayaran tetapi menerima pesan ini, mohon konfirmasi ke panitia untuk verifikasi manual.*

📞 Kontak: 085117795472 (Admin PalestineDay)

Panitia Fun Run Palestine Day 2026";
}

            // Kirim notifikasi
            $response = $this->send_notif($message, $data->no_kontak);
            $responseData = json_decode($response, true);

            $result = [
                'id_pendaftaran' => $data->id_pendaftaran,
                'nama_lengkap' => $namaLengkap,
                'no_kontak' => $data->no_kontak,
                'original_status' => $data->status_bayar,
                'notification_status' => $statusBayar,
                'total_bayar' => $totalBayar,
                'success' => $responseData['status'] ?? false,
                'response_message' => $responseData['message'] ?? 'Unknown response',
                'timestamp' => now()->toDateTimeString()
            ];

            return [
                'status' => true,
                'message' => $responseData['message'] ?? 'Unknown response',
                'data' => $result
            ];

        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'id_pendaftaran' => $idPendaftaran
            ];
        }
    }

    /**
     * Fungsi bulk: Mengirim notifikasi untuk banyak peserta berdasarkan rentang tanggal
     */
    public function sendNotifPesertaBulk(Request $request)
    {
        try {
            // Validasi input
            $validated = $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'status_bayar' => 'required|in:PAID,EXPIRED,PENDING,ALL',
                'limit' => 'nullable|integer|min:1|max:1000',
                'sudahKirim' => 'nullable|array',
                'sudahKirim.*' => 'string',
            ]);

            // Parse list sudahKirim (format nomor: 081320969090)
            $sudahKirimList = $validated['sudahKirim'] ?? [];
            // Konversi ke array nomor untuk memudahkan pengecekan
            $sudahKirimNumbers = array_map(function($number) {
                // Normalisasi nomor: hapus spasi, tambahkan 62 jika perlu
                $number = trim($number);
                if (strpos($number, '0') === 0) {
                    $number = '62' . substr($number, 1);
                }
                return $number;
            }, $sudahKirimList);

            // Query data pendaftaran berdasarkan rentang waktu
            $query = DB::connection('mysql_secondary')
                ->table('pl_pendaftaran as pl')
                ->select(
                    'pl.id_pendaftaran',
                    'pl.kode_lokasi',
                    'ps.nama_lengkap',
                    'pl.amount_received',
                    'pl.total_fee',
                    'pl.status_bayar',
                    'pl.id_pendaftaran as merchantRef',
                    'ps.no_kontak'
                )
                ->join('pl_pendaftaran_peserta as ps', 'pl.id_pendaftaran', '=', 'ps.id_pendaftaran')
                ->where('ps.id_urutan', 1)
                ->whereBetween('pl.created_at', [
                    $validated['start_date'],
                    $validated['end_date']
                ]);

            // Filter berdasarkan status bayar jika bukan ALL
            if ($validated['status_bayar'] !== 'ALL') {
                $query->where('pl.status_bayar', $validated['status_bayar']);
            }

            // Limit jika ada
            $limit = $validated['limit'] ?? 50;
            $query->limit($limit);

            $pendaftaranList = $query->get();

            if ($pendaftaranList->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak ada data pendaftaran pada rentang waktu tersebut.',
                    'total_data' => 0,
                    'success_count' => 0,
                    'failed_count' => 0
                ], 404);
            }

            $successCount = 0;
            $failedCount = 0;
            $partialSuccessCount = 0;
            $skippedCount = 0; 
            $results = [];
            $statusFilter = $validated['status_bayar'];
            $totalData = $pendaftaranList->count();

            foreach ($pendaftaranList as $index => $data) {
                 $currentNumber = $index + 1;
                
                // Normalisasi nomor telepon untuk pengecekan
                $normalizedNoKontak = $this->normalizePhoneNumber($data->no_kontak);
                
                // Tentukan status untuk notifikasi
                $notificationStatus = ($statusFilter === 'ALL') ? $data->status_bayar : $statusFilter;
                
                // CEK: Apakah nomor ini ada di list sudahKirim DAN statusnya bukan PAID?
                $shouldSkip = false;
                $skipReason = '';
                
                if (in_array($normalizedNoKontak, $sudahKirimNumbers) && $notificationStatus !== 'PAID') {
                    $shouldSkip = true;
                    $skipReason = 'Nomor ada di list sudahKirim dan status bukan PAID';
                }
                
                // Tambahkan pengecekan tambahan jika perlu
                // Contoh: skip jika nomor kosong
                if (empty($normalizedNoKontak) || $normalizedNoKontak === '62') {
                    $shouldSkip = true;
                    $skipReason = 'Nomor telepon tidak valid';
                }
                
                if ($shouldSkip) {
                    $skippedCount++;
                    $results[] = [
                        'id_pendaftaran' => $data->id_pendaftaran,
                        'nama_lengkap' => $data->nama_lengkap,
                        'no_kontak' => $data->no_kontak,
                        'normalized_no_kontak' => $normalizedNoKontak,
                        'status' => 'SKIPPED',
                        'status_type' => 'NOTIF_DIABAIKAN',
                        'message' => 'Notifikasi diabaikan sesuai filter',
                        'skip_reason' => $skipReason,
                        'notification_status' => $notificationStatus,
                        'is_in_sudahKirim' => in_array($normalizedNoKontak, $sudahKirimNumbers),
                        'is_status_paid' => ($notificationStatus === 'PAID')
                    ];

                    continue; // Langsung skip ke peserta berikutnya
                }
                
                
                // Step 1: Kirim notifikasi pendaftaran baru manual
                $result_pl = $this->sendNotifPendaftaranBaruManual($data->id_pendaftaran);
                
                // Cek apakah result_pl berhasil
                $pl_success = $result_pl['status'] && ($result_pl['data']['success'] ?? false);
                
                if (!$pl_success) {
                    // Jika gagal kirim notifikasi pendaftaran baru, langsung failed
                    $failedCount++;
                    
                    $results[] = [
                        'id_pendaftaran' => $data->id_pendaftaran,
                        'nama_lengkap' => $data->nama_lengkap,
                        'status' => 'FAILED',
                        'status_type' => 'NOTIF_PENDAFTARAN_GAGAL',
                        'message' => 'Gagal mengirim notifikasi pendaftaran baru',
                        'error_details' => $result_pl['message'] ?? 'Unknown error',
                        'notification_status' => $notificationStatus
                    ];
                    
                    // Delay sebelum peserta berikutnya
                    usleep(200000);
                    continue;
                }
                
                // Step 2: Jika result_pl berhasil, kirim notifikasi peserta berdasarkan status
                $result_peserta = $this->sendNotifPesertaManually($data->id_pendaftaran, $notificationStatus);
                
                // Cek apakah result_peserta berhasil
                $peserta_success = $result_peserta['status'] && ($result_peserta['data']['success'] ?? false);
                
                if ($peserta_success) {
                    // Kedua notifikasi berhasil dikirim
                    $successCount++;
                    
                    $results[] = [
                        'id_pendaftaran' => $data->id_pendaftaran,
                        'nama_lengkap' => $data->nama_lengkap,
                        'status' => 'SUCCESS',
                        'status_type' => 'SEMUA_NOTIF_TERKIRIM',
                        'message' => 'Berhasil mengirim semua notifikasi',
                        'notification_status' => $notificationStatus,
                        'detail_peserta' => [
                            'original_status' => $result_peserta['data']['original_status'] ?? null,
                            'notification_status' => $result_peserta['data']['notification_status'] ?? null,
                            'total_bayar' => $result_peserta['data']['total_bayar'] ?? null
                        ]
                    ];
                } else {
                    // Notifikasi pendaftaran berhasil, tapi notifikasi status gagal
                    $partialSuccessCount++;
                    
                    $results[] = [
                        'id_pendaftaran' => $data->id_pendaftaran,
                        'nama_lengkap' => $data->nama_lengkap,
                        'status' => 'PARTIAL_SUCCESS',
                        'status_type' => 'NOTIF_PENDAFTARAN_BERHASIL',
                        'message' => 'Notifikasi pendaftaran berhasil, tapi notifikasi status gagal',
                        'notification_status' => $notificationStatus,
                        'error_details' => $result_peserta['message'] ?? 'Unknown error',
                        'detail_peserta' => [
                            'original_status' => $result_peserta['data']['original_status'] ?? null,
                            'notification_status' => $result_peserta['data']['notification_status'] ?? null
                        ]
                    ];
                }

                if ($currentNumber < $totalData) {
                    usleep(100000); // 0.1 detik (dari 0.2)
                }
            }

            // Hitung total failed (yang gagal di step 1 saja)
            $total_failed = $failedCount;
            $processedCount = $successCount + $partialSuccessCount + $failedCount;
            return response()->json([
                'status' => true,
                'message' => 'Pengiriman notifikasi bulk selesai.',
                'summary' => [
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'status_filter' => $statusFilter,
                    'limit_applied' => $limit,
                    'total_data' => $totalData,
                    'success_count' => $successCount,
                    'partial_success_count' => $partialSuccessCount,
                    'failed_count' => $failedCount,
                    'skipped_count' => $skippedCount,
                    'processed_count' => $processedCount,
                    'success_rate' => $processedCount > 0 ? round(($successCount / $processedCount) * 100, 2) . '%' : '0%',
                    'delivery_rate' => $processedCount > 0 ? round((($successCount + $partialSuccessCount) / $processedCount) * 100, 2) . '%' : '0%',
                    'processing_time' => round(microtime(true) - LARAVEL_START, 2) . ' seconds'
                ],
                'filters_applied' => [
                    'sudahKirim_count' => count($sudahKirimNumbers),
                    'skip_rule' => 'Skip jika nomor di sudahKirim DAN status bukan PAID'
                ],
                'results' => $results
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper function untuk normalisasi nomor telepon
     */
    private function normalizePhoneNumber($phone)
    {
        if (empty($phone)) {
            return '';
        }
        
        // Hapus karakter non-digit
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Jika dimulai dengan 0, ganti dengan 62
        if (strpos($phone, '0') === 0) {
            $phone = '62' . substr($phone, 1);
        }
        
        // Jika dimulai dengan 8 (tanpa 0), tambahkan 62
        if (strpos($phone, '8') === 0 && strlen($phone) >= 10) {
            $phone = '62' . $phone;
        }
        
        return $phone;
    }

    public function sendNotifPendaftaranBaruManual($idPendaftaran)
    {
        try {
            // Query data pendaftaran dari database
            $data = DB::connection('mysql_secondary')
                ->table('pl_pendaftaran as pl')
                ->select(
                    'pl.id_pendaftaran',
                    'ps.nama_lengkap',
                    'ps.no_kontak',
                    'pl.kode_lokasi as city_school',
                    'pl.amount_received',
                    'pl.total_fee',
                    'pl.total_pembayaran'
                )
                ->join('pl_pendaftaran_peserta as ps', 'pl.id_pendaftaran', '=', 'ps.id_pendaftaran')
                ->where('ps.id_urutan', 1)
                ->where('pl.id_pendaftaran', $idPendaftaran)
                ->first();

            if (!$data) {
                return [
                    'status' => false,
                    'message' => 'Data pendaftaran tidak ditemukan',
                    'id_pendaftaran' => $idPendaftaran,
                    'data' => ['success' => false]
                ];
            }

            // Format variabel
            $namaLengkap = $data->nama_lengkap;
            $idPendaftaran = $data->id_pendaftaran;
            $noKontak = $data->no_kontak;
            $citySchool = $data->city_school;
            
            // Hitung total tagihan
            $biaya_real = $data->amount_received + $data->total_fee;
            $totalTagihan = $biaya_real <= 0 ? $data->total_pembayaran : $biaya_real;
            $totalTagihanFormatted = number_format($totalTagihan, 0, ',', '.');

            // Template pesan berdasarkan lokasi
            $message = $this->generateNotifPendaftaranMessage($namaLengkap, $idPendaftaran, $totalTagihanFormatted, $citySchool);

            // Kirim notifikasi
            $response = $this->send_notif($message, $noKontak);
            $responseData = json_decode($response, true);

            return [
                'status' => $responseData['status'] ?? false,
                'message' => $responseData['message'] ?? 'Unknown response',
                'data' => [
                    'success' => $responseData['status'] ?? false,
                    'id_pendaftaran' => $idPendaftaran,
                    'nama_lengkap' => $namaLengkap,
                    'no_kontak' => $noKontak,
                    'city_school' => $citySchool,
                    'total_tagihan' => $totalTagihanFormatted,
                    'original_total' => $totalTagihan
                ]
            ];

        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'id_pendaftaran' => $idPendaftaran,
                'data' => ['success' => false]
            ];
        }
    }

    /**
     * Helper function untuk generate pesan notifikasi pendaftaran
     */
    private function generateNotifPendaftaranMessage($namaLengkap, $idPendaftaran, $totalTagihanFormatted, $citySchool)
    {
        // Template dasar
        $message = "*[NOTIFIKASI ULANG - PALESTINE DAY 2026]* 

Kepada *$namaLengkap*,

Kami mengirimkan ulang notifikasi pendaftaran Anda untuk acara Fun Run & Fun Walk – Palestine Day 2026 🏃‍♂🏃‍♀🇵🇸

📌 *Detail Pendaftaran:*
- No. Registrasi: *$idPendaftaran*
- Nama Peserta: *$namaLengkap*";

    // Tambahkan informasi khusus Cimahi di sini
    if ($citySchool == 'CMH') {
        $message .= "

*📍 Informasi Khusus Lokasi Cimahi:*
- Pengambilan Racepack: Sesuai lokasi pendaftaran Cimahi
- Acara Puncak: Digabung dengan lokasi Bandung";
    }

    // Lanjutkan dengan bagian berikutnya
    $message .= "

*⚠️ Alasan Pengiriman Ulang:*
Terdapat gangguan teknis pada sistem notifikasi untuk periode pendaftaran 15-19 Januari 2026. Notifikasi ini dikirim untuk memastikan semua peserta menerima informasi dengan lengkap.

*📝 Status Pendaftaran Anda:*
- **Jika Anda SUDAH melakukan pembayaran:** Status Anda sudah tercatat dalam sistem. Mohon abaikan pesan ini.
- **Jika Anda BELUM melakukan pembayaran:** Silakan selesaikan pembayaran sebesar *Rp$totalTagihanFormatted* melalui:
  🔗 https://palestineday.sedekahrecehan.id/pendaftaran/histori/$idPendaftaran

Terima kasih atas partisipasi Anda dalam mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟

📞 Untuk informasi lebih lanjut, hubungi Panitia: 085117795472 (Admin PalestineDay 2026)

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";

    return $message;
}

    /**
     * Fungsi untuk mengirim notifikasi WhatsApp
     */
    private function send_notif($message, $no_wha)
    {
        $curl = curl_init();

        $apiKey = config('watzap.api_key');
        $numberKey = config('watzap.number_key');

        
        // Watzapp internal QLP System
        // $apiKey = 'Q3AD1UJTYOXP7A6R';
        // $numberKey = 'kfG2nnxZUvYZGBIu';

        // Watzapp internal Yayasan Rabbani
        // $apiKey = 'Q3AD1UJTYOXP7A6R';
        // $numberKey = '3GqY8cTozWHBVMli';

        $payload = [
            "api_key"    => $apiKey,
            "number_key" => $numberKey,
            "phone_no"   => $no_wha,
            "message"    => $message
        ];

        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.watzap.id/v1/send_message',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error) {
            return json_encode([
                "status" => false,
                "message" => "cURL Error: " . $error
            ]);
        }

        $decoded = json_decode($response, true);

        // Jika bukan JSON valid, kembalikan error mirip gaya Wablas
        if (json_last_error() !== JSON_ERROR_NONE) {
            return json_encode([
                "status" => false,
                "message" => "Invalid JSON response from Watzap API"
            ]);
        }

        // Normalisasi struktur ke gaya Wablas Pati
        $statusCode = $decoded['status'] ?? 500;

        $normalized = [
            "status" => in_array($statusCode, [200, 201]) ? true : false,
            "message" => $decoded['message'] ?? 'Unknown response',
            "data" => $decoded['data'] ?? null
        ];

        // Kembalikan dalam format JSON string seperti versi Pati
        return json_encode($normalized);
    }

    public function runCronNotifOneUser()
{
    $startDate = "2026-01-15 22:00:00";
    $endDate   = "2026-02-05 23:59:59";

    // Buat ngeintrupsi Cron
    $interrupt = true;

    // Buat ngeintrupsi Cron dan gak ngirim ke Tele
    $interrupt_no_tele = true;

    if ($interrupt) {
        $msg = [
            'status' => false,
            'message' => 'Cron Di interupsi sementara'
        ];
        if ($interrupt_no_tele) {
            return response()->json($msg);            
        } else {
            $teks = $this->formatTelegramMessage(
                "Cron Di interupsi sementara",
                [
                    'status' => 'Intrupsi',
                    'periode' => "{$startDate} → {$endDate}"
                ]
            );

            $this->sendNotifToTelegram($teks, 'Biasa');
            return response()->json($msg);
        }
    }

    try {

        // ============================================================
        // 0. CEK 5 DATA TERAKHIR — APAKAH SEMUA GAGAL?
        // ============================================================
        $last5 = DB::connection('mysql_secondary')
            ->table('pl_pendaftaran')
            ->where('ket_notif', 'LIKE', '%Gagal%')
            ->where('ket_notif', 'NOT LIKE', '%Invalid WhatsApp Number%')
            ->where('status_bayar', 'PAID')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'ASC')
            ->limit(5)
            ->get();

        if ($last5->count() == 5) {

            $alert = 
                "⚠️ *PERINGATAN CRON NOTIFIKASI*\n\n" .
                "Sistem mendeteksi *5 eksekusi terakhir  dan bukan Invalid WA Number, semuanya gagal*.\n" .
                "Mohon periksa sistem pengiriman notifikasi!\n\n" .
                "⏱️ " . now()->toDateTimeString();

            $this->sendNotifToTelegram($alert, 'Urgent');
        }

        // ============================================================
        // 1. CARI SATU PENDAFTARAN
        // ============================================================
        $pendaftaran = DB::connection('mysql_secondary')
            ->table('pl_pendaftaran')
            ->where('has_notif', 0)
            ->where('status_bayar', 'PAID')
            ->where(function ($q) {
                $q->whereNull('ket_notif')
                  ->orWhere('ket_notif', '');
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'ASC')
            ->first();

        if (!$pendaftaran) {

            $msg = [
                'status' => false,
                'message' => 'Tidak ada pendaftaran yang pending notifikasi'
            ];

            $teks = $this->formatTelegramMessage(
                "Tidak Ada Pendaftaran Pending",
                [
                    'status' => 'Tidak ada data',
                    'periode' => "{$startDate} → {$endDate}"
                ]
            );

            $this->sendNotifToTelegram($teks, 'Urgent');
            return response()->json($msg);
        }

        $id = $pendaftaran->id_pendaftaran;
        $tglDaftar = $pendaftaran->created_at;

        // ============================================================
        // 2. NOTIF PENDAFTARAN
        // ============================================================
        
        $skipA = true; //Skip Send A
        if (!$skipA) {
            $resA = $this->sendNotifPendaftaranBaruManual($id);
            $successA = $resA['status'] && ($resA['data']['success'] ?? false);

            if (!$successA) {

                DB::connection('mysql_secondary')
                    ->table('pl_pendaftaran')
                    ->where('id_pendaftaran', $id)
                    ->update([
                        'has_notif' => 0,
                        'ket_notif' => 'Gagal Notif Pendaftaran: ' . ($resA['message'] ?? 'Unknown')
                    ]);

                $final = [
                    'status' => false,
                    'step' => 'sendNotifPendaftaranBaruManual',
                    'id_pendaftaran' => $id,
                    'error' => $resA
                ];

                $teks = $this->formatTelegramMessage(
                    "🚫 Gagal Mengirim Notif Pendaftaran",
                    [
                        'ID' => $id,
                        'Tgl Daftar' => $tglDaftar,
                        'step' => 'sendNotifPendaftaranBaruManual',
                        'alasan' => $resA['message'] ?? 'Unknown'
                    ]
                );

                $this->sendNotifToTelegram($teks, 'Urgent');
                return response()->json($final);
            }
        } else {

            $teks = $this->formatTelegramMessage(
                "⚙️Mengabaikan sendNotifPendaftaranBaruManual ",
                [
                    'ID' => $id,
                    'Tgl Daftar' => $tglDaftar,
                    'step' => 'sendNotifPendaftaranBaruManual',
                    'alasan' => 'Hanya Mengirim Pesan Pembayaran Berhasil'
                ]
            );

            $this->sendNotifToTelegram($teks, 'Biasa');
        }

        usleep(200000); // delay 0.2 detik


        // ============================================================
        // 3. NOTIF PESERTA
        // ============================================================
        $resB = $this->sendNotifPesertaManually($id);
        $successB = $resB['status'] && ($resB['data']['success'] ?? false);

        if (!$successB) {

            DB::connection('mysql_secondary')
                ->table('pl_pendaftaran')
                ->where('id_pendaftaran', $id)
                ->update([
                    'has_notif' => 0,
                    'ket_notif' => 'Gagal Notif Peserta: ' . ($resB['message'] ?? 'Unknown')
                ]);

            $final = [
                'status' => false,
                'step' => 'sendNotifPesertaManually',
                'id_pendaftaran' => $id,
                'error' => $resB
            ];
            
            $teks = $this->formatTelegramMessage(
                "🚫 Gagal Mengirim Notif Peserta",
                [
                    'ID' => $id,
                    'Tgl Daftar' => $tglDaftar,
                    'step' => 'sendNotifPesertaManually',
                    'alasan' => $resB['message'] ?? 'Unknown'
                ]
            );

            $this->sendNotifToTelegram($teks, 'Urgent');
            return response()->json($final);
        }


        // ============================================================
        // 4. SUCCESS SEMUA
        // ============================================================
        DB::connection('mysql_secondary')
            ->table('pl_pendaftaran')
            ->where('id_pendaftaran', $id)
            ->update([
                'has_notif' => 1,
                'ket_notif' => 'OK'
            ]);

        if ($skipA) {
            $resA = [
                'status' => false,
                'message' => 'Diabaikan untuk pesan ini',
                'id_pendaftaran' => $id,
                'data' => ['success' => false]
            ];
        }

        $final = [
            'status' => true,
            'message' => 'Sukses mengirim notifikasi lengkap',
            'id_pendaftaran' => $id,
            'pendaftaran_result' => $resA,
            'peserta_result' => $resB
        ];

        $teks = $this->formatTelegramMessage(
            "✅ Sukses Mengirim Semua Notifikasi",
            [
                'ID' => $id,
                'Tgl Daftar' => $tglDaftar,
                'status' => 'OK',
                'pendaftaran' => $resA['data']['success'] ? 'Sukses' : 'Tidak/Diabaikan',
                'peserta' => $resB['data']['success'] ? 'Sukses' : 'Tidak'
            ]
        );

        $this->sendNotifToTelegram($teks);
        return response()->json($final);


    } catch (\Exception $e) {

        $err = [
            'status' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];

        $teks = $this->formatTelegramMessage(
            "🔥 ERROR Cron Notifikasi",
            [
                'error' => $e->getMessage(),
                'time' => now()
            ]
        );

        $this->sendNotifToTelegram($teks, 'Urgent');
        return response()->json($err, 500);
    }
}

public function runCronNotifBulk25()
{
    $maxIterations = 25;
    $results = [];
    $successCount = 0;
    $failCount = 0;
    
    for ($i = 1; $i <= $maxIterations; $i++) {
        try {
            // Panggil method yang sama
            $response = $this->runCronNotifOneUser();
            
            // Ambil data dari response
            $data = $response->getData(true);
            
            $results[] = [
                'iteration' => $i,
                'status' => $data['status'] ?? false,
                'message' => $data['message'] ?? 'No message',
                'id_pendaftaran' => $data['id_pendaftaran'] ?? null
            ];
            
            if ($data['status'] ?? false) {
                $successCount++;
            } else {
                $failCount++;
                
                // Jika tidak ada data, stop
                if (isset($data['message']) && 
                    str_contains($data['message'], 'Tidak ada pendaftaran')) {
                    break;
                }
            }
            
            // Delay pendek
            if ($i < $maxIterations) {
                sleep(5); // 5 detik
            }
            
        } catch (\Exception $e) {
            $results[] = [
                'iteration' => $i,
                'status' => false,
                'error' => $e->getMessage()
            ];
            $failCount++;
        }
    }
    
    // Kirim notifikasi summary ke Telegram
    $teks = $this->formatTelegramMessage(
        "📊 Batch Processing Complete",
        [
            'Total attempted' => $successCount + $failCount,
            'Success' => $successCount,
            'Failed' => $failCount,
            'Batch size' => $maxIterations
        ]
    );

    $this->sendNotifToTelegram($teks, 'Biasa');
    
    return response()->json([
        'batch_complete' => true,
        'total_attempted' => $i - 1,
        'success_count' => $successCount,
        'fail_count' => $failCount,
        'results' => $results
    ]);
}


private function formatTelegramMessage($title, $data = [])
{
    $msg = "🔔 *{$title}*\n";
    $msg .= "────────────────────\n";

    foreach ($data as $key => $value) {
        $key = ucfirst(str_replace('_', ' ', $key));
        $msg .= "• *{$key}*: {$value}\n";
    }

    return $msg;
}



    private function sendNotifToTelegram($text, $type = "Biasa")
    {
        $token = '8255970860:AAGCUV4eF86wGIpO41zepr_4uQIO0470T_k';

        // Chat ID berdasarkan data kamu
        $chatIds = [
            'Biasa'  => -5115135380,  // All Notif PLD2026
            'Urgent' => -5105721534,  // ERROR ONLY PLD2026
        ];

        $client = new \GuzzleHttp\Client();
        $url = "https://api.telegram.org/bot{$token}/sendMessage";

        // ========================
        // 1. Selalu kirim ke channel Biasa dulu
        // ========================
        $payloadBiasa = [
            'chat_id'    => $chatIds['Biasa'],
            'text'       => $text,
            'parse_mode' => 'Markdown',
        ];
        $client->post($url, ['form_params' => $payloadBiasa]);

        // ========================
        // 2. Jika urgent → kirim lagi ke ERROR ONLY
        // ========================
        if ($type === "Urgent") {
            $payloadUrgent = [
                'chat_id'    => $chatIds['Urgent'],
                'text'       => $text,
                'parse_mode' => 'Markdown',
            ];
            $client->post($url, ['form_params' => $payloadUrgent]);
        }
    }


    function send_notif_telegram($message, $chat_id)
    {
        $botToken = "8255970860:AAGCUV4eF86wGIpO41zepr_4uQIO0470T_k";

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

        $payload = [
            'chat_id' => $chat_id,
            'text'    => $message,
            'parse_mode' => 'HTML'
        ];

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error) {
            return [
                "status" => false,
                "message" => "Curl Error: " . $error
            ];
        }

        $decoded = json_decode($response, true);

        return [
            "status" => $decoded['ok'] ?? false,
            "message" => $decoded['description'] ?? 'Unknown response',
            "data" => $decoded['result'] ?? null
        ];
    }

    public function checkDonasi() {
        $dataAsli = DB::connection('mysql_secondary')
                    ->table('pl_pendaftaran')
                    ->select('id_pendaftaran', 'nominal_donasi')
                    ->where('status_bayar', '=', 'PAID')
                    ->get();

        $nominal_donasi_asli = $dataAsli->pluck('nominal_donasi')->sum();
        
        $dataSederec = DB::table('tbl_daftar_donasi')
                    ->select('reference', 'amount_received')
                    ->where('status', '=', 'PAID')
                    ->where('reference', 'LIKE', 'PLD%')
                    ->get();

        $nominal_donasi_sederec = $dataSederec->pluck('amount_received')->sum();

        // Mengambil collection id_pendaftaran dan reference
        $idPendaftaranCollection = $dataAsli->pluck('id_pendaftaran')->map(function($id) {
            return (string) $id;
        });
        
        $referenceCollection = $dataSederec->pluck('reference');

        // Mencari reference yang sama dengan id_pendaftaran
        $referenceSama = $referenceCollection->intersect($idPendaftaranCollection);
        $jumlahReferenceSama = $referenceSama->count();

        // Data yang match
        $dataMatch = $dataSederec->whereIn('reference', $referenceSama->toArray());

        // Data Asli yang Tidak Match
        $dataAsliTidakMatch = $dataAsli->whereNotIn('id_pendaftaran', $referenceSama->toArray());
        
        // HITUNG NOMINAL DONASI DARI DATA ASLI YANG TIDAK MATCH
        $nominal_asli_tidak_match = $dataAsliTidakMatch->sum('nominal_donasi');

        // Data Sederec yang Tidak Match
        $dataSederecTidakMatch = $dataSederec->whereNotIn('reference', $referenceSama->toArray());
        
        // HITUNG NOMINAL DARI DATA SEDEREC YANG TIDAK MATCH
        $nominal_sederec_tidak_match = $dataSederecTidakMatch->sum('amount_received');

        return response()->json([
            'success' => true,
            'message' => 'Data donasi ditemukan',
            'statistik' => [
                'total_data_asli' => $dataAsli->count(),
                'total_data_sederec' => $dataSederec->count(),
                'jumlah_reference_sama' => $jumlahReferenceSama,
                
                // Statistik Data Asli
                'data_asli_match' => $dataMatch->count(),
                'data_asli_tidak_match' => $dataAsliTidakMatch->count(),
                
                // Statistik Data Sederec
                'data_sederec_match' => $dataMatch->count(),
                'data_sederec_tidak_match' => $dataSederecTidakMatch->count(),
            ],
            'nominal' => [
                // Nominal Total
                'nominal_donasi_asli' => $nominal_donasi_asli,
                'nominal_donasi_sederec' => $nominal_donasi_sederec,
                'selisih_donasi_total' => $nominal_donasi_asli - $nominal_donasi_sederec,
                
                // Nominal Match
                'nominal_match' => $dataMatch->sum('amount_received'),
                
                // NOMINAL TIDAK MATCH
                'nominal_asli_tidak_match' => $nominal_asli_tidak_match,
                'nominal_sederec_tidak_match' => $nominal_sederec_tidak_match,
                'selisih_nominal_tidak_match' => $nominal_asli_tidak_match - $nominal_sederec_tidak_match,
            ],
            // Detail Data Asli Tidak Match (dengan nominal)
            'data_asli_tidak_match_detail' => $dataAsliTidakMatch->map(function($item) {
                return [
                    'id_pendaftaran' => $item->id_pendaftaran,
                    'nominal_donasi' => $item->nominal_donasi,
                    'status' => 'Tidak ditemukan di tabel sederec'
                ];
            })->values(),
            
            // Detail Data Sederec Tidak Match
            'data_sederec_tidak_match_detail' => $dataSederecTidakMatch->map(function($item) {
                return [
                    'reference' => $item->reference,
                    'amount_received' => $item->amount_received,
                    'status' => 'Tidak ditemukan di data asli'
                ];
            })->values(),
        ], 200);
    }

    public function checkDonasiDetail() {
        // Ambil data asli yang tidak match dengan reference
        $dataAsli = DB::connection('mysql_secondary')
                    ->table('pl_pendaftaran')
                    ->select('id_pendaftaran', 'nominal_donasi')
                    ->where('status_bayar', '=', 'PAID')
                    ->get();

        $dataSederec = DB::table('tbl_daftar_donasi')
                    ->select('reference', 'amount_received')
                    ->where('status', '=', 'PAID')
                    ->where('reference', 'LIKE', 'PLD%')
                    ->get();

        // Ambil reference yang match
        $referenceMatch = $dataSederec->pluck('reference')
                            ->intersect($dataAsli->pluck('id_pendaftaran')->map(function($id) {
                                return (string) $id;
                            }));

        // Ambil ID pendaftaran yang tidak match
        $idTidakMatch = $dataAsli->reject(function($item) use ($referenceMatch) {
                            return $referenceMatch->contains((string) $item->id_pendaftaran);
                        })->pluck('id_pendaftaran');

        // JOIN dengan tabel pl_pendaftaran_peserta untuk mendapatkan data peserta
        $dataPesertaTidakMatch = DB::connection('mysql_secondary')
            ->table('pl_pendaftaran')
            ->select(
                'pl_pendaftaran_peserta.nama_lengkap as nama_lengkap',
                'pl_pendaftaran.tgl_konfirmasi as tgl_donasi',
                'pl_pendaftaran.via_bayar as via_bayar',
                'pl_pendaftaran.nominal_donasi as nominal',
                DB::raw('1 as kategori'),
                DB::raw('18 as id_peruntukan'),
                'pl_pendaftaran.doa as doa',
                'pl_pendaftaran_peserta.no_kontak as no_hp',
                'pl_pendaftaran.status_bayar as status',
                'pl_pendaftaran.tgl_konfirmasi as tgl_konfirmasi',
                'pl_pendaftaran.reference as reference',
                'pl_pendaftaran.tripay_ref as tripay_ref',
                DB::raw('0 as total_fee'),
                'pl_pendaftaran.nominal_donasi as amount_received',
                DB::raw('1 as has_notif'),
                'pl_pendaftaran.tgl_konfirmasi as created_at',
                'pl_pendaftaran.tgl_konfirmasi as updated_at',
            )
            ->join('pl_pendaftaran_peserta', 'pl_pendaftaran.id_pendaftaran', '=', 'pl_pendaftaran_peserta.id_pendaftaran')
            ->whereIn('pl_pendaftaran.id_pendaftaran', $idTidakMatch)
            ->where('pl_pendaftaran.status_bayar', '=', 'PAID')
            ->where('pl_pendaftaran_peserta.id_urutan', '=', '1')
            ->get();

        // Hitung total nominal dari data yang tidak match
        $nominal_asli_tidak_match = $dataPesertaTidakMatch->sum('nominal');

        return response()->json([
            'success' => true,
            'message' => 'Data donasi tidak match dengan detail peserta',
            'statistik' => [
                'total_data_tidak_match' => $dataPesertaTidakMatch->count(),
                'total_nominal_tidak_match' => $nominal_asli_tidak_match,
            ],
            'data_detail_peserta' => $dataPesertaTidakMatch,
            
            // Jika ingin mengelompokkan berdasarkan peserta
            // 'data_per_peserta' => $dataPesertaTidakMatch->groupBy('nama_peserta')->map(function($items) {
            //     return [
            //         'total_donasi' => $items->sum('nominal_donasi'),
            //         'jumlah_transaksi' => $items->count(),
            //         'detail_transaksi' => $items
            //     ];
            // }),
        ], 200);
    }
}