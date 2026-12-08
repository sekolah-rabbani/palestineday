<?php

namespace App\Http\Controllers;

use App\Services\Pld2026Email;
use Illuminate\Http\Request;

/**
 * Palestine Day 2026 — pemeriksaan kesiapan jalur email.
 *
 * Dipanggil panel admin (project sebelah) lewat header `X-Pld2026-Token` yang
 * sama dengan API verifikasi. Tugasnya satu: mengirim SATU email percobaan ke
 * alamat yang ditunjuk pemanggil, lalu melaporkan bisa/tidaknya pengiriman
 * beserta sebabnya.
 *
 * KENAPA HARUS MENGIRIM SUNGGUHAN. Kuota harian Gmail tidak bisa dilihat dari
 * luar: LOGIN dan MAIL FROM diterima dengan normal walaupun batasnya sudah
 * habis, dan penolakan baru muncul di tahap DATA. Pemeriksaan yang hanya
 * menyambung ke SMTP karena itu akan menjawab "siap" justru pada keadaan yang
 * paling perlu diketahui — dan panel admin akan mengirim ulang puluhan email
 * yang pasti gagal.
 *
 * Alamat tujuannya ditentukan PEMANGGIL, bukan ditulis di sini: panel admin
 * yang tahu alamat panitia yang mau menerima surat percobaan itu.
 */
class Pld2026CekEmailController extends Controller
{
    public function cek(Request $request)
    {
        $data = $request->validate([
            'ke' => 'required|email|max:150',
        ], [
            'ke.required' => 'Alamat email tujuan percobaan wajib diisi.',
            'ke.email' => 'Alamat email tujuan percobaan belum benar.',
        ]);

        $pengirim = app(Pld2026Email::class);
        $siap = $pengirim->ujiKirim($data['ke']);
        $galat = $pengirim->galatTerakhir();

        return response()->json([
            'siap' => $siap,
            'ke' => $data['ke'],
            'catatan' => $siap
                ? 'Email percobaan terkirim ke ' . $data['ke'] . '. Kirim ulang email pendaftaran sudah bisa dilakukan.'
                : (Pld2026Email::ringkasGalat($galat) ?? 'Pengiriman gagal, sebabnya tidak dikenali.'),
            // Pesan mentah ikut dikirim supaya panel admin bisa menyimpannya
            // untuk penelusuran; yang ditampilkan ke panitia tetap `catatan`.
            'galat_mentah' => $galat,
            'dicek_pada' => now()->toDateTimeString(),
        ], $siap ? 200 : 502);
    }
}
