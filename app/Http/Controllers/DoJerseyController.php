<?php

namespace App\Http\Controllers;

use App\Models\DoJersey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DoJerseyController extends Controller
{
    /**
     * Simpan data DO Jersey dari API eksternal
     * Format data sama dengan API lama
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function simpanDataDoJersey(Request $request)
    {
        try {
            // Validasi input (sesuai format dari data_do_suho.php)
            $validator = Validator::make($request->all(), [
                'id_do' => 'required|string|max:100',
                'id_po' => 'required|string|max:100',
                'kd_barang_fn' => 'required|string|max:50',
                'qty_do' => 'required|integer|min:1',
                'total_qty' => 'nullable|integer|min:0',
                'received_time' => 'nullable|date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            $noPO = $request->input('id_po');
            $noDo = $request->input('id_do');
            $barcode = $request->input('kd_barang_fn');
            $qtyDo = $request->input('qty_do');
            $receivedTime = $request->input('received_time') ?: now();

            // Validasi panjang barcode minimal 22 karakter
            if (strlen($barcode) < 22) {
                return response()->json([
                    'success' => false,
                    'message' => 'Barcode terlalu pendek (minimal 22 karakter)',
                    'data' => [
                        'barcode' => $barcode,
                        'length' => strlen($barcode)
                    ]
                ], 400);
            }

            // Ambil 22 Karakter dari Barcode SUHO
            $barcode_22 = substr($barcode, 0, 22);

            // Validasi tambahan: pastikan noPO mengandung PO/YYS/PLD/
            if (strpos($noPO, 'PO/YYS/PLD/') === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID PO tidak sesuai format Jersey (harus mengandung PO/YYS/PLD/)'
                ], 400);
            }

            // CEK DUPLIKASI: Cari apakah data dengan kombinasi yang sama persis sudah ada
            $existingRecord = DoJersey::where('no_do', $noDo)
                ->where('no_po', $noPO)
                ->where('barcode', $barcode_22)
                ->where('barcode_suho', $barcode)
                ->where('total_qty', $qtyDo)
                ->first();

            if ($existingRecord) {
                // Jika data sudah ada, return success dengan pesan khusus
                return response()->json([
                    'success' => true,
                    'message' => 'Data DO Jersey sudah ada (duplikat, tidak disimpan lagi)',
                    'data' => [
                        'id' => $existingRecord->id,
                        'no_do' => $existingRecord->no_do,
                        'no_po' => $existingRecord->no_po,
                        'barcode' => $existingRecord->barcode_22,
                        'barcode_suho' => $existingRecord->barcode,
                        'total_qty' => $existingRecord->total_qty,
                        'received_do_at' => $existingRecord->received_do_at,
                        'created_at' => $existingRecord->created_at
                    ],
                    'is_duplicate' => true
                ], 200);
            }

            // Buat record baru
            $doJersey = DoJersey::create([
                'no_do' => $noDo,
                'no_po' => $noPO,
                'barcode' => $barcode_22,
                'barcode_suho' => $barcode,
                'total_qty' => $qtyDo,
                'received_do_at' => $receivedTime,
                'is_confirmed' => false,
                'confirmed_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data DO Jersey berhasil disimpan',
                'data' => [
                    'id' => $doJersey->id,
                    'no_do' => $doJersey->no_do,
                    'no_po' => $doJersey->no_po,
                    'barcode' => $doJersey->barcode_22,
                    'barcode_suho' => $doJersey->barcode,
                    'total_qty' => $doJersey->total_qty,
                    'received_do_at' => $doJersey->received_do_at,
                    'created_at' => $doJersey->created_at
                ],
                'is_duplicate' => false
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan internal server',
                'error' => env('APP_DEBUG') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Endpoint untuk testing koneksi
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function testConnection()
    {
        return response()->json([
            'success' => true,
            'message' => 'API Do Jersey berjalan dengan baik',
            'timestamp' => now()->toDateTimeString(),
            'endpoint' => 'https://palestineday.sedekahrecehan.id/api/simpan_data_do_jersey',
            'format_data' => [
                'id_do' => 'Nomor DO (string)',
                'id_po' => 'Nomor PO (string, harus mengandung PO/YYS/PLD/)',
                'kd_barang_fn' => 'Barcode (string)',
                'qty_do' => 'Quantity (integer)',
                'total_qty' => 'Total Quantity (integer, optional)',
                'received_time' => 'Timestamp (optional)'
            ]
        ]);
    }
}