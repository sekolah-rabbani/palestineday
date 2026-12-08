# 🎨 Design System & Guidelines: PLD 2026

## 1. Brand Identity & Vibe
*   **Kata Kunci:** Playful, Retro-Pop, Ceria, Kreatif, Ramah Anak, Bertekstur.
*   **Gaya Visual:** Menggunakan blok warna yang solid dan kontras, dipadukan dengan bentuk-bentuk organik/geometris yang memiliki tekstur *noise/grainy* (seperti stempel atau sablon).

## 2. Typography
AI Agent harus menggunakan aturan berikut untuk teks:
*   **Primary Font (Headings):** `Mrs Beasley`
    *   *Karakter:* Tebal, membulat, playful, sedikit bergaya retro.
    *   *Penggunaan:* Judul utama (H1, H2), Hero text, atau elemen navigasi yang menonjol.
    *   *Fallback:* Jika font tidak tersedia, gunakan font *cursive* atau *display* yang tebal dan membulat.
*   **Secondary Font (Body & UI):** `Hello Monday`
    *   *Karakter:* Sans-serif membulat, bersih, mudah dibaca, tetap terasa santai.
    *   *Penggunaan:* Paragraf (body text), tombol, label, sub-judul (H3, H4).
    *   *Fallback:* Gunakan font seperti `Nunito`, `Quicksand`, atau `Varela Round`.

## 3. Color Palette
Gunakan kode HEX berikut secara ketat untuk menjaga konsistensi:
*   **Background Utama:** `#F9FAE5` (Off-white/cream lembut, terlihat dari background style guide).
*   **Aksen Merah Coral:** `#E35555`
*   **Aksen Hijau Muda:** `#D4FF7D`
*   **Aksen Kuning Cerah:** `#FFDD39`
*   **Aksen Pink Lembut:** `#FFA6BE`
*   **Aksen Biru Langit:** `#11ADF0`
*   **Aksen Oranye:** `#FFA90A`
*   **Aksen Hijau Limau:** `#9DD91A`
*   **Aksen Ungu Pastel:** *(Gunakan warna ungu pastel sesuai visual pada gambar referensi kedua)*

## 4. Shape Assets (Aset Bentuk)
AI Agent wajib menggunakan aset gambar dari direktori: `assets/images/pld2026/shapes/`
Semua bentuk memiliki tekstur *grainy/noise*. Urutan penamaan (kiri ke kanan, atas ke bawah):

| Nama File | Deskripsi Visual | Warna Dasar | Penggunaan yang Disarankan |
| :--- | :--- | :--- | :--- |
| `shape_1.png` | Bunga/Bintang bersudut tumpul | Kuning | Ikon list, background card |
| `shape_2.png` | Tangga/Tumpukan kotak turun | Ungu | Indikator progres, dekorasi sudut |
| `shape_3.png` | Awan / Kerikil membulat | Biru | Background teks, bubble chat |
| `shape_4.png` | Matahari bersudut tajam | Oranye | Badge promo, elemen penarik perhatian |
| `shape_5.png` | Setengah lingkaran bergerigi | Pink | Pembatas section (divider) |
| `shape_6.png` | Pita / Bendera terlipat | Pink | Elemen dekoratif sudut halaman |
| `shape_7.png` | Salib / Plus dari kotak-kotak | Biru | Ikon tombol, pola background |
| `shape_8.png` | Semanggi / Kupu-kupu | Pink | Ikon fitur, background ikon |
| `shape_9.png` | Lingkaran penuh | Oranye | Avatar background, tombol |
| `shape_10.png`| Bintang bersudut banyak | Biru | Highlight, elemen superlatif |

## 5. UI/UX Implementation Rules
Saat AI Agent menghasilkan kode (HTML/CSS/Tailwind) atau desain, patuhi aturan berikut:
1.  **Layout Blocky & Grid:** Gunakan layout berbasis grid yang tegas (seperti pada gambar kedua). Setiap kotak bisa memiliki warna background yang berbeda-beda.
2.  **Kontras Tinggi:** Tempatkan bentuk (`shape_*.png`) di atas background yang kontras. Contoh: Letakkan `shape_1.png` (Kuning) di atas background `#E35555` (Merah).
3.  **Border Radius:** Gunakan sudut yang membulat pada komponen UI (tombol, card) agar selaras dengan bentuk *shape* yang organik. Hindari sudut tajam 90 derajat.
4.  **Tekstur:** Jangan menghilangkan tekstur *grainy* pada shape. Jika menggunakan CSS, Anda bisa menambahkan *noise overlay* pada elemen UI jika tidak menggunakan gambar shape.
5.  **Tombol (Buttons):** Gunakan warna solid dari palet (misal: Biru `#11ADF0`), teks putih atau hitam dengan font `Hello Monday`, dan bentuk *pill* (sangat membulat).

## 6. Contoh Prompt untuk AI (System Instruction)
*"Anda adalah UI Designer untuk website PLD 2026. Gunakan panduan Design MD ini. Buatlah halaman landing page yang ceria. Gunakan background utama `#F9FAE5`. Buat section hero dengan background `#FFA6BE` dan letakkan `shape_4.png` di sudut kanan atas. Gunakan font 'Mrs Beasley' untuk judul dan 'Hello Monday' untuk paragraf. Pastikan semua elemen memiliki kesan playful dan retro."*