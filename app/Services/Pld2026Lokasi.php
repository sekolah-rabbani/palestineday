<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Data master lokasi — Palestine Day 2026
|--------------------------------------------------------------------------
| Satu-satunya tempat kota dan unit Sekolah Rabbani dibaca. Dipakai bersama
| oleh formulir pendaftaran (yang butuh dropdown bertingkat) dan landing page
| (yang menyebut cakupan wilayahnya dalam kalimat).
|
| Sebelumnya hanya Pld2026PendaftaranController yang punya query ini; landing
| page menyebut "se-Indonesia" secara hardcode padahal daftar kota di master
| sudah jelas terbatas. Menaruhnya di satu service membuat kalimat di landing
| page selalu mengikuti data yang sama dengan dropdown pendaftaran.
*/
class Pld2026Lokasi
{
    /**
     * Kota yang ditampilkan menyatu dengan kota lain, di luar `lokasi` mentah.
     *
     * Kunci = nilai `lokasi` di master, nilai = kota yang menampungnya. Ini
     * HANYA berlaku untuk pilihan di dropdown; master `m_lokasi_sekolah` tidak
     * ikut diubah. Kolom `lokasi` di sana adalah kebenaran geografis yang juga
     * dipakai jalur PL lama dan pesan WhatsApp ("pengambilan racepack di
     * Cimahi"), jadi tidak boleh ditumpangi keputusan tampilan.
     *
     * Unitnya tidak ikut berganti nama: label unit dibaca dari
     * mst_lokasi_sub.sublokasi, jadi "TK Cimahi" tetap tampil apa adanya di
     * bawah pilihan Bandung.
     */
    private const KOTA_GABUNGAN = [
        'Cimahi' => 'Bandung',
    ];

    /**
     * Semua kota yang punya unit aktif, terurut A–Z.
     *
     * Digabung berdasarkan kolom `lokasi`, bukan kode sekolah: ARC (Bandung),
     * CMB (Bandung 2), dan UBR (SMP QLP) adalah tiga kode sekolah terpisah
     * yang semuanya berlokasi "Bandung", dan panitia ingin ketiganya tampil
     * sebagai satu pilihan kota. Kota yang ber-`lokasi` "Cimahi" menyusul ke
     * Bandung lewat KOTA_GABUNGAN di atas.
     *
     * @return array<int, string>
     */
    public function kota(): array
    {
        return DB::connection('mysql_secondary')
            ->table('m_lokasi_sekolah')
            ->where('status', 1)
            ->whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->distinct()
            ->pluck('lokasi')
            ->map(fn ($kota) => self::KOTA_GABUNGAN[$kota] ?? $kota)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Unit (sublokasi) milik satu kota, terurut sesuai `urutan`.
     *
     * Satu kota bisa menaungi beberapa kode sekolah sekaligus, jadi yang
     * dicari adalah unit milik SEMUA kode sekolah di kota itu — bukan satu
     * kode saja. Kota gabungan (lihat KOTA_GABUNGAN) mencakup kode sekolah
     * dari beberapa nilai `lokasi` mentah, jadi pencariannya whereIn.
     *
     * @return \Illuminate\Support\Collection
     */
    public function unit($kota)
    {
        $kodeSekolah = DB::connection('mysql_secondary')
            ->table('m_lokasi_sekolah')
            ->where('status', 1)
            ->whereIn('lokasi', $this->lokasiMentah($kota))
            ->pluck('kode_sekolah')
            ->all();

        if (empty($kodeSekolah)) {
            return collect();
        }

        return DB::connection('mysql_secondary')
            ->table('mst_lokasi_sub')
            ->whereIn('id_lokasi', $kodeSekolah)
            ->where('status', 1)
            ->orderBy('urutan')
            ->get(['id', 'sublokasi', 'id_lokasi']);
    }

    /**
     * SELURUH unit aktif di semua kota, masing-masing beserta kotanya.
     *
     * Dibuat untuk panel panitia on-the-spot, tempat memilih kota lebih dulu
     * lalu menunggu daftar unitnya dimuat berarti dua kali sentuh dan satu
     * putaran jaringan di depan antrean. Jumlah unitnya kecil (belasan), jadi
     * seluruhnya dikirim sekaligus di dalam HTML halaman dan panitia memilih
     * satu kali saja.
     *
     * Hasilnya SENGAJA dibangun dari m_lokasi_sekolah yang aktif, sama seperti
     * unit() dan kotaDariUnit() — bukan langsung dari mst_lokasi_sub. Dua
     * sebabnya: unit milik sekolah yang dinonaktifkan tidak boleh muncul, dan
     * setiap unit di sini dijamin punya kota yang benar-benar ada di kota().
     * Unit yang lolos tanpa kota akan tersimpan dengan kolom `kota` kosong,
     * dan itu ditolak validasi.
     *
     * @return array<int, array{id: string, nama: string, id_lokasi: string, kota: string}>
     */
    public function semuaUnit(): array
    {
        $sekolah = DB::connection('mysql_secondary')
            ->table('m_lokasi_sekolah')
            ->where('status', 1)
            ->whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->get(['kode_sekolah', 'lokasi']);

        // kode_sekolah => kota, sudah melewati KOTA_GABUNGAN. Dijadikan peta
        // supaya pencocokan berikutnya tidak perlu query per unit.
        $kotaPerSekolah = [];

        foreach ($sekolah as $s) {
            $kotaPerSekolah[(string) $s->kode_sekolah] =
                self::KOTA_GABUNGAN[$s->lokasi] ?? $s->lokasi;
        }

        if ($kotaPerSekolah === []) {
            return [];
        }

        $unit = DB::connection('mysql_secondary')
            ->table('mst_lokasi_sub')
            ->whereIn('id_lokasi', array_keys($kotaPerSekolah))
            ->where('status', 1)
            ->orderBy('urutan')
            ->get(['id', 'sublokasi', 'id_lokasi']);

        $hasil = [];

        foreach ($unit as $u) {
            $kota = $kotaPerSekolah[(string) $u->id_lokasi] ?? null;

            // Sekolah yang tidak aktif di m_lokasi_sekolah tidak ada di peta,
            // dan unitnya dibuang — sama dengan yang dilakukan unit().
            if ($kota === null) {
                continue;
            }

            $hasil[] = [
                'id'        => (string) $u->id,
                'nama'      => (string) $u->sublokasi,
                'id_lokasi' => (string) $u->id_lokasi,
                'kota'      => (string) $kota,
            ];
        }

        return $hasil;
    }

    /**
     * Semua nilai `lokasi` mentah yang tergabung ke satu kota.
     *
     * "Bandung" mengembalikan ['Bandung', 'Cimahi']; kota tanpa gabungan
     * mengembalikan dirinya sendiri.
     *
     * @return array<int, string>
     */
    private function lokasiMentah($kota): array
    {
        return array_merge([$kota], array_keys(self::KOTA_GABUNGAN, $kota, true));
    }

    /**
     * Kota yang harus DISIMPAN untuk sebuah unit.
     *
     * Berbeda dari kota() di atas: yang itu menyusun pilihan dropdown,
     * sedangkan yang ini menjawab "kalau pendaftarnya memilih unit X, apa yang
     * tercatat di kolom `kota`". Nilainya harus SAMA PERSIS dengan yang
     * dihasilkan formulir online, karena kolom `kota` divalidasi terhadap
     * daftar kota() (lihat Pld2026PendaftaranController::aturanValidasi) —
     * nilai yang tidak ada di daftar itu akan ditolak.
     *
     * Karena itu KOTA_GABUNGAN ikut diterapkan di sini, bukan hanya di
     * dropdown: pendaftar yang memilih TK Cimahi tersimpan berkota "Bandung",
     * dan jalur on-the-spot harus mencatat hal yang sama. Kalau tidak, dua
     * pendaftar dari unit yang sama akan muncul di bawah nama kota yang
     * berbeda begitu rekapnya dikelompokkan.
     *
     * Mengembalikan null bila unitnya tidak dikenal, atau bila sekolah
     * induknya tidak aktif — sama seperti detail(), supaya pemanggil tidak
     * perlu membedakan "tidak ada" dari "kosong".
     */
    public function kotaDariUnit($idUnit): ?string
    {
        $idUnit = trim((string) $idUnit);

        if ($idUnit === '') {
            return null;
        }

        $kodeSekolah = DB::connection('mysql_secondary')
            ->table('mst_lokasi_sub')
            ->where('id', $idUnit)
            ->value('id_lokasi');

        if ($kodeSekolah === null || trim((string) $kodeSekolah) === '') {
            return null;
        }

        // status = 1 disamakan dengan kota(): sekolah yang dinonaktifkan tidak
        // boleh lagi menghasilkan pilihan kota, karena kotanya pun tidak akan
        // muncul di dropdown — dan nilainya akan ditolak saat validasi.
        $lokasi = DB::connection('mysql_secondary')
            ->table('m_lokasi_sekolah')
            ->where('kode_sekolah', $kodeSekolah)
            ->where('status', 1)
            ->value('lokasi');

        $lokasi = trim((string) $lokasi);

        if ($lokasi === '') {
            return null;
        }

        return self::KOTA_GABUNGAN[$lokasi] ?? $lokasi;
    }

    /**
     * Satu unit beserta kode sekolah dan jenjangnya.
     *
     * Dibutuhkan endpoint kelas: `id_lokasi` adalah kode sekolah yang dipakai
     * API kelas sebagai `id_sekolah`, dan `grup_jenjang` adalah jenjang unit
     * ini (KB/TK/SD/SMP) — dua-duanya dipakai untuk menyaring daftar kelas
     * supaya pendaftar hanya melihat kelas milik unitnya sendiri, bukan
     * se-kabupaten.
     *
     * Mengembalikan null bila unitnya tidak dikenal atau tidak aktif, supaya
     * pemanggil tidak perlu membedakan "tidak ada" dari "kosong".
     *
     * @return object|null
     */
    public function detail($id)
    {
        return DB::connection('mysql_secondary')
            ->table('mst_lokasi_sub')
            ->where('id', $id)
            ->where('status', 1)
            ->first(['id', 'sublokasi', 'id_lokasi', 'grup_jenjang']);
    }
}
