<?php

namespace App\Http\Controllers;

use App\Services\PrayerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;

class PrayerController extends Controller
{
    protected $prayerService;
    
    public function __construct(PrayerService $prayerService)
    {
        $this->prayerService = $prayerService;
    }
    
    /**
     * GET /api/v1/prayer-schedule
     */
    public function getSchedule(Request $request)
    {

        $clean = [];

        foreach ($request->query() as $key => $value) {
            if (str_contains($key, '?')) {
                $realKey = substr($key, strrpos($key, '?') + 1);
                $clean[$realKey] = $value;
            } else {
                $clean[$key] = $value;
            }
        }

        // hapus semua lalu isi ulang dengan yang sudah bersih
        $request->replace($clean);

        // Validasi basic
        $validator = Validator::make($request->all(), [
            'tgl' => 'nullable|date_format:Y-m-d',
            'lat' => 'nullable|numeric|between:-90,90',
            'long' => 'nullable|numeric|between:-180,180',
            'city_id' => 'nullable|string',
            'city' => 'nullable|string',
            'school_id' => 'nullable|string'
        ]);

        // dd($request->all());
        
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }
        
        // LANGSUNG PANGGIL SERVICE
        return $this->prayerService->getPrayerSchedule($request);
    }

    /**
     * GET /api/v1/schools
     * 
     * Mengembalikan daftar lokasi sekolah dengan koordinatnya
     */
    public function getSchools()
    {
        $schools = [
            'jakarta' => ['lat' => -6.2088, 'lon' => 106.8456, 'id' => '1301', 'sekolah' => 'Sekolah Rabbani Jakarta', 'nama' => 'KOTA ADM. JAKARTA PUSAT'],
            'bandung' => ['lat' => -6.9175, 'lon' => 107.6191, 'id' => '1219', 'sekolah' => 'Sekolah Rabbani Bandung', 'nama' => 'KOTA BANDUNG'],
            'sumedang' => ['lat' => -6.8586, 'lon' => 107.9164, 'id' => '1217', 'sekolah' => 'Sekolah Rabbani Sumedang', 'nama' => 'KAB. SUMEDANG'],
            'cimahi' => ['lat' => -6.8841, 'lon' => 107.5413, 'id' => '1223', 'sekolah' => 'Sekolah Rabbani Cimahi', 'nama' => 'KOTA CIMAHI'],
            'purwakarta' => ['lat' => -6.5649, 'lon' => 107.4329, 'id' => '1214', 'sekolah' => 'Sekolah Rabbani Purwakarta', 'nama' => 'KAB. PURWAKARTA'],
            'subang' => ['lat' => -6.5628, 'lon' => 107.7589, 'id' => '1215', 'sekolah' => 'Sekolah Rabbani Subang', 'nama' => 'KAB. SUBANG'],
            'depok' => ['lat' => -6.4025, 'lon' => 106.7942, 'id' => '1225', 'sekolah' => 'Sekolah Rabbani Depok', 'nama' => 'KOTA DEPOK'],
            'cirebon' => ['lat' => -6.7320, 'lon' => 108.5523, 'id' => '1207', 'sekolah' => 'Sekolah Rabbani Cirebon', 'nama' => 'KOTA CIREBON'],
        ];

        $data = collect($schools)->map(function ($item, $slug) {
            return array_merge(['slug' => $slug], $item);
        });

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }


}