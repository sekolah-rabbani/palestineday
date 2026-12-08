<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\PendaftaranPeserta;
use App\Models\DaftarDonasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\QrCodeService;

class TripayCallbackController extends Controller
{
    protected $privateKey;
    protected $qrCodeService;

    public function __construct()
    {
        $this->privateKey = config('services.tripay.private_key');
        $this->qrCodeService = new QrCodeService();
    }

    public function handle(Request $request)
    {
        // dd($request);
        // Log callback data untuk debugging
        // Log::info('Tripay Callback Headers:', $request->headers->all());
        // Log::info('Tripay Callback Body:', $request->all());

        $callbackSignature = $request->server('HTTP_X_CALLBACK_SIGNATURE');
        $json = $request->getContent();
        $signature = hash_hmac('sha256', $json, $this->privateKey);

        // Validasi signature
        if ($signature !== (string) $callbackSignature) {
            // Log::warning('Invalid Tripay callback signature', [
            //     'expected' => $signature,
            //     'received' => $callbackSignature
            // ]);
            return Response::json([
                'success' => false,
                'message' => 'Invalid signature',
            ]);
        }

        // Validasi callback event
        if ('payment_status' !== (string) $request->server('HTTP_X_CALLBACK_EVENT')) {
            // Log::warning('Unrecognized callback event', [
            //     'event' => $request->server('HTTP_X_CALLBACK_EVENT')
            // ]);
            return Response::json([
                'success' => false,
                'message' => 'Unrecognized callback event, no action was taken',
            ]);
        }

        // Parse JSON data
        $data = json_decode($json);

        if (JSON_ERROR_NONE !== json_last_error()) {
            // Log::error('Invalid JSON from Tripay', [
            //     'json_error' => json_last_error_msg(),
            //     'raw_data' => $json
            // ]);
            return Response::json([
                'success' => false,
                'message' => 'Invalid data sent by tripay',
            ]);
        }

        $merchantRef = $data->merchant_ref;
        $tripayReference = $data->reference;
        $status = strtoupper((string) $data->status);
        $isClosedPayment = $data->is_closed_payment;

        // Gunakan data financial langsung dari Tripay
        $amountReceived = $data->amount_received ?? 0; // Nominal bersih yang diterima
        $totalFee = $data->total_fee ?? 0; // Total biaya admin
        $paidAmount = $data->amount ?? 0; // Total yang dibayar customer
        $feeMerchant = $data->fee_merchant ?? 0; // Fee merchant
        $feeCustomer = $data->fee_customer ?? 0; // Fee customer

        // Log::info('Processing Tripay callback', [
        //     'merchant_ref' => $merchantRef,
        //     'tripay_reference' => $tripayReference,
        //     'status' => $status,
        //     'is_closed_payment' => $isClosedPayment,
        //     'paid_amount' => $paidAmount,
        //     'amount_received' => $amountReceived,
        //     'total_fee' => $totalFee,
        //     'fee_merchant' => $feeMerchant,
        //     'fee_customer' => $feeCustomer
        // ]);

        // Pastikan payment sudah closed
        if ($isClosedPayment === 1) {
            DB::beginTransaction();
            
            try {
                $pendaftaran = Pendaftaran::where('id_pendaftaran', $merchantRef)
                    ->where('status_bayar', 'PENDING')
                    ->first();

                $peserta = PendaftaranPeserta::where('id_pendaftaran', $merchantRef)->where('id_urutan', '1')->first();
                $nama_lengkap = ucwords($peserta->nama_lengkap);
                $no_kontak = $peserta->no_kontak;

                if (!$pendaftaran) {
                    // Log::warning('Pendaftaran not found or already processed', [
                    //     'merchant_ref' => $merchantRef,
                    //     'status' => $status
                    // ]);
                    return Response::json([
                        'success' => false,
                        'message' => 'No pending registration found: ' . $merchantRef,
                    ]);
                }

                // Update data menggunakan nilai langsung dari Tripay
                $updateData = [
                    'tripay_ref' => $tripayReference,
                    'total_fee' => $totalFee, // Langsung dari Tripay
                    'amount_received' => $amountReceived // Langsung dari Tripay
                ];

                $total_bayar = $amountReceived + $totalFee;
                $total_bayar = number_format($total_bayar, 0, ',', '.');

                switch ($status) {
                    case 'PAID':
                        $updateData['status_bayar'] = 'PAID';
                        $updateData['tgl_konfirmasi'] = now();
                        
                        $pendaftaran->update($updateData);

                        // GENERATE QR CODE DI SINI SAAT STATUS PAID
                        $this->qrCodeService->generateForPendaftaran($pendaftaran);
                        
                        // Log::info('Payment marked as PAID', [
                        //     'merchant_ref' => $merchantRef,
                        //     'tripay_ref' => $tripayReference,
                        //     'paid_amount' => $paidAmount,
                        //     'amount_received' => $amountReceived,
                        //     'total_fee' => $totalFee
                        // ]);

                        $tgl_donasi = $pendaftaran->created_at;
                        $via_bayar = $pendaftaran->via_bayar;
                        $nominal_donasi = (int) $pendaftaran->nominal_donasi;
                        $doa = $pendaftaran->doa;
                        $tripayReference = $pendaftaran->tripay_ref;
                        $reference = $pendaftaran->reference;
                        DaftarDonasi::create([
                            'nama_lengkap' => $nama_lengkap,
                            'tgl_donasi' => $tgl_donasi,
                            'via_bayar' => $via_bayar,
                            'nominal' => $nominal_donasi, 
                            'kategori' => '1', 
                            'id_peruntukan' => '18', 
                            'doa' => $doa,
                            'no_hp' => $no_kontak,
                            'status' => 'PAID',
                            'tgl_konfirmasi' => now(),
                            'reference' => $reference,
                            'tripay_ref' => $tripayReference,
                            'total_fee' => 0,
                            'amount_received' => $nominal_donasi,
                            'has_notif' => 1,
                            'is_manual' => 0
                        ]);
                        
                        $message_paid = "
✅ Pembayaran Pendaftaran Berhasil

Terima kasih *$nama_lengkap* 🙏
Kami telah menerima pembayaran biaya pendaftaran sebesar *Rp$total_bayar*.

Status pendaftaran Anda kini resmi tercatat dalam sistem Fun Run & Fun Walk Palestine Day 2026.

Silakan mengakses tautan berikut untuk mendapatkan QR Code yang akan digunakan untuk pengambilan Racepack pada hari yang ditentukan:
🔗 https://palestineday.sedekahrecehan.id/pendaftaran/histori/$merchantRef

📞 Untuk informasi lebih lanjut atau pertanyaan, silakan menghubungi Panitia di nomor 085117795472 (Admin PalestineDay 2026).

Terima kasih atas partisipasi Anda dalam mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";
                        $this->send_notif($message_paid, $no_kontak, $merchantRef);
                        break;
                    
                    case 'UNPAID':
                        $updateData['status_bayar'] = 'UNPAID';
                        $updateData['tgl_konfirmasi'] = now();
                        
                        $pendaftaran->update($updateData);
                        
                        // Log::info('Payment marked as UNPAID', [
                        //     'merchant_ref' => $merchantRef,
                        //     'tripay_ref' => $tripayReference,
                        //     'paid_amount' => $paidAmount,
                        //     'amount_received' => $amountReceived,
                        //     'total_fee' => $totalFee
                        // ]);
                        break;

                    case 'EXPIRED':
                        $updateData['status_bayar'] = 'EXPIRED';
                        $updateData['tgl_konfirmasi'] = now();
                        $pendaftaran->update($updateData);
                        
                        // Log::info('Payment marked as EXPIRED', [
                        //     'merchant_ref' => $merchantRef,
                        //     'tripay_ref' => $tripayReference
                        // ]);
                        
                        $message_expired = "
❌ Pembayaran Pendaftaran Telah Kedaluwarsa

Mohon maaf *$nama_lengkap* 🙏
Pembayaran biaya pendaftaran sebesar *Rp$total_bayar* untuk:

📌 No. Registrasi Peserta: *$merchantRef*
📌 Nama Peserta: *$nama_lengkap*

Status pendaftaran Anda kini telah kedaluwarsa.
Silakan melakukan pendaftaran ulang dan menyelesaikan pembayaran biaya pendaftaran agar dapat kembali terdaftar sebagai peserta.

📞 Untuk informasi lebih lanjut atau pertanyaan, silakan menghubungi Panitia di nomor 085117795472 (Admin PalestineDay 2026).

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";
                        $this->send_notif($message_expired, $no_kontak, $merchantRef);
                        break;

                    case 'FAILED':
                        $updateData['status_bayar'] = 'FAILED';
                        $updateData['tgl_konfirmasi'] = now();
                        $pendaftaran->update($updateData);
                        
                        // Log::info('Payment marked as FAILED', [
                        //     'merchant_ref' => $merchantRef,
                        //     'tripay_ref' => $tripayReference
                        // ]);
                        $message_failed = "
❌ Pembayaran Pendaftaran Gagal

Mohon maaf *$nama_lengkap* 🙏
Pembayaran biaya pendaftaran sebesar *Rp$total_bayar* untuk:

📌 No. Registrasi Peserta: *$merchantRef*
📌 Nama Peserta: *$nama_lengkap*

Status pendaftaran gagal.
📞 Lakukan konfirmasi untuk mengecek status lebih detail, silakan menghubungi Panitia di nomor 085117795472 (Admin PalestineDay 2026).

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";
                        $this->send_notif($message_failed, $no_kontak, $merchantRef);
                        break;

                    default:
                        // Log::warning('Unrecognized payment status', [
                        //     'status' => $status,
                        //     'merchant_ref' => $merchantRef
                        // ]);
                        return Response::json([
                            'success' => false,
                            'message' => 'Unrecognized payment status: ' . $status,
                        ]);
                }

                DB::commit();

                // Log::info('Callback processed successfully', [
                //     'merchant_ref' => $merchantRef,
                //     'status' => $status,
                //     'tripay_ref' => $tripayReference,
                //     'paid_amount' => $paidAmount,
                //     'amount_received' => $amountReceived,
                //     'total_fee' => $totalFee
                // ]);

                return Response::json(['success' => true]);

            } catch (\Exception $e) {
                DB::rollBack();
                
                // Log::error('Callback processing error', [
                //     'message' => $e->getMessage(),
                //     'file' => $e->getFile(),
                //     'line' => $e->getLine(),
                //     'merchant_ref' => $merchantRef
                // ]);

                return Response::json([
                    'success' => false,
                    'message' => 'Processing error: ' . $e->getMessage(),
                ], 500);
            }
        }

        // Log::info('Payment not closed, no action taken', [
        //     'merchant_ref' => $merchantRef,
        //     'is_closed_payment' => $isClosedPayment
        // ]);

        return Response::json([
            'success' => false,
            'message' => 'Payment not closed yet',
        ]);
    }

    /**
     * Method untuk melihat struktur data callback (untuk debugging)
     */
    public function debugCallback(Request $request)
    {
        // Log::info('DEBUG - Full callback data:', [
        //     'headers' => $request->headers->all(),
        //     'body' => $request->all(),
        //     'raw_content' => $request->getContent()
        // ]);

        return Response::json([
            'success' => true,
            'message' => 'Callback data logged for debugging',
            'data_received' => $request->all(),
            'raw_content' => $request->getContent()
        ]);
    }

    function getTripayTransactionDetail($reference)
    {
        $apiKey = 'i56c4GaSQp258bDDPgRCaErSQ3bfLmurfSXhTNHk';
        $privateKey = 'O50b0-IC2hh-ui6hj-ky9im-SGZS4';
        $merchantCode = 'T7619';
        
        $baseUrl = 'https://tripay.co.id/api/';
        $url = $baseUrl . 'transaction/detail?reference=' . urlencode($reference);
        
        // Init cURL
        $ch = curl_init();
        
        // cURL options
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FAILONERROR => true,
        ]);
        
        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        // Handle errors
        if ($error) {
            return [
                'success' => false,
                'error' => true,
                'message' => 'cURL Error: ' . $error,
                'http_code' => $httpCode
            ];
        }
        
        // Decode response
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => true,
                'message' => 'JSON Parse Error: ' . json_last_error_msg(),
                'raw_response' => $response
            ];
        }
        
        // Check if API returned success
        if (!isset($data['success'])) {
            return [
                'success' => false,
                'error' => true,
                'message' => 'Invalid API response format',
                'response' => $data
            ];
        }
        
        if (!$data['success']) {
            return [
                'success' => false,
                'error' => true,
                'message' => $data['message'] ?? 'Unknown API error',
                'response' => $data
            ];
        }
        
        // Success - format the data
        $transaction = $data['data'] ?? [];
        
        // Format data untuk kebutuhan aplikasi
        $formattedData = [
            'success' => true,
            'error' => false,
            'data' => [
                // Basic info
                'reference' => $transaction['reference'] ?? null,
                'merchant_ref' => $transaction['merchant_ref'] ?? null,
                'payment_method' => $transaction['payment_method'] ?? null,
                'payment_name' => $transaction['payment_name'] ?? null,
                
                // Customer info
                'customer_name' => $transaction['customer_name'] ?? null,
                'customer_email' => $transaction['customer_email'] ?? null,
                'customer_phone' => $transaction['customer_phone'] ?? null,
                
                // Amount info
                'amount' => $transaction['amount'] ?? 0,
                'fee_merchant' => $transaction['fee_merchant'] ?? 0,
                'fee_customer' => $transaction['fee_customer'] ?? 0,
                'total_fee' => $transaction['total_fee'] ?? 0,
                'amount_received' => $transaction['amount_received'] ?? 0,
                
                // Payment info
                'pay_code' => $transaction['pay_code'] ?? null, // Untuk VA/Retail
                'pay_url' => $transaction['pay_url'] ?? null,
                'checkout_url' => $transaction['checkout_url'] ?? null,
                
                // Status info
                'status' => $transaction['status'] ?? null,
                'status_display' => $this->getTripayStatusDisplay($transaction['status'] ?? ''),
                'request_date' => $transaction['created_at'] ?? null,
                'expired_time' => $transaction['expired_time'] ?? null,
                'expired_time_formatted' => isset($transaction['expired_time']) 
                    ? date('d/m/Y H:i:s', $transaction['expired_time']) 
                    : null,
                'paid_at' => $transaction['paid_at'] ?? null,
                'paid_at_formatted' => isset($transaction['paid_at']) 
                    ? date('d/m/Y H:i:s', $transaction['paid_at']) 
                    : null,
                
                // Additional data
                'order_items' => $transaction['order_items'] ?? [],
                'instructions' => $transaction['instructions'] ?? [],
                
                // Raw data jika diperlukan
                'raw_data' => $transaction
            ]
        ];
        
        return $formattedData;
    }

    // Helper function untuk display status
    function getTripayStatusDisplay($status)
    {
        $statusMap = [
            'UNPAID' => 'Menunggu Pembayaran',
            'PAID' => 'Sudah Dibayar',
            'EXPIRED' => 'Kadaluarsa',
            'FAILED' => 'Gagal',
            'REFUND' => 'Dikembalikan',
            'CANCELED' => 'Dibatalkan',
        ];
        
        return $statusMap[$status] ?? $status;
    }

    function send_notif($message, $no_wha, $pendaftaranId)
    {
        $curl = curl_init();
        $apiKey = config('watzap.api_key');
        $numberKey = config('watzap.number_key');

        // Watzapp internal QLP System
        // $apiKey = 'Q3AD1UJTYOXP7A6R';
        // $numberKey = 'MnkM5CqSKDzoV8pU';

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

            // Update DB
            Pendaftaran::where('id_pendaftaran', $pendaftaranId)->update([
                'has_notif' => 0,
                'ket_notif' => "[Callback] cURL Error: " . $error,
            ]);

            // Kirim Telegram - ERR
            $this->sendNotifToTelegram(
                "❌ *[Callback] Notif Gagal Mengirim WA*\nID: `{$pendaftaranId}`\nError: `{$error}`",
                "Urgent"
            );

            return json_encode([
                "status" => false,
                "message" => "cURL Error: " . $error
            ]);
        }

        $decoded = json_decode($response, true);

        // Jika bukan JSON valid, kembalikan error mirip gaya Wablas
        if (json_last_error() !== JSON_ERROR_NONE) {

            Pendaftaran::where('id_pendaftaran', $pendaftaranId)->update([
                'has_notif' => 0,
                'ket_notif' => "[Callback] Invalid JSON response from Watzap API",
            ]);

            $this->sendNotifToTelegram(
                "❌ *[Callback] Invalid JSON dari Watzap API*\nID: `{$pendaftaranId}`\nRaw: ```{$response}```",
                "Urgent"
            );

            return json_encode([
                "status" => false,
                "message" => "Invalid JSON response from Watzap API"
            ]);
        }

        // Normalisasi struktur ke gaya Wablas Pati
        $statusCode = $decoded['status'] ?? 500;
        $success = in_array($statusCode, [200, 201]);

        // ====================================================
        // UPDATE TABLE PENDAFTARAN
        // ====================================================
        Pendaftaran::where('id_pendaftaran', $pendaftaranId)->update([
            'has_notif' => $success ? 1 : 0,
            'ket_notif' => "[Callback] " . ($decoded['message'] ?? "Unknown response"),
        ]);


        // ====================================================
        // KIRIM TELEGRAM
        // ====================================================
        if ($success) {
            $this->sendNotifToTelegram(
                "✅ *[Callback] Notif WA Berhasil Dikirim*\nID: `{$pendaftaranId}`\nNo: `{$no_wha}`",
                "Biasa"
            );
        } else {
            $this->sendNotifToTelegram(
                "❌ *[Callback] Notif Gagal Mengirim WA*\nID: `{$pendaftaranId}`\nNo: `{$no_wha}`\nError: {$decoded['message']}",
                "Urgent"
            );
        }

        $normalized = [
            "status" => in_array($statusCode, [200, 201]) ? true : false,
            "message" => $decoded['message'] ?? 'Unknown response',
            "data" => $decoded['data'] ?? null
        ];

        // Kembalikan dalam format JSON string seperti versi Pati
        return json_encode($normalized);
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
}