# Aset Palestine Day 2026

Folder ini khusus untuk gambar Palestine Day 2026 (tema rekor MURI macrame).
Terpisah dari `assets/images/pl/` milik Palestine Day 2025 — jangan campur,
supaya aset 2025 bisa dihapus/diarsipkan sebagai satu kesatuan nanti.

## Aturan penting: harus ada di DUA tempat

Project ini punya dua pohon aset yang **keduanya masih terpakai**, karena
bergantung pada DocumentRoot yang dipakai:

| Lokasi | Terpakai saat |
|---|---|
| `public/assets/images/pld2026/` | docroot diarahkan ke `public/` (mis. `php artisan serve`) |
| `assets/images/pld2026/` | docroot diarahkan ke root project |

Setiap file baru **wajib disalin ke keduanya dengan nama yang sama**.
Ini bukan kelalaian — memang begitu cara repo ini bekerja saat ini.

## Cara memanggil dari Blade

Selalu pakai helper `asset()` dengan path yang sama untuk kedua kondisi:

```blade
<img src="{{ asset('assets/images/pld2026/nama-file.png') }}" alt="...">
```

Jangan pakai prefix `public/` dan jangan pakai path relatif.

## Status

Masih kosong. Landing page fase 1 sengaja dibangun tanpa ketergantungan gambar
(ornamennya murni CSS), supaya halaman tidak menampilkan gambar rusak sebelum
aset resmi dari panitia tersedia.

TODO: konfirmasi panitia — logo, banner, dan foto kegiatan Palestine Day 2026.
