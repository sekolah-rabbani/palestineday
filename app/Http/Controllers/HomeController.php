<?php

namespace App\Http\Controllers;

use App\Models\Donatur;
use App\Models\DaftarDonasi;
use App\Models\ListDonasi;
use App\Models\Lokasi;
use App\Models\Nominal;
use App\Models\DataJersey;
use App\Models\UkuranJersey;
use App\Models\PendaftaranPeserta;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Telegram\Bot\Laravel\Facades\Telegram;

class HomeController extends Controller
{
    public function index()
    {
        $donasiTerkumpul = Pendaftaran::where('status_bayar', 'PAID')->sum('nominal_donasi');
        $data_pendaftar = PendaftaranPeserta::get()->count();

        $pendaftar = floor($data_pendaftar / 10) * 10;

        return view('index', compact('donasiTerkumpul', 'pendaftar'));
    }

    /**
     * Halaman transisi / intermezzo menuju Palestine Day 2026.
     *
     * Halaman berdiri sendiri (view: intermezzo) — bukan salinan halaman
     * lain. Datanya tetap diambil dari sumber yang sama supaya angka
     * donasi & peserta tidak punya dua sumber kebenaran.
     */
    public function homeTransisi()
    {
        $donasiTerkumpul = Pendaftaran::where('status_bayar', 'PAID')->sum('nominal_donasi');
        $data_pendaftar = PendaftaranPeserta::get()->count();

        $pendaftar = floor($data_pendaftar / 10) * 10;

        return view('intermezzo', compact('donasiTerkumpul', 'pendaftar'));
    }

    public function indexTEST()
    {
        $donasiTerkumpul = Pendaftaran::where('status_bayar', 'PAID')->sum('nominal_donasi');
        $data_pendaftar = PendaftaranPeserta::get()->count();

        $pendaftar = floor($data_pendaftar / 10) * 10;

        // dd($pendaftar);

        return view('index-not-use', compact('donasiTerkumpul', 'pendaftar'));
    }

    public function donasiOnly()
    {
        $opsi_nominal = Nominal::all();

        $nama_siswa = Donatur::select('nama_anak', 'sekolah_id', 'lok.lokasi')
                            ->leftJoin('m_lokasi as lok', 'lok.id', 'm_siswa_aktif.sekolah_id' )
                            ->get();

        return view('donasi_only', compact('opsi_nominal', 'nama_siswa'));
    }

    public function simpan_donasi(Request $request) {
        $nama_ortu = $request->nama_ortu;
        $nama_siswa = $request->nama_siswa;
        $no_hp = $request->no_hp;
        $nominal = $request->nominal;
        $nominal2 = str_replace(",", "", $nominal);
        $doa = $request->doa;
        $tgl_donasi = date('Y-m-d H:i:s');

        $get_lokasi = Donatur::where('nama_anak', $nama_siswa)->first();
        $jumlah_donasi_masuk = ListDonasi::select(DB::raw('sum(nominal_donasi) as jumlah_donasi'))->where('status', 2)->first();
        $jumlah_donasi = $jumlah_donasi_masuk->jumlah_donasi;
        $jumlah_donasi = number_format($jumlah_donasi);

        $store_donasi = ListDonasi::create([
            'nama_ortu' => $nama_ortu,
            'nama_siswa' => $nama_siswa,
            'no_hp' => $no_hp,
            'nominal_donasi' => $nominal2,
            'doa' => $doa,
            'tgl_donasi' => $tgl_donasi,
            'status' => 1,
            'lokasi' => $get_lokasi->sekolah_id
        ]);


        $message = "Bismillah…

Terimakasih Ayah Bunda $nama_ortu sudah berkenan berdonasi untuk Palestine Day 2025 sebesar Rp. $nominal, Tinggal selangkah lagi yang perlu Ayah Bunda lakukan.🙏😊

Donasi ditransfer melalui rekening berikut :
Bank Syariah Indonesia (BSI)
7500500063  
Atas Nama Sedekah Recehan
---
Semoga Allah SWT senantiasa memberikan kelancaran aktivitas untuk Ayah Bunda $nama_ortu Sekeluarga.

Aamiin Ya Allah Ya Rabbal 'Alamin🤲🤲🤲

'Palestine Day 2025'
*Menyalakan Cinta Palestina dalam Karya*";

        $send_notif = $this->send_notif($no_hp, $message);

        // send notif telegram
        $id_group_tele = env('TELEGRAM_ID_GROUP');
        $message_tele = "Mitra Kebaikan Ayah Bunda *$nama_ortu* berpartisipasi dalam Program Palestine Day 2025 sebesar *Rp. $nominal*
 
Pesan dan Doa : 
 
Alhamdulillah saat ini dana sudah terkumpul *Rp. $jumlah_donasi*";
        
        $send_tele = Telegram::sendMessage([
            'chat_id' => $id_group_tele, 
            'text' => $message_tele,
            'parse_mode' => 'markdown'
        ]);

        $last_id = $store_donasi->id;
        return redirect()->route('pld2025.berhasil', [$last_id]);

    }

    public function berhasil($last_id)
    {
        $donatur = ListDonasi::find($last_id);
        // dd($donatur);
        return view('berhasil', compact('donatur'));
    }


    function send_notif($no_wha, $message)
    {
        $dataSending = array();
        $dataSending["api_key"] = "VDSVRW87NW812KD7";
        $dataSending["number_key"] = "ytGtLg5CrGmwTWED";
        $dataSending["phone_no"] = $no_wha;
        $dataSending["message"] = $message;
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://api.watzap.id/v1/send_message',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($dataSending),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));
        $response = curl_exec($curl);
        curl_close($curl);
        // echo $response;
    }
}
