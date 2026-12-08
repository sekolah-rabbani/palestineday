<?php

namespace App\Services;

/**
 * Palestine Day 2026 — pembacaan nominal rupiah dan nomor kontak dari request.
 *
 *--------------------------------------------------------------------------
 * MENGAPA DIPISAH
 *--------------------------------------------------------------------------
 * Semula ketiganya tinggal sebagai method private di
 * Pld2026PendaftaranController. Halaman on-the-spot membutuhkan yang sama
 * persis, dan menyalinnya akan menjadi kesalahan yang mahal: aturan di dalam
 * POLA_RUPIAH menutup bug yang tidak kelihatan sampai ada orang mengetik
 * "100.000" — dan salinan yang sedikit berbeda akan menerima sebagian bentuk
 * yang seharusnya ditolak, tanpa satu pun galat muncul.
 *
 * Karena itu ketiganya tinggal di sini, dan controller lama tetap memanggilnya
 * lewat pembungkus tipis supaya tidak ada pemanggil yang perlu diubah.
 *
 *--------------------------------------------------------------------------
 * KENAPA TIDAK MEMAKAI (int) ATAU floatval() LANGSUNG
 *--------------------------------------------------------------------------
 * Pendaftar mengetik nominal dengan pemisah ribuan: "100.000". PHP membaca
 * string itu sebagai 100 lewat konversi angka — dan aturan validasi `numeric`
 * MELOLOSKANNYA, karena is_numeric("100.000") bernilai benar. Hasilnya nominal
 * yang salah tersimpan tanpa satu pun pesan galat. Di halaman on-the-spot
 * akibatnya lebih langsung lagi: panitia mengetik "150.000", layar menampilkan
 * Rp 150.000, dan yang tersimpan Rp 150.
 *
 * Karena itu titik ribuan dibuang SEBELUM konversi, bukan diserahkan ke PHP.
 */
class Pld2026Uang
{
    /**
     * Bentuk nominal rupiah yang diterima dari formulir.
     *
     * Menerima angka murni ("100000") dan bentuk berlabel ribuan ("100.000").
     * MENOLAK "1.5", "1e5", "100,5", dan apa pun yang bukan angka.
     *
     * Ledakan `(?=.*[1-9])` di depan menolak nominal NOL — "0", "0.000", dan
     * "000" semuanya gagal. Donasi Rp 0 bukan donasi, dan tanpa ledakan ini
     * "0" lolos polanya lalu tersimpan sebagai nol.
     *
     * PERINGATAN: pola ini memuat karakter pipa (`|`) untuk alternasinya.
     * Laravel memecah aturan validasi pada pipa, jadi pola ini WAJIB ditulis
     * sebagai elemen array terpisah:
     *
     *     ['required', 'regex:' . Pld2026Uang::POLA_RUPIAH]     benar
     *     'required|regex:' . Pld2026Uang::POLA_RUPIAH          SALAH
     */
    public const POLA_RUPIAH = '/^(?=.*[1-9])(?:\d+|\d{1,3}(?:\.\d{3})*)$/';

    /**
     * Bentuk nomor WA yang diterima, SESUDAH dinormalkan normalisasiKontak().
     *
     * Dua hal yang dijaga pola ini, dan keduanya punya alasan yang berbeda:
     *
     *   1. Awalan `8` setelah kode negara. Nomor seluler Indonesia selalu
     *      dimulai angka 8; nomor rumah/kantor (62 21 …, 62 22 …) TIDAK akan
     *      pernah bisa dihubungi lewat WhatsApp. Tanpa syarat ini, nomor kantor
     *      yang diketik pendaftar lolos validasi, tersimpan, dan baru ketahuan
     *      salah sesudah pendaftar pergi — yaitu saat tiket gagal terkirim, dan
     *      tidak ada lagi yang bisa memperbaikinya di meja.
     *
     *   2. Panjang 8 sampai 12 angka sesudah kode negara. Batas bawah menolak
     *      nomor yang terpotong saat disalin; batas atas menolak deretan angka
     *      yang jelas bukan nomor (mis. nomor rekening yang salah tempel).
     *
     * Pola ini TIDAK boleh dipakai langsung sebagai aturan validasi: validasi
     * berjalan atas masukan MENTAH, sedangkan pendaftar mengetik "0813-2096-9090"
     * atau "+62 813 2096 9090". Pakailah pesanKontak(), yang menormalkan dulu.
     */
    public const POLA_KONTAK = '/^628[0-9]{7,11}$/';

    /**
     * Membaca nominal rupiah dari request menjadi bilangan bulat.
     *
     * Hanya nilai yang sudah lolos POLA_RUPIAH yang boleh sampai ke sini;
     * "1.5" bukan pengelompokan ribuan yang sah dan ditolak validasi, bukan
     * dibaca 15.
     *
     * Nilai null (kolom opsional yang tidak diisi) menghasilkan 0.
     */
    public static function nominalRupiah($nilai): int
    {
        return (int) str_replace('.', '', (string) $nilai);
    }

    /**
     * Normalisasi nomor WA ke format 62xxxxxxxxxx.
     *
     * Pendaftar menulis nomornya dengan berbagai gaya (08…, +62…, 62…, ada
     * spasi dan tanda hubung), sedangkan kolomnya dipakai panitia untuk
     * menghubungi lewat WhatsApp.
     *
     * Cabang ketiga (`62` diikuti `0…`) BUKAN kelebihan: itulah cara paling
     * wajar orang mengetik kode negara lalu nomor lokalnya apa adanya, dan
     * hasilnya nomor yang sama. Cabang ini lama hanya ada di salinan
     * JavaScript halaman OTS dan tidak ada di sini, sehingga "62081320969090"
     * dinyatakan SAH oleh halaman lalu DITOLAK oleh server — tombolnya hidup,
     * kotak ringkasannya tersembunyi, dan panitia hanya melihat halamannya
     * kembali tanpa satu pun penjelasan. Dua salinan aturan yang sama harus
     * menjawab sama; yang menentukan tetap sisi ini.
     */
    public static function normalisasiKontak($nomor): string
    {
        $angka = preg_replace('/[^0-9]/', '', (string) $nomor);

        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62' . $angka;
        } elseif (str_starts_with($angka, '620')) {
            $angka = '62' . substr($angka, 3);
        }

        return $angka;
    }

    /**
     * Memeriksa nomor WA dari masukan mentah, lalu mengembalikan pesan galat —
     * atau null bila nomornya sah.
     *
     * URUTANNYA PENTING: normalisasi lebih dulu, baru dicocokkan ke POLA_KONTAK.
     * Inilah sebabnya pemeriksaan ini tidak ditulis sebagai `regex:` biasa di
     * daftar aturan validasi. Aturan `regex:` menerima string apa adanya, dan
     * bentuk yang paling sering diketik panitia — "0813-2096-9090" — justru
     * ditolak karenanya, padahal nomornya benar.
     *
     * Mengembalikan PESAN, bukan boolean, supaya redaksinya hanya hidup di satu
     * tempat: controller memakainya lewat `$fail`, dan view memakainya untuk
     * memberi tahu panitia apa yang salah sebelum formulir dikirim. Dua salinan
     * kalimat yang sama cepat atau lambat akan berbeda, dan panitia akan
     * membaca dua penjelasan berbeda untuk kesalahan yang sama.
     */
    public static function pesanKontak($nomor): ?string
    {
        $normal = self::normalisasiKontak($nomor);

        if (preg_match(self::POLA_KONTAK, $normal) === 1) {
            return null;
        }

        return self::PESAN_KONTAK;
    }

    /**
     * Redaksi galat nomor WA, sebagai konstanta tersendiri supaya bisa dikirim
     * UTUH ke skrip di peramban lewat @json(). Skripnya memakai kalimat yang
     * sama persis dengan yang dipakai server, jadi panitia tidak pernah
     * membaca dua penjelasan berbeda untuk satu kesalahan yang sama.
     */
    public const PESAN_KONTAK = 'Nomor WhatsApp belum benar. Tulis nomor seluler '
        . 'Indonesia, mis. 081320969090 atau +6281320969090.';
}
