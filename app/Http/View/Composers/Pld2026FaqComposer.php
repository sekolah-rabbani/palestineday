<?php

namespace App\Http\View\Composers;

use App\Services\Pld2026Lokasi;
use App\Services\Pld2026Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Data untuk partial FAQ Palestine Day 2026.
 *
 * Sebelumnya isi FAQ hanya hidup di landing page, sehingga variabelnya cukup
 * dititipkan oleh Pld2026Controller::index(). Sekarang FAQ tampil di modal
 * milik layout — artinya ia dirender di SETIAP halaman modul, termasuk yang
 * controller-nya tidak pernah menyiapkan data ini.
 *
 * Nilainya sengaja diambil dari sumber yang sama dengan landing page
 * (config + Pld2026Lokasi), bukan dikarang ulang, supaya kalimat cakupan
 * wilayah di FAQ tidak pernah berbeda dari pilihan kota yang benar-benar
 * tersedia di formulir pendaftaran.
 *
 * Terpasang pada view 'pld2026._faq', bukan pada layout: dengan begitu partial
 * tetap utuh dari halaman mana pun ia dipanggil.
 */
class Pld2026FaqComposer
{
    /**
     * @var Pld2026Lokasi
     */
    protected $lokasi;

    /**
     * Ditulis tanpa promotion constructor: modul ini masih mengizinkan
     * PHP 7.3, dan promotion baru ada di PHP 8.0.
     */
    public function __construct(Pld2026Lokasi $lokasi)
    {
        $this->lokasi = $lokasi;
    }

    /**
     * @return void
     */
    public function compose(View $view)
    {
        // Tanggal di FAQ harus tercetak "4 November 2026", bukan gaya Inggris.
        // Controller halaman pemanggil belum tentu menyetelnya, jadi disetel di
        // sini juga — idempoten, dan menjamin modal benar di halaman mana pun.
        Carbon::setLocale('id');

        // Master lokasi bisa tidak terbaca (database live mati). Partial-nya
        // sudah punya kalimat cadangan, jadi halaman tetap ter-render.
        try {
            $daftarKota = $this->lokasi->kota();
        } catch (\Throwable $e) {
            $daftarKota = [];
        }

        $batas = Pld2026Pengaturan::ambil('batas_pendaftaran');

        $view->with([
            'wilayah' => Pld2026Pengaturan::ambil('wilayah'),
            'daftarKota' => $daftarKota,
            'biayaPerOrang' => (int) Pld2026Pengaturan::ambil('biaya_pendaftaran'),
            'batasPendaftaran' => filled($batas) ? Carbon::parse($batas) : null,
        ]);
    }
}
