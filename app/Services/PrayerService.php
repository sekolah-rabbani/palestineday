<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class PrayerService
{
    private $myQuranApi = 'https://api.myquran.com/v2/sholat';
    private $cityData;
    
    public function __construct()
    {
        // Data kota dari myQuran
        $this->cityData = [
            'jakarta' => ['lat' => -6.2088, 'lon' => 106.8456, 'id' => '1301', 'nama' => 'KOTA ADM. JAKARTA PUSAT'],
            'bandung' => ['lat' => -6.9175, 'lon' => 107.6191, 'id' => '1219', 'nama' => 'KOTA BANDUNG'],
            'sumedang' => ['lat' => -6.8586, 'lon' => 107.9164, 'id' => '1217', 'nama' => 'KAB. SUMEDANG'],
            'cimahi' => ['lat' => -6.8841, 'lon' => 107.5413, 'id' => '1223', 'nama' => 'KOTA CIMAHI'],
            'purwakarta' => ['lat' => -6.5649, 'lon' => 107.4329, 'id' => '1214', 'nama' => 'KAB. PURWAKARTA'],
            'subang' => ['lat' => -6.5628, 'lon' => 107.7589, 'id' => '1215', 'nama' => 'KAB. SUBANG'],
            'depok' => ['lat' => -6.4025, 'lon' => 106.7942, 'id' => '1225', 'nama' => 'KOTA DEPOK'],
            'cirebon' => ['lat' => -6.7320, 'lon' => 108.5523, 'id' => '1207', 'nama' => 'KOTA CIREBON'],
        ];
    }
    
    /**
     * GET /api/prayer-schedule
     * Request:
     * - tgl (optional): YYYY-MM-DD
     * - lat, long (optional, harus berpasangan)
     * - city_id (optional, jika lat/long null maka wajib)
     * - city (optional, jika city_id null maka wajib)
     */
   public function getPrayerSchedule($request)
    {
        try {
            // ============ STEP 1: VALIDASI REQUEST ============
            $validation = $this->validateRequest($request);
            
            if ($validation['error']) {
                return $this->errorResponse($validation['message'], 400);
            }
            
            // ============ STEP 2: TENTUKAN CITY ID ============
            $cityId = $this->determineCityId($request, $validation['method']);
            
            if (!$cityId) {
                return $this->errorResponse(
                    'Tidak dapat menentukan lokasi. Coba gunakan city_id langsung.', 
                    404
                );
            }
            
            // ============ STEP 3: TENTUKAN TANGGAL ============
            $date = $this->determineDate($request->tgl ?? null);
            
            $isNextDay = false;
            
            // hanya berlaku kalau request tgl adalah hari ini
            if ($date->isSameDay(\Carbon\Carbon::now())) {

                // ambil jadwal berdasarkan tanggal awal dulu
                $todaySchedule = $this->fetchFromMyQuran($cityId, $date);

                if (isset($todaySchedule['isya'])) {
                    $now = \Carbon\Carbon::now();

                    // parse jam isya (format HH:mm)
                    $isyaTime = \Carbon\Carbon::createFromFormat(
                        'Y-m-d H:i',
                        $date->format('Y-m-d') . ' ' . $todaySchedule['isya']
                    );

                    // kalau sekarang sudah lewat isya
                    if ($now->greaterThan($isyaTime)) {
                        $isNextDay = true;
                        $date = $date->copy()->addDay();
                    }
                }
            }
            
            // ============ STEP 4: FETCH JADWAL ============
            $jadwal = $this->fetchFromMyQuran($cityId, $date);
            
            if (!$jadwal) {
                return $this->errorResponse('Gagal mengambil jadwal sholat', 502);
            }
            
            // ============ STEP 5: GET DETAIL LOKASI ============
            $location = $this->getLocationDetail($cityId, $request);
            
            // ============ STEP 6: GET KONFIGURASI ============
            $config = $this->getSchoolConfig($request->school_id ?? 'SCH001', true);
            
            // ============ STEP 7: TRANSFORM RESPONSE ============
            $response = $this->transformResponse($jadwal, $location, $date, $config);
            
            \Log::info('✅ Sukses mengembalikan jadwal untuk city_id: ' . $cityId);
            
            return response()->json([
                'status' => 'success',
                'data' => $response
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error in getPrayerSchedule: ' . $e->getMessage());
            return $this->errorResponse('Terjadi kesalahan internal', 500);
        }
    }
    
    /**
     * VALIDASI REQUEST - SESUAI HIRARKI
     * Prioritaskan city_id > city > lat/long
     */
    private function validateRequest($request)
    {
        $hasCityId = $request->filled('city_id');
        $hasCity = $request->filled('city');
        $hasLat = $request->filled('lat');
        $hasLong = $request->filled('long');
        
        // =========================================
        // HIRARKI PARAMETER:
        // 1. City ID (PALING UTAMA)
        // 2. City Name (KEDUA)
        // 3. Lat & Long (KETIGA)
        // =========================================
        
        // ============ CEK CITY ID ============
        if ($hasCityId) {
            \Log::info('✅ Validasi: Menggunakan city_id = ' . $request->city_id);
            return ['error' => false, 'method' => 'city_id'];
        }
        
        // ============ CEK CITY NAME ============
        if ($hasCity) {
            \Log::info('✅ Validasi: Menggunakan city = ' . $request->city);
            return ['error' => false, 'method' => 'city'];
        }
        
        // ============ CEK KOORDINAT ============
        if ($hasLat && $hasLong) {
            \Log::info('✅ Validasi: Menggunakan koordinat = ' . $request->lat . ', ' . $request->long);
            return ['error' => false, 'method' => 'coordinate'];
        }
        
        // ============ CEK PASANGAN KOORDINAT ============
        if ($hasLat && !$hasLong) {
            return ['error' => true, 'message' => 'Parameter long harus diisi jika lat diisi'];
        }
        if ($hasLong && !$hasLat) {
            return ['error' => true, 'message' => 'Parameter lat harus diisi jika long diisi'];
        }
        
        // ============ TIDAK ADA PARAMETER VALID ============
        return [
            'error' => true, 
            'message' => 'Harap isi salah satu parameter: city_id ATAU city ATAU (lat dan long)'
        ];
    }
    
    /**
     * TENTUKAN CITY ID - SESUAI HIRARKI
     * Prioritas: city_id -> city -> lat/long
     */
    private function determineCityId($request, $validationMethod)
    {
        // ============ PRIORITAS 1: CITY ID (LANGSUNG) ============
        if ($validationMethod === 'city_id') {
            $cityId = $request->city_id;
            \Log::info('🏆 PRIORITAS 1: Langsung pakai city_id = ' . $cityId);
            return $cityId;
        }
        
        // ============ PRIORITAS 2: CITY NAME -> CITY ID ============
        if ($validationMethod === 'city') {
            \Log::info('🥈 PRIORITAS 2: Mencari city_id dari nama kota = ' . $request->city);
            
            $cityId = $this->findCityIdByName($request->city);
            
            if ($cityId) {
                \Log::info('✅ Ditemukan city_id = ' . $cityId . ' untuk kota ' . $request->city);
                return $cityId;
            } else {
                \Log::warning('❌ Tidak ditemukan city_id untuk kota ' . $request->city);
                return null;
            }
        }
        
        // ============ PRIORITAS 3: KOORDINAT -> CITY ID ============
        if ($validationMethod === 'coordinate') {
            \Log::info('🥉 PRIORITAS 3: Mencari city_id dari koordinat = ' . $request->lat . ', ' . $request->long);
            
            // STEP 1: Dapatkan nama kota dari koordinat
            $cityName = $this->findCityNameByCoordinates($request->lat, $request->long);
            
            if (!$cityName) {
                \Log::warning('❌ Tidak dapat menemukan nama kota dari koordinat');
                return null;
            }
            
            \Log::info('📍 Dapat nama kota dari koordinat: ' . $cityName);
            
            // STEP 2: Dapatkan city_id dari nama kota
            $cityId = $this->findCityIdByName($cityName);
            
            if ($cityId) {
                \Log::info('✅ Ditemukan city_id = ' . $cityId . ' dari koordinat');
                return $cityId;
            } else {
                \Log::warning('❌ Tidak dapat menemukan city_id dari nama kota ' . $cityName);
                return null;
            }
        }
        
        return null;
    }

    /**
     * CARI NAMA KOTA DARI KOORDINAT MENGGUNAKAN REVERSE GEOCODING
     */
    private function findCityNameByCoordinates($lat, $lon)
    {
        try {
            // Gunakan Nominatim OpenStreetMap (GRATIS)
            $url = "https://nominatim.openstreetmap.org/reverse";
            
            $response = Http::withHeaders([
                'User-Agent' => 'SholatApp/1.0'
            ])->get($url, [
                'format' => 'json',
                'lat' => $lat,
                'lon' => $lon,
                'zoom' => 10,
                'addressdetails' => 1,
                'accept-language' => 'id'
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Extract nama kota/kabupaten
                $city = $data['address']['city'] ?? 
                        $data['address']['town'] ?? 
                        $data['address']['village'] ?? 
                        $data['address']['county'] ?? 
                        $data['address']['state'] ?? 
                        null;
                        
                if ($city) {
                    // Bersihkan dari kata "Kota" dan "Kabupaten"
                    $city = preg_replace('/^(Kota|Kabupaten)\s+/i', '', $city);
                    \Log::info('🌍 Reverse geocoding sukses: ' . $city);
                    return $city;
                }
            }
            
            // FALLBACK: Gunakan cityData lokal
            return $this->findNearestCityFromLocalData($lat, $lon);
            
        } catch (\Exception $e) {
            \Log::error('Reverse geocoding error: ' . $e->getMessage());
            return $this->findNearestCityFromLocalData($lat, $lon);
        }
    }

    /**
     * CARI KOTA TERDEKAT DARI DATA LOKAL (CITYDATA)
     */
    private function findNearestCityFromLocalData($lat, $lon)
    {
        $nearestCity = null;
        $minDistance = INF;
        
        foreach ($this->cityData as $cityName => $cityInfo) {
            $distance = sqrt(
                pow($lat - $cityInfo['lat'], 2) + 
                pow($lon - $cityInfo['lon'], 2)
            );
            
            if ($distance < $minDistance) {
                $minDistance = $distance;
                $nearestCity = $cityInfo['nama'];
            }
        }
        
        // Radius ~50km (0.5 derajat)
        if ($nearestCity && $minDistance < 0.5) {
            \Log::info('📍 Menggunakan cityData lokal: ' . $nearestCity);
            return $nearestCity;
        }
        
        return 'Jakarta'; // Fallback
    }
    
    /**
     * CARI CITY ID DARI NAMA KOTA DENGAN CONFIDENCE SCORE
     * Menggunakan data dari myQuran API /kota/semua
     */
    private function findCityIdByName($cityName)
    {
        // Cache daftar kota dari myQuran (24 jam)
        $allCities = Cache::remember('myquran_all_cities', 86400, function () {
            try {
                $response = Http::get("{$this->myQuranApi}/kota/semua");
                if ($response->successful()) {
                    $data = $response->json();
                    return $data['data'] ?? [];
                }
            } catch (\Exception $e) {
                \Log::error('Gagal fetch daftar kota: ' . $e->getMessage());
            }
            return [];
        });
        
        if (empty($allCities)) {
            \Log::warning('⚠️ Daftar kota kosong, fallback ke cityData lokal');
            return $this->findCityIdFromLocalData($cityName);
        }
        
        $searchQuery = strtolower(trim($cityName));
        $searchQuery = preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', $searchQuery);
        
        $matches = [];
        
        foreach ($allCities as $city) {
            $cityLokasi = strtolower($city['lokasi']);
            $cityClean = preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', $cityLokasi);
            
            $score = 0;
            
            // 1. EXACT MATCH (NILAI 100)
            if ($cityClean === $searchQuery) {
                $score = 100;
            }
            // 2. EXACT MATCH DENGAN AWALAN (NILAI 90)
            elseif (strpos($cityClean, $searchQuery) === 0) {
                $score = 90;
            }
            // 3. CONTAINS (NILAI 70)
            elseif (strpos($cityClean, $searchQuery) !== false) {
                $score = 70;
            }
            // 4. SEARCH QUERY CONTAINS CITY (NILAI 60)
            elseif (strpos($searchQuery, $cityClean) !== false) {
                $score = 60;
            }
            // 5. SIMILARITY UNTUK TYPOS (NILAI 50-)
            else {
                similar_text($cityClean, $searchQuery, $percent);
                if ($percent > 80) {
                    $score = 50;
                } elseif ($percent > 70) {
                    $score = 40;
                }
            }
            
            if ($score > 0) {
                $matches[] = [
                    'id' => $city['id'],
                    'name' => $city['lokasi'],
                    'score' => $score
                ];
            }
        }
        
        // Urutkan berdasarkan score tertinggi
        usort($matches, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        if (!empty($matches)) {
            $bestMatch = $matches[0];
            \Log::info('🎯 Pencarian kota:', [
                'query' => $cityName,
                'match' => $bestMatch['name'],
                'id' => $bestMatch['id'],
                'score' => $bestMatch['score'],
                'total_matches' => count($matches)
            ]);
            
            return $bestMatch['id'];
        }
        
        // FALLBACK: Cari di cityData lokal
        return $this->findCityIdFromLocalData($cityName);
    }

    /**
     * FALLBACK: CARI CITY ID DARI DATA LOKAL
     */
    private function findCityIdFromLocalData($cityName)
    {
        $searchQuery = strtolower(trim($cityName));
        $searchQuery = preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', $searchQuery);
        
        foreach ($this->cityData as $key => $cityInfo) {
            $cityLokasi = strtolower($cityInfo['nama']);
            $cityClean = preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', $cityLokasi);
            
            if ($cityClean === $searchQuery || 
                strpos($cityClean, $searchQuery) !== false || 
                strpos($searchQuery, $cityClean) !== false) {
                \Log::info('📍 Fallback ke cityData lokal: ' . $cityInfo['nama']);
                return $cityInfo['id'];
            }
        }
        
        return null;
    }
    
    /**
     * CARI CITY ID BERDASARKAN KOORDINAT
     */
    private function findCityIdByCoordinates($lat, $lon)
    {
        $nearestCity = null;
        $minDistance = INF;
        
        foreach ($this->cityData as $cityName => $cityInfo) {
            $distance = sqrt(
                pow($lat - $cityInfo['lat'], 2) + 
                pow($lon - $cityInfo['lon'], 2)
            );
            
            if ($distance < $minDistance) {
                $minDistance = $distance;
                $nearestCity = $cityInfo;
            }
        }
        
        // Radius ~50km (0.5 derajat)
        if ($nearestCity && $minDistance < 0.5) {
            return $nearestCity['id'];
        }
        
        // Fallback: cari berdasarkan nama kota terdekat
        if ($nearestCity) {
            return $this->findCityIdByName($nearestCity['nama']);
        }
        
        return '1201'; // Fallback Jakarta
    }
    
    /**
     * TENTUKAN TANGGAL
     */
    private function determineDate($tgl = null)
    {
        if ($tgl) {
            try {
                $date = Carbon::createFromFormat('Y-m-d', $tgl);

                // pastikan tidak auto koreksi (misal 2026-02-40)
                if ($date && $date->format('Y-m-d') === $tgl) {
                    return $date;
                }
            } catch (\Exception $e) {
                // lanjut ke now()
            }
        }

        return Carbon::now();
    }
    
    /**
     * FETCH JADWAL DARI MYQURAN
     */
    private function fetchFromMyQuran($cityId, $date)
    {
        $url = "{$this->myQuranApi}/jadwal/{$cityId}/{$date->year}/{$date->month}/{$date->day}";
        
        try {
            $response = Http::get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                if ($data['status']) {
                    return $data['data']['jadwal'];
                }
            }
        } catch (\Exception $e) {
            \Log::error('MyQuran API Error: ' . $e->getMessage());
        }
        
        return null;
    }
    
    /**
     * GET DETAIL LOKASI
     */
    private function getLocationDetail($cityId, $request)
    {
        // Cari di cityData
        foreach ($this->cityData as $cityInfo) {
            if ($cityInfo['id'] == $cityId) {
                return [
                    'city' => $cityInfo['nama'],
                    'country' => 'Indonesia',
                    'lat' => $cityInfo['lat'],
                    'lon' => $cityInfo['lon'],
                    'id' => $cityId
                ];
            }
        }
        
        // Jika tidak ditemukan, pakai dari request
        return [
            'city' => $request->city ?? 'Jakarta',
            'country' => 'Indonesia',
            'lat' => $request->lat ?? -6.2088,
            'lon' => $request->long ?? 106.8456,
            'id' => $cityId
        ];
    }
    
    /**
     * GET KONFIGURASI SEKOLAH
     */
    private function getSchoolConfig($schoolId, $nextDay = false)
    {
        // TODO: Ambil dari database berdasarkan school_id
        return [
            'announcement_before' => 15,
            'is_next_day' => $nextDay,
            'school_id' => $schoolId,
            'timezone' => 'Asia/Jakarta'
        ];
    }
    
    /**
     * TRANSFORM RESPONSE KE FORMAT YANG DIINGINKAN
     */
    private function transformResponse($jadwal, $location, $date, $config)
    {
        // FORMAT TANGGAL
        $gregorian = $date->locale('id')->isoFormat('dddd, D MMMM YYYY');
        
        // HIJRI (dari myQuran atau kalkulasi)
        $hijri = $this->getHijriDate($date);
        
        // PRAYERS - Mapping dari jadwal myQuran
        $prayers = [
            [
                'id' => 'prayer_1',
                'name' => 'Subuh',
                'announce' => $this->subtractMinutes($jadwal['subuh'], $config['announcement_before']),
                'time' => $jadwal['subuh'],
                'audio' => $this->getAudioUrls('subuh', $config['school_id'])
            ],
            [
                'id' => 'prayer_2',
                'name' => 'Dhuha',
                'announce' => null,
                'time' => $jadwal['dhuha'] ?? '06:30',
                'audio' => $this->getAudioUrls('dhuha', $config['school_id'])
            ],
            [
                'id' => 'prayer_3',
                'name' => 'Dzuhur',
                'announce' => $this->subtractMinutes($jadwal['dzuhur'], $config['announcement_before']),
                'time' => $jadwal['dzuhur'],
                'audio' => $this->getAudioUrls('dzuhur', $config['school_id'])
            ],
            [
                'id' => 'prayer_4',
                'name' => 'Ashar',
                'announce' => $this->subtractMinutes($jadwal['ashar'], $config['announcement_before']),
                'time' => $jadwal['ashar'],
                'audio' => $this->getAudioUrls('ashar', $config['school_id'])
            ],
            [
                'id' => 'prayer_5',
                'name' => 'Maghrib',
                'announce' => $this->subtractMinutes($jadwal['maghrib'], $config['announcement_before']),
                'time' => $jadwal['maghrib'],
                'audio' => $this->getAudioUrls('maghrib', $config['school_id'])
            ],
            [
                'id' => 'prayer_6',
                'name' => 'Isya',
                'announce' => $this->subtractMinutes($jadwal['isya'], $config['announcement_before']),
                'time' => $jadwal['isya'],
                'audio' => $this->getAudioUrls('isya', $config['school_id'])
            ]
        ];
        
        return [
            'location' => $location,
            'date' => [
                'gregorian' => $gregorian,
                'hijri' => $hijri
            ],
            'config' => $config,
            'prayers' => $prayers
        ];
    }
    
    /**
     * KURANGI MENIT DARI WAKTU
     */
    private function subtractMinutes($time, $minutes)
    {
        if (!$time || $time == '--:--') {
            return null;
        }
        
        $carbon = Carbon::createFromFormat('H:i', $time);
        $carbon->subMinutes($minutes);
        return $carbon->format('H:i');
    }
    
    /**
     * GET AUDIO URLS
     * TODO: Ambil dari database berdasarkan school_id dan prayer_name
     */
    private function getAudioUrls($prayerName, $schoolId)
    {
        // Default audio URLs - ini bisa dikonfigurasi per sekolah
        $defaultAudio = [
            'subuh' => [
                'announcement' => 'https://example.com/audio/announce-subuh.mp3',
                'adzan' => 'https://example.com/audio/adzan-subuh.mp3'
            ],
            'dzuhur' => [
                'announcement' => 'https://example.com/audio/announce-dzuhur.mp3',
                'adzan' => 'https://example.com/audio/adzan-dzuhur.mp3'
            ],
            'ashar' => [
                'announcement' => 'https://example.com/audio/announce-ashar.mp3',
                'adzan' => 'https://example.com/audio/adzan-ashar.mp3'
            ],
            'maghrib' => [
                'announcement' => 'https://example.com/audio/announce-maghrib.mp3',
                'adzan' => 'https://example.com/audio/adzan-maghrib.mp3'
            ],
            'isya' => [
                'announcement' => 'https://example.com/audio/announce-isya.mp3',
                'adzan' => 'https://example.com/audio/adzan-isya.mp3'
            ],
            'dhuha' => [
                'announcement' => null,
                'adzan' => null
            ]
        ];
        
        return $defaultAudio[$prayerName] ?? [
            'announcement' => null,
            'adzan' => null
        ];
    }
    
    /**
     * GET HIJRI DATE
     */
    private function getHijriDate($date)
    {
        $day = $date->format('d');
        $month = $date->format('m');
        $year = $date->format('Y');

        $url = "https://api.aladhan.com/v1/gToH/{$day}-{$month}-{$year}";

        try {
            $response = Http::get($url);

            if ($response->successful()) {
                $data = $response->json();

                $hijri = $data['data']['hijri'];

                $day = $hijri['day'];
                $month = $hijri['month']['en']; // bisa ganti 'ar' kalau mau arab
                $year = $hijri['year'];

                return "{$day} {$month} {$year} H";
            }
        } catch (\Exception $e) {
            // kalau API error, fallback ke strip saja
        }

        return '-';
    }
    
    /**
     * ERROR RESPONSE
     */
    private function errorResponse($message, $code = 400)
    {
        return response()->json([
            'status' => 'error',
            'message' => $message
        ], $code);
    }
}