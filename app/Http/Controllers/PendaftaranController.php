<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\DataJersey;
use App\Models\UkuranJersey;
use Illuminate\Http\Request;
use App\Models\Voucher;
use App\Models\Pendaftaran;
use App\Models\PendaftaranPeserta;
use App\Models\KategoriPendaftaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;




class PendaftaranController extends Controller
{
    public function pendaftaran()
    {
        // Cek apakah sudah melewati batas waktu
        // 05-02-2026 21:01 Pendaftaran ditutup
        $deadline = Carbon::create(2026, 2, 05, 21, 0, 0);
        $daftarOnlyStart = Carbon::create(2026, 2, 04, 10, 0, 0);
        $now = Carbon::now();
                
        if ($now->greaterThanOrEqualTo($daftarOnlyStart) && $now->lessThanOrEqualTo($deadline)) {
            return redirect()->route('pld2025.pendaftaran.form.only');
        }

        return redirect()->route('pld2025.pendaftaran.form.closed'); //Hilangkan Baris ini jika ingin buka full pendaftaran normal

        // Data jersey dari database pertama
        $jerseys = DataJersey::with(['ukuranJersey' => function($query) {
            $query->aktif()->orderBy('ukuran');
        }])->aktif()->get();

        $lokasi = Lokasi::where('status', 1)
            ->whereNotIn('id', [9, 10])
            ->get();

        return view('pendaftaran', compact('lokasi', 'jerseys'));
    }

    public function pendaftaranOnly()
    {
              
        // Data jersey dari database pertama
        $jerseys = DataJersey::with(['ukuranJersey' => function($query) {
            $query->aktif()->orderBy('ukuran');
        }])->aktif()->get();

        $lokasi = Lokasi::where('status', 1)
            ->whereNotIn('id', [1, 3, 9, 10])
            ->get();

        return view('pendaftaran_only', compact('lokasi', 'jerseys'));
    }

    public function pendaftaranClosed()
    {
        return view('pendaftaran_closed');
    }

    public function histori()
    {
        return view('histori');
    }

    public function checkHistori(Request $request)
    {
        try {
            $request->validate([
                'id_pendaftaran' => 'required|string'
            ]);

            $idPendaftaran = $request->id_pendaftaran;

            // Cari pendaftaran
            $pendaftaran = Pendaftaran::where('id_pendaftaran', $idPendaftaran)->first();

            if (!$pendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pendaftaran tidak ditemukan',
                    'data' => [
                        'status' => 'false'
                    ]
                ], 404);
            }

            $message = 'Pendaftaran berhasil ditemukan! ';
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'status' => 'success',
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran
                ]
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                'data' => [
                    'status' => 'false'
                ]
            ], 500);
        }
    }

    public function getUkuranJersey($jerseyId)
    {
        if ($jerseyId != 5) {
            $ukuranJersey = UkuranJersey::where('id_jersey', $jerseyId)
                ->aktif()
                ->orderBy('ukuran')
                ->get();
        } else {
            // Jika jerseyId adalah 5 (tanpa jersey), kembalikan ukuran khusus
            $ukuranJersey = collect([
                (object) ['id' => 0, 'ukuran' => 'TANPA JERSEY']
            ]);
        }

        return response()->json($ukuranJersey);
    }

    public function getJenisJersey($tipe)
    {
        if (!in_array($tipe, ['pendek', 'panjang'])) {
            return response()->json([], 400);
        }

        $jersey = DataJersey::where('alt_jersey', 'like', '%_' . $tipe)
                            ->orderBy('nama_jersey')
                            ->get();

        return response()->json($jersey);
    }

    public function getKategoriPendaftaran($kode_lokasi)
    {
        $kategori = KategoriPendaftaran::where('id_lokasi', $kode_lokasi)
                    ->get()
                    ->map(function ($item) {
                        // Tambahkan type_label ke setiap item
                        return [
                            'id_lokasi' => $item->id_lokasi,
                            'type' => $item->type,
                            'type_label' => $item->type_label, // ✅ Akses accessor
                            'jarak_km' => $item->jarak_km,
                            'jarak_formatted' => $item->jarak_formatted, // ✅ Accessor lainnya
                            'created_at' => $item->created_at,
                            'updated_by' => $item->updated_by,
                            'is_aktif' => $item->is_aktif
                        ];
                    });
        
        return response()->json($kategori);
    }


    public function simpanPendaftaran(Request $request)
    {
        // dd('STEP 1: Request sampai ke controller', $request->all());
        
        DB::beginTransaction();
        // dd('STEP 2: Transaction dimulai');
        
        try {
            // dd('STEP 3: Mulai validasi custom');
            
            // Custom validation untuk table di database secondary
            $validator = Validator::make($request->all(), [
                'city_school' => 'required|string|max:10',
                'category' => 'required|in:fun_run,fun_walk',
                'participants' => 'required|array|min:1',
                'participants.*.name' => 'required|string|max:255',
                'participants.*.address' => 'required|string',
                'participants.*.contact' => 'required|string|max:15',
                'participants.*.emergency_contact' => 'required|string|max:15',
                'participants.*.blood_type' => 'required|in:A,B,AB,O',

                // ===== RACEPACK =====
                'participants.*.racepack' => 'required|in:ya,tidak,1,0',

                // ===== JERSEY (WAJIB JIKA RACEPACK = YA / 1) =====
                'participants.*.jersey' => [
                    'nullable',
                    'required_if:participants.*.racepack,ya,1',
                    function ($attribute, $value, $fail) {
                        if (!$value) return;

                        $exists = DB::connection('mysql_secondary')
                            ->table('pl_data_jersey')
                            ->where('id', $value)
                            ->exists();

                        if (!$exists) {
                            $fail('Jersey yang dipilih tidak valid.');
                        }
                    }
                ],

                // ===== UKURAN JERSEY (WAJIB JIKA RACEPACK = YA / 1) =====
                'participants.*.jersey_size' => [
                    'nullable',
                    'required_if:participants.*.racepack,ya,1',
                    function ($attribute, $value, $fail) {
                        if (!$value) return;

                        $exists = DB::connection('mysql_secondary')
                            ->table('pl_data_ukuran_jersey')
                            ->where('id', $value)
                            ->exists();

                        if (!$exists) {
                            $fail('Ukuran jersey yang dipilih tidak valid.');
                        }
                    }
                ],

                'donation' => 'nullable|numeric|min:0',
                'operasional' => 'nullable|numeric|min:0',
                'voucher' => 'nullable|string|max:50',
                'doa' => 'nullable|string',
                'total_tagihan' => 'required|numeric|min:0'
            ]);

            // dd('STEP 4: Validasi selesai, cek hasil');

            if ($validator->fails()) {
                dd('STEP 4.1: Validasi GAGAL', $validator->errors()->all());
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            // dd('STEP 5: Validasi BERHASIL');

            $validated = $validator->validated();
            // dd('STEP 6: Data validated', $validated);

            // Generate ID Pendaftaran
            // dd('STEP 7: Generate ID Pendaftaran');
            $idPendaftaran = Pendaftaran::generateIdPendaftaran($validated['category']);
            // dd('STEP 8: ID Generated', $idPendaftaran);

            // Hitung biaya berdasarkan jumlah peserta
            // dd('STEP 9: Hitung biaya pendaftaran');
            $biayaPendaftaran = 0; 
            foreach ($validated['participants'] as $index => $participant) {
                
                if ($participant['racepack'] == 'tidak') {
                    // Tanpa jersey
                    $biayaPendaftaran += 60000;
                } else {
                    // Dengan jersey
                    $biayaPendaftaran += 185000;
                }
            }
            // dd('STEP 10: Biaya calculated', $biayaPendaftaran, 'Jumlah peserta:', count($validated['participants']));

            // Handle voucher jika ada
            $voucherDiscount = 0;
            $kodeVoucher = null;

            // dd('STEP 10: Proses voucher jika ada', $validated['voucher'], count($validated['participants']));
            
            if ($validated['voucher']) {
                $result = Voucher::cariDanValidasi($validated['voucher']);
                if ($result['success']) {
                    $voucher = $result['voucher'];
                    $biayaPendaftaran = 0; 
                    foreach ($validated['participants'] as $index => $participant) {
                        
                        if ($participant['racepack'] == 'tidak') {
                            // Tanpa jersey
                            $biayaPendaftaran += 60000;
                        } else {
                            // Dengan jersey
                            $biayaPendaftaran += 185000;
                        }
                    }
                    $diskonPerParticipant = $voucher->hitungDiskon($biayaPendaftaran);
                    $voucherDiscount = $diskonPerParticipant * count($validated['participants']);
                    $voucherDiscount = min($voucherDiscount, $biayaPendaftaran); // Maksimal diskon = biaya pendaftaran
                    $kodeVoucher = $voucher->kode_voucher;
                } else {
                    // Jika bukan voucher, coba sebagai nomor member
                    $user = DB::connection('mysql_secondary')
                            ->table('users')
                            ->where(function($query) use ($validated) {
                                $query->where('no_hp', $validated['voucher'])
                                    ->orWhere('no_hp_2', $validated['voucher']);
                            })
                            ->first();

                    // dd($user);  
                    if ($user) {
                        // Ini member discount
                        $biayaPendaftaran = 0; 
                        foreach ($validated['participants'] as $index => $participant) {
                            
                            if ($participant['racepack'] == 'tidak') {
                                // Tanpa jersey
                                $biayaPendaftaran += 60000;
                            } else {
                                // Dengan jersey
                                $biayaPendaftaran += 185000;
                            }
                        }
                        $diskonPerParticipant = 25000;
                        $voucherDiscount = $diskonPerParticipant * count($validated['participants']);
                        $voucherDiscount = min($voucherDiscount, $biayaPendaftaran);
                        $kodeVoucher = $validated['voucher'];
                    }

                    // dd([
                    //     'kode_voucher' => $kodeVoucher,
                    //     'voucher_discount' => $voucherDiscount
                    // ]);
                }
            }

            // dd('STEP 10a: Voucher processed', [
            //     'kode_voucher' => $kodeVoucher,
            //     'voucher_discount' => $voucherDiscount
            // ]);

            $totalPembayaran = (float) ($biayaPendaftaran + ($validated['donation'] ?? 0) + ($validated['operasional'] ?? 0)) - $voucherDiscount;
            // dd($totalPembayaran);
            // Simpan data pendaftaran
            // dd('STEP 11: Mulai create Pendaftaran');
            $pendaftaran = Pendaftaran::create([
                'id_pendaftaran' => $idPendaftaran,
                'kode_lokasi' => $validated['city_school'],
                'kategori' => $validated['category'],
                'biaya_pendaftaran' => $biayaPendaftaran,
                'nominal_donasi' => (float) ($validated['donation'] ?? 0), // CAST ke float
                'kontribusi_operasional' => (float) ($validated['operasional'] ?? 0), // CAST ke float
                'nominal_potongan' => (float) $voucherDiscount, // CAST ke float
                'kode_voucher' => $kodeVoucher,
                'total_pembayaran' => (float) $totalPembayaran, // CAST ke float
                'via_bayar' => 'Belum Dipilih',
                'status_bayar' => 'PENDING',
                'total_fee' => 0,
                'doa' => $validated['doa'] ?? '',
                'amount_received' => 0, // CAST ke float
                'tgl_konfirmasi' => null,
                'reference' => null,
                'tripay_ref' => null
            ]);

            // dd('STEP 12: Pendaftaran created', $pendaftaran->toArray());

            // Simpan data peserta
            // dd('STEP 13: Mulai simpan peserta');
            foreach ($validated['participants'] as $index => $participant) {
                
                // dd('STEP 13.' . ($index) . ': Processing peserta ' . ($index + 1), $participant);

                // ===== NORMALISASI RACEPACK =====
                $withRacepack = in_array($participant['racepack'], ['ya', 1, '1'], true) ? 1 : 0;

                // ===== NORMALISASI JERSEY =====
                $jerseyId = $withRacepack
                    ? (int) $participant['jersey']
                    : null;

                $jerseySizeId = $withRacepack
                    ? (int) $participant['jersey_size']
                    : null;

                $peserta = PendaftaranPeserta::create([
                    'id_pendaftaran'      => $idPendaftaran,
                    'id_urutan'           => $index,

                    'nama_lengkap'        => $participant['name'],
                    'alamat_lengkap'      => $participant['address'],
                    'no_kontak'           => $participant['contact'],
                    'no_kontak_darurat'   => $participant['emergency_contact'],
                    'golongan_darah'      => $participant['blood_type'],

                    'dengan_racepack'     => $withRacepack,   // ✅ TINYINT 1 / 0
                    'id_jersey'           => $jerseyId,        // ✅ NULL jika racepack = 0
                    'id_ukuran_jersey'    => $jerseySizeId,    // ✅ NULL jika racepack = 0
                ]);

                // dd('STEP 13.' . ($index + 1) . 'a: Peserta created', $peserta->toArray());
            }


            // dd('STEP 14: Commit transaction');
            DB::commit();
            // dd('STEP 15: Transaction committed');

            $totalTagihan = number_format($totalPembayaran, 0, ',', '.');
            $no_kontak = $validated['participants'][1]['contact'];
            $nama_lengkap = ucwords($validated['participants'][1]['name']);
            $message_daftar = "
Terima kasih *$nama_lengkap* 
telah mendaftarkan diri pada acara Fun Run & Fun Walk – Palestine Day 2026 🏃‍♂🏃‍♀🇵🇸
📌 No. Registrasi Peserta: *$idPendaftaran*.

💳 Silakan melakukan pembayaran biaya pendaftaran sebesar Rp$totalTagihan (belum termasuk biaya admin) melalui laman pembayaran berikut:
🔗 https://palestineday.sedekahrecehan.id/pendaftaran/histori/$idPendaftaran

Setelah pembayaran dilakukan, status pendaftaran akan otomatis terkonfirmasi di sistem kami dan peserta akan resmi terdaftar.

📞 Untuk pertanyaan lebih lanjut, silakan hubungi Panitia di nomor 085117795472 (Admin PalestineDay 2026).

Terima kasih atas partisipasi dalam mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟
Informasi selanjutnya terkait perlengkapan dan rundown acara akan dikirimkan setelah pembayaran terverifikasi.

Balas *Ya* jika data berikut benar, dan silakan mengakses link pembayaran.

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";

$message_daftar_cimahi = "
Terima kasih *$nama_lengkap* 
telah mendaftarkan diri pada acara Fun Run & Fun Walk – Palestine Day 2026 🏃‍♂🏃‍♀🇵🇸
📌 No. Registrasi Peserta: *$idPendaftaran*.

💳 Silakan melakukan pembayaran biaya pendaftaran sebesar Rp$totalTagihan (belum termasuk biaya admin) melalui laman pembayaran berikut:
🔗 https://palestineday.sedekahrecehan.id/pendaftaran/histori/$idPendaftaran

Setelah pembayaran dilakukan, status pendaftaran akan otomatis terkonfirmasi di sistem kami dan peserta akan resmi terdaftar.

_Informasi Khusus Pendaftar Lokasi Cimahi_
📍 *Pengambilan Racepack:* Sesuai lokasi pendaftaran Cimahi
📍 *Acara Puncak:* Digabung dan dilaksanakan di lokasi acara Bandung

📞 Untuk pertanyaan lebih lanjut, silakan hubungi Panitia di nomor 085117795472 (Admin PalestineDay 2026).

Terima kasih atas partisipasi dalam mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟
Informasi selanjutnya terkait perlengkapan dan rundown acara akan dikirimkan setelah pembayaran terverifikasi.

Balas *Ya* jika data berikut benar, dan silakan mengakses link pembayaran.

Hormat kami,
Panitia Fun Run & Fun Walk – Palestine Day 2026 ✨";

            if ($validated['city_school'] == 'CMH') {
                $this->send_notif($message_daftar_cimahi, $no_kontak, $idPendaftaran);
            } else {
                $this->send_notif($message_daftar, $no_kontak, $idPendaftaran);
            }

            // dd('STEP 16: Redirect ke data pendaftaran');
            return redirect()->route('pld2025.pendaftaran.histori.detail', ['id' => $idPendaftaran])
                ->with('success', 'Pendaftaran berhasil disimpan! ID Pendaftaran: ' . $idPendaftaran);

        } catch (\Exception $e) {
            dd('STEP ERROR: Exception terjadi', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            DB::rollBack();
            dd('STEP ERROR: Transaction rolled back');
            
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat menyimpan pendaftaran: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function dataPendaftaran($id)
    {
        $pendaftaran = Pendaftaran::with([
            'peserta.jersey',
            'peserta.ukuranJersey',
            'lokasi' => function($query) {
                $query->select('id', 'kode_sekolah', 'nama_sekolah');
                }
            ])
            ->where('id_pendaftaran', $id)
            // ->leftJoin('m_lokasi_sekolah as lok', 'lok.kode_sekolah', 'pl_pendaftaran.kode_lokasi' )
            ->first();

        // dd($pendaftaran);
        if (!$pendaftaran) {
            return view('pendaftaran_not_found');
        }

        \Carbon\Carbon::setLocale('id');

        // Cek validitas: PAID selalu valid, selain PAID cek waktu 48 jam
        $isValid = $pendaftaran->status_bayar === 'PAID' 
            ? true 
            : $pendaftaran->created_at->gt(now()->subHours(48));

        // Jika tidak valid, tampilkan halaman error tanpa 403
        if (!$isValid) {
            $errorMessage = 'Pendaftaran sudah kedaluwarsa. ';
            
            if ($pendaftaran->status_bayar !== 'PAID') {
                $errorMessage .= 'Masa berlaku pendaftaran hanya 48 jam untuk status pembayaran ' . $pendaftaran->status_bayar . '. ';
            }
            
            $errorMessage .= 'Silakan melakukan pendaftaran kembali.';

            return view('pendaftaran_expired', compact('pendaftaran', 'errorMessage'));
        }

        return view('data_pendaftaran', compact('pendaftaran', 'isValid'));
    }

    public function dataPendaftaranTest($id)
    {
        $pendaftaran = Pendaftaran::with([
            'peserta.jersey',
            'peserta.ukuranJersey',
            'lokasi' => function($query) {
                $query->select('id', 'kode_sekolah', 'nama_sekolah');
                }
            ])
            ->where('id_pendaftaran', $id)
            // ->leftJoin('m_lokasi_sekolah as lok', 'lok.kode_sekolah', 'pl_pendaftaran.kode_lokasi' )
            ->first();

        // dd($pendaftaran);
        if (!$pendaftaran) {
            return view('pendaftaran_not_found');
        }

        \Carbon\Carbon::setLocale('id');

        // Cek validitas: PAID selalu valid, selain PAID cek waktu 48 jam
        $isValid = $pendaftaran->status_bayar === 'PAID' 
            ? true 
            : $pendaftaran->created_at->gt(now()->subHours(48));

        // Jika tidak valid, tampilkan halaman error tanpa 403
        if (!$isValid) {
            $errorMessage = 'Pendaftaran sudah kedaluwarsa. ';
            
            if ($pendaftaran->status_bayar !== 'PAID') {
                $errorMessage .= 'Masa berlaku pendaftaran hanya 48 jam untuk status pembayaran ' . $pendaftaran->status_bayar . '. ';
            }
            
            $errorMessage .= 'Silakan melakukan pendaftaran kembali.';

            return view('pendaftaran_expired', compact('pendaftaran', 'errorMessage'));
        }

        return view('data_pendaftaran_test', compact('pendaftaran', 'isValid'));
    }

     public function validasiVoucher(Request $request)
    {
        try {
            $request->validate([
                'kode_voucher' => 'required|string',
                'total_registration' => 'required|numeric|min:0',
                'participant_count' => 'required|numeric|min:0'
            ]);

            $kodeVoucher = $request->kode_voucher;
            $totalRegistration = $request->total_registration;
            $participantCount = $request->participant_count;

            // Cari voucher di table vouchers terlebih dahulu
            $voucher = Voucher::where('kode_voucher', $kodeVoucher)
                            ->where('is_aktif', true)
                            ->first();

            $diskon = 0;
            $message = '';
            $jenisDiskon = '';
            $diskon_raw = 0;
            $formatDiskon = '';

            if ($voucher) {
                // Jika ditemukan di table vouchers
                if ($voucher->nominal_diskon > 0) {
                    $diskonPerParticipant = $voucher->nominal_diskon;
                    $diskon_raw = $diskonPerParticipant;
                    $diskon = $diskonPerParticipant * $participantCount;
                    $message = 'Voucher berhasil diterapkan! Diskon Rp ' . 
                            number_format($diskonPerParticipant, 0, ',', '.') . 
                            ' per peserta (Total: Rp ' . number_format($diskon, 0, ',', '.') . ')';
                    $jenisDiskon = 'nominal';
                    $formatDiskon = 'Rp ' . number_format($voucher->nominal_diskon, 0, ',', '.');
                } elseif ($voucher->persen_diskon > 0) {
                    $diskon = $totalRegistration * ($voucher->persen_diskon / 100);
                    $diskon_raw = $voucher->persen_diskon;
                    $message = 'Voucher berhasil diterapkan! Diskon ' . $voucher->persen_diskon . '% per peserta (Total: Rp ' . number_format($diskon, 0, ',', '.') . ')';
                    $jenisDiskon = 'persentase';
                    $formatDiskon = $voucher->persen_diskon . '%';
                } else {
                    $message = 'Voucher berhasil diterapkan! Tidak ada diskon yang berlaku';
                }
            } else {
                // Jika tidak ditemukan di vouchers, cek apakah berupa nomor telepon di users
                $user = DB::connection('mysql_secondary')
                        ->table('users')
                        ->where(function($query) use ($kodeVoucher) {
                            $query->where('no_hp', $kodeVoucher)
                                ->orWhere('no_hp_2', $kodeVoucher);
                        })
                        ->first();

                if ($user) {
                    // Hitung diskon 25rb per participant
                    $diskonPerParticipant = 25000;
                    $diskon_raw = $diskonPerParticipant;
                    $diskon = $diskonPerParticipant * $participantCount;
                    
                    $message = 'Diskon member berhasil diterapkan! Diskon Rp ' . 
                            number_format($diskonPerParticipant, 0, ',', '.') . 
                            ' per peserta (Total: Rp ' . number_format($diskon, 0, ',', '.') . ')';
                    $jenisDiskon = 'nominal_member';
                    $formatDiskon = 'Rp ' . number_format($diskonPerParticipant, 0, ',', '.') . ' per peserta';
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Voucher atau nomor telpon ortu tidak ditemukan'
                    ], 404);
                }
            }

            // Pastikan diskon tidak melebihi biaya pendaftaran
            $diskon = min($diskon, $totalRegistration);

            $response = [
                'success' => true,
                'message' => $message,
                'diskon' => $diskon,
                'total_setelah_diskon' => $totalRegistration - $diskon
            ];

            // Tambahkan data voucher hanya jika dari table vouchers
            if ($voucher) {
                $response['voucher'] = [
                    'id' => $voucher->id,
                    'kode_voucher' => $voucher->kode_voucher,
                    'jenis_diskon' => $jenisDiskon,
                    'format_diskon' => $formatDiskon,
                    'diskon_raw' => $diskon_raw
                ];
            } else {
                $response['voucher'] = [
                    'id' => null,
                    'kode_voucher' => $kodeVoucher,
                    'jenis_diskon' => $jenisDiskon,
                    'format_diskon' => $formatDiskon,
                    'diskon_raw' => $diskon_raw,
                    'is_member_diskon' => true
                ];
            }

            return response()->json($response);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Hitung diskon berdasarkan nominal
     */
    public function hitungDiskon(Request $request)
    {
        $request->validate([
            'kode_voucher' => 'required|string',
            'nominal' => 'required|numeric'
        ]);

        $result = Voucher::cariDanValidasi($request->kode_voucher);

        if ($result['success']) {
            $diskon = $result['voucher']->hitungDiskon($request->nominal);

            return response()->json([
                'success' => true,
                'diskon' => $diskon,
                'format_diskon' => 'Rp ' . number_format($diskon, 0, ',', '.'),
                'nominal_setelah_diskon' => $request->nominal - $diskon
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message']
        ], 404);
    }

    // public function processPayment(Request $request)
    // {
    //     dd($request->all());
    //     try {
    //         $validated = $request->validate([
    //             'id_pendaftaran' => 'required|exists:pl_pendaftaran,id_pendaftaran',
    //             'payment_method' => 'required|string',
    //             'payment_type' => 'required|string',
    //             'total_tagihan' => 'required|numeric',
    //             'admin_fee' => 'required|numeric',
    //             'total_bayar' => 'required|numeric'
    //         ]);

    //         // Update data pendaftaran
    //         $pendaftaran = Pendaftaran::where('id_pendaftaran', $validated['id_pendaftaran'])->first();
            
    //         $pendaftaran->update([
    //             'via_bayar' => $validated['payment_method'],
    //             'total_fee' => $validated['admin_fee'],
    //             'amount_received' => $validated['total_tagihan'],
    //             'status_bayar' => 'PENDING' // Tetap PENDING sampai pembayaran berhasil
    //         ]);

    //         // Di sini Anda bisa integrasikan dengan payment gateway (Tripay, dll)
    //         // Untuk sekarang kita simpan dulu datanya

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Pembayaran berhasil diproses',
    //             'redirect_url' => route('data.pendaftaran', $validated['id_pendaftaran'])
    //         ]);

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function processPayment(Request $request)
    {
        $debugInfo = [];
        
        try {
            $debugInfo[] = 'Memulai proses payment';
            
            $validated = $request->validate([
                'id_pendaftaran' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        $exists = DB::connection('mysql_secondary')
                            ->table('pl_pendaftaran')
                            ->where('id_pendaftaran', $value)
                            ->exists();
                        
                        if (!$exists) {
                            $fail('ID pendaftaran tidak ditemukan.');
                        }
                    }
                ],
                'payment_method' => 'required|string',
                'payment_type' => 'required|string|in:ewallet,va,qris'
            ]);

            $debugInfo[] = 'Validasi berhasil: ' . json_encode($validated);

            // Ambil data pendaftaran dari database
            $pendaftaran = Pendaftaran::where('id_pendaftaran', $validated['id_pendaftaran'])->first();
            
            if (!$pendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pendaftaran tidak ditemukan',
                    'debug' => $debugInfo
                ], 404);
            }

            $debugInfo[] = 'Pendaftaran ditemukan: ' . $pendaftaran->id_pendaftaran;

            // CEK JIKA SUDAH ADA TRIPAY_REF (sudah pernah bayar)
            if (!empty($pendaftaran->tripay_ref) && $pendaftaran->tripay_ref !== null) {
                $debugInfo[] = 'Pendaftaran sudah memiliki tripay_ref: ' . $pendaftaran->tripay_ref;
                
                // Hitung ulang biaya untuk response
                $nominalUtama = $pendaftaran->total_pembayaran;
                $adminFee = 0;
                
                if ($validated['payment_type'] === 'ewallet') {
                    // Rumus: total_bayar = nominal_utama / (1 - 0.03)
                    $totalBayar = $nominalUtama / 0.97;
                    $totalBayar = ceil($totalBayar); // Bulatkan ke atas
                    $adminFee = $totalBayar - $nominalUtama; 
                } elseif ($validated['payment_type'] === 'va') {
                    $adminFee = 6000;
                } elseif ($validated['payment_type'] === 'qris') {
                    // Rumus: total_bayar = nominal_utama / (1 - 0.007)
                    // $totalBayar = $nominalUtama / 0.993;
                    $totalBayar = $nominalUtama + (($nominalUtama/0.993)* 0.007);
                    // $totalBayar = ceil($totalBayar);
                    $adminFlat = 750;
                    $adminFee = $totalBayar + $adminFlat - $nominalUtama;
                    $adminFee = 0; 
                }
                
                $totalBayar = $nominalUtama + $adminFee;
                
                return response()->json([
                    'success' => true,
                    'message' => 'Pembayaran sudah pernah diproses sebelumnya',
                    'redirect_url' => "https://tripay.co.id/checkout/{$pendaftaran->tripay_ref}",
                    'data' => [
                        'nominal_utama' => $nominalUtama,
                        'admin_fee' => $adminFee,
                        'total_bayar' => $totalBayar,
                        'existing_reference' => $pendaftaran->tripay_ref
                    ],
                    'debug' => $debugInfo // Hapus ini di production
                ]);
            }

            // Hitung biaya admin berdasarkan payment type
            $nominalUtama = $pendaftaran->total_pembayaran;
            $adminFee = 0;
            
            if ($validated['payment_type'] === 'ewallet') {
                // Rumus: total_bayar = nominal_utama / (1 - 0.03)
                $totalBayar = $nominalUtama / 0.97;
                $totalBayar = ceil($totalBayar); // Bulatkan ke atas
                $adminFee = $totalBayar - $nominalUtama; 
                $debugInfo[] = 'E-wallet admin fee: ' . $adminFee;
            } elseif ($validated['payment_type'] === 'va') {
                $adminFee = 6000;
                $debugInfo[] = 'VA admin fee: ' . $adminFee;
            } elseif ($validated['payment_type'] === 'qris') {                
                // Rumus: total_bayar = nominal_utama / (1 - 0.007)
                // $totalBayar = $nominalUtama / 0.993;
                $totalBayar = $nominalUtama + (($nominalUtama/0.993)* 0.007);
                // $totalBayar = ceil($totalBayar);
                $adminFlat = 750;
                $adminFee = $totalBayar + $adminFlat - $nominalUtama; 
                $adminFee = 0;
                $debugInfo[] = 'Qris admin fee: ' . $adminFee;
            }
            
            $totalBayar = $nominalUtama + $adminFee;
            $debugInfo[] = "Total bayar: $totalBayar (utama: $nominalUtama + admin: $adminFee)";

            // Integrasi dengan Tripay
            $tripayResult = $this->createTripayTransaction([
                'pendaftaran' => $pendaftaran,
                'payment_method' => $validated['payment_method'],
                'payment_type' => $validated['payment_type'],
                'nominal_utama' => $nominalUtama,
                'admin_fee' => $adminFee,
                'total_bayar' => $totalBayar
            ], $debugInfo);

            $debugInfo[] = 'Tripay result: ' . json_encode($tripayResult);

            if (!$tripayResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membuat transaksi: ' . $tripayResult['message'],
                    'debug' => $debugInfo
                ], 500);
            }

            // Update data pendaftaran
            $pendaftaran->update([
                'via_bayar' => $validated['payment_method'],
                'status_bayar' => 'PENDING',
                'reference' => $tripayResult['reference'],
                'tripay_ref' => $tripayResult['tripay_ref']
            ]);

            $debugInfo[] = 'Database updated successfully';

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil diproses',
                'redirect_url' => $tripayResult['checkout_url'],
                'data' => [
                    'nominal_utama' => $nominalUtama,
                    'admin_fee' => $adminFee,
                    'total_bayar' => $totalBayar
                ],
                'debug' => $debugInfo // Hapus ini di production
            ]);

        } catch (\Exception $e) {
            $debugInfo[] = 'ERROR: ' . $e->getMessage();
            $debugInfo[] = 'FILE: ' . $e->getFile();
            $debugInfo[] = 'LINE: ' . $e->getLine();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                'debug' => $debugInfo
            ], 500);
        }
    }

    private function createTripayTransaction($data, &$debugInfo = [])
    {
        try {
            $debugInfo[] = 'Memulai Tripay transaction';

            // $apiKey = config('services.tripay.api_key', 'i56c4GaSQp258bDDPgRCaErSQ3bfLmurfSXhTNHk');
            // $privateKey = config('services.tripay.private_key', 'O50b0-IC2hh-ui6hj-ky9im-SGZS4');
            // $merchantCode = config('services.tripay.merchant_code', 'T7619');
            $apiKey = 'i56c4GaSQp258bDDPgRCaErSQ3bfLmurfSXhTNHk';
            $privateKey = 'O50b0-IC2hh-ui6hj-ky9im-SGZS4';
            $merchantCode = 'T7619';

            $pendaftaran = $data['pendaftaran'];
            $merchantRef = $pendaftaran->id_pendaftaran;
            $method = $data['payment_method'];
            $amount = (int) $data['total_bayar'];
            
            $debugInfo[] = "Tripay params - Ref: $merchantRef, Method: $method, Amount: $amount";

            // Ambil data peserta pertama untuk customer info
            $pesertaPertama = $pendaftaran->peserta->first();
            $customerName = $pesertaPertama ? $pesertaPertama->nama_lengkap : 'Customer';
            $customerPhone = $pesertaPertama ? $pesertaPertama->no_kontak : '08123456789';

            $debugInfo[] = "Customer info - Name: $customerName, Phone: $customerPhone";

            // Expired time 24 jam dari sekarang
            $expiredTime = time() + (24 * 60 * 60);

            $orderItems = [
                [
                    'sku' => 'PENDAFTARAN-' . $pendaftaran->id_pendaftaran,
                    'name' => 'Pendaftaran Palestine Day - ' . $pendaftaran->kategori_label,
                    'price' => (int) $data['nominal_utama'],
                    'quantity' => 1,
                ]
            ];

            // Tambahkan biaya admin sebagai item terpisah jika ada
            if ($data['admin_fee'] > 0) {
                $orderItems[] = [
                    'sku' => 'ADMIN-FEE',
                    'name' => 'Biaya Admin ' . (
                        $data['payment_type'] === 'ewallet'
                            ? 'E-Wallet (~3%)'
                            : ($data['payment_type'] === 'qris'
                                ? 'QRIS (~0.7%) + Rp750'
                                : 'Virtual Account'
                            )
                    ),

                    'price' => (int) $data['admin_fee'],
                    'quantity' => 1,
                ];
            }

            $debugInfo[] = 'Order items: ' . json_encode($orderItems);

            // Generate signature
            $signature = hash_hmac('sha256', $merchantCode . $merchantRef . $amount, $privateKey);
            $debugInfo[] = 'Signature generated';
            $adminFeeCust = $data['admin_fee'];

            $requestData = [
                'method' => $method,
                'merchant_ref' => $merchantRef,
                'amount' => $amount,
                'customer_name' => $customerName,
                'customer_email' => 'sederec.id@gmail.com',
                'customer_phone' => $customerPhone,
                'order_items' => $orderItems,
                'return_url' => 'https://palestineday.sedekahrecehan.id/pendaftaran/histori/'.$pendaftaran->id_pendaftaran,
                'callback_url' => 'https://palestineday.sedekahrecehan.id/tripay-callback',
                'expired_time' => $expiredTime,
                'signature' => $signature,

                // ✅ OPTIONAL: Explicitly set fee dibebankan ke customer
                'fee_merchant' => 0, // Merchant bayar 0
                'fee_customer' => $adminFeeCust // Customer bayar biaya admin
            ];

            $debugInfo[] = 'Tripay request data prepared';

            $curl = curl_init();
            
            curl_setopt_array($curl, [
                CURLOPT_FRESH_CONNECT => true,
                CURLOPT_URL => 'https://tripay.co.id/api/transaction/create',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/x-www-form-urlencoded',
                    'User-Agent: PalestineDay/1.0' // ✅ Tambah User-Agent
                ],
                CURLOPT_FAILONERROR => false,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($requestData),
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_TIMEOUT => 30
            ]);

            $debugInfo[] = 'CURL setup completed';

            $response = curl_exec($curl);
            $error = curl_error($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            
            curl_close($curl);

            $debugInfo[] = "CURL executed - HTTP Code: $httpCode, Error: " . ($error ?: 'None');

            if ($error) {
                $debugInfo[] = "CURL Error: $error";
                return [
                    'success' => false,
                    'message' => 'Koneksi ke payment gateway gagal: ' . $error
                ];
            }

            $result = json_decode($response, true);
            $debugInfo[] = 'Tripay response decoded';

            if (!$result || !isset($result['success'])) {
                $debugInfo[] = "Invalid Tripay response: $response";
                return [
                    'success' => false,
                    'message' => 'Response tidak valid dari payment gateway'
                ];
            }

            if (!$result['success']) {
                $debugInfo[] = "Tripay API error: " . ($result['message'] ?? 'Unknown error');
                
                // Log error detail dari Tripay
                if (isset($result['error'])) {
                    $debugInfo[] = "Tripay error details: " . json_encode($result['error']);
                }
                
                return [
                    'success' => false,
                    'message' => $result['message'] ?? 'Gagal membuat transaksi di payment gateway',
                    'tripay_error' => $result['error'] ?? null // ✅ Return error detail
                ];
            }

            $debugInfo[] = 'Tripay transaction created successfully';
            return [
                'success' => true,
                'checkout_url' => $result['data']['checkout_url'],
                'reference' => $merchantRef,
                'tripay_ref' => $result['data']['reference']
            ];

        } catch (\Exception $e) {
            $debugInfo[] = 'Tripay ERROR: ' . $e->getMessage();
            $debugInfo[] = 'Tripay FILE: ' . $e->getFile();
            $debugInfo[] = 'Tripay LINE: ' . $e->getLine();

            return [
                'success' => false,
                'message' => 'Error integrasi payment gateway: ' . $e->getMessage()
            ];
        }
    }

    function send_notif($message, $no_wha, $pendaftaranId)
    {
        $curl = curl_init();

        $apiKey = 'VDSVRW87NW812KD7';
        $numberKey = 'okcD4QcbP9pMA4bY';
        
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
                'ket_notif' => "[Live] cURL Error: " . $error,
            ]);

            // Kirim Telegram - ERR
            $this->sendNotifToTelegram(
                "❌ *[Live] Notif Gagal Mengirim WA*\nID: `{$pendaftaranId}`\nError: `{$error}`",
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
                'ket_notif' => "[Live] Invalid JSON response from Watzap API",
            ]);

            $this->sendNotifToTelegram(
                "❌ *[Live] Notif Invalid JSON dari Watzap API*\nID: `{$pendaftaranId}`\nRaw: ```{$response}```",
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
            'ket_notif' => "[Live] " . ($decoded['message'] ?? "Unknown response"),
        ]);


        // ====================================================
        // KIRIM TELEGRAM
        // ====================================================
        if ($success) {
            $this->sendNotifToTelegram(
                "✅ *[Live] Notif WA Berhasil Dikirim*\nID: `{$pendaftaranId}`\nNo: `{$no_wha}`\nKet: Pesan Pendaftaran berhasil dikirim",
                "Biasa"
            );
        } else {
            $this->sendNotifToTelegram(
                "❌ *[Live] Notif Gagal Mengirim WA*\nID: `{$pendaftaranId}`\nNo: `{$no_wha}`\nError: {$decoded['message']}",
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


    public function testSuho(Request $request)
    {
        
        // Buat pesan notifikasi dari data request
        $message = "PO: {$request->no_po}\n";
        $message .= "Produk: {$request->kode_produk}\n";
        $message .= "Kode15: {$request->kode_produk_15}\n";
        $message .= "Qty: {$request->qty}\n";
        $message .= "Size: {$request->size}\n";
        $message .= "Time: " . date('Y-m-d H:i:s');
        
        // $phoneNumber = '085173044086';
        $chatiId = '5444773787';
        
        // Kirim notifikasi
        // $notificationResult = $this->send_notif($message, $phoneNumber);
        $notificationResult = $this->send_notif_telegram($message, $chatiId);
        $notificationData = json_decode($notificationResult, true);
        
        // Response ke client
        return response()->json([
            'status' => 'success',
            'message' => 'Data diterima',
            'notification_sent' => $notificationData['status'] ?? false,
            'received_data' => $request->all()
        ]);
    }
}
