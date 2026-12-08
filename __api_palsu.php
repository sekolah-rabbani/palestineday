<?php

/*
 * API kelas tiruan untuk pengujian sementara — DIHAPUS setelah selesai.
 *
 * Meniru bentuk balasan /api/gen/v1/kelas yang diberikan pemilik, sekaligus
 * MENCATAT header X-GenInternal-Token yang diterima. Pencatatan itu yang
 * membuktikan sisi server benar-benar mengirim tokennya — kalau tidak, tes
 * ini cuma membuktikan JSON-nya bisa dibaca.
 *
 * Dijalankan dengan: php -S 127.0.0.1:8899 __api_palsu.php
 */

$token = isset($_SERVER['HTTP_X_GENINTERNAL_TOKEN']) ? $_SERVER['HTTP_X_GENINTERNAL_TOKEN'] : '(tidak ada)';
file_put_contents(__DIR__ . '/__api_palsu_header.txt', $token);

header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'data' => [
        [
            'id_kelas' => 1, 'id_tingkat' => 1, 'id_sekolah' => 'ARC',
            'nama_kelas' => 'Kober Said bin Amr', 'status' => 1, 'status_kelas' => 1,
            'tingkat' => ['id_tingkat' => 1, 'nama_tingkat' => 'Kober', 'grup_jenjang' => 'KB', 'seq' => 1, 'status' => 1],
        ],
        [
            'id_kelas' => 2, 'id_tingkat' => 2, 'id_sekolah' => 'ARC',
            'nama_kelas' => 'Abu Bakar Ash-Shiddiq', 'status' => 1, 'status_kelas' => 1,
            'tingkat' => ['id_tingkat' => 2, 'nama_tingkat' => 'TK A', 'grup_jenjang' => 'TK', 'seq' => 2, 'status' => 1],
        ],
        [
            'id_kelas' => 3, 'id_tingkat' => 4, 'id_sekolah' => 'ARC',
            'nama_kelas' => 'Umar bin Khattab', 'status' => 1, 'status_kelas' => 1,
            'tingkat' => ['id_tingkat' => 4, 'nama_tingkat' => 'Kelas 1', 'grup_jenjang' => 'SD', 'seq' => 4, 'status' => 1],
        ],
        [
            'id_kelas' => 4, 'id_tingkat' => 5, 'id_sekolah' => 'ARC',
            'nama_kelas' => 'Utsman bin Affan', 'status' => 1, 'status_kelas' => 1,
            'tingkat' => ['id_tingkat' => 5, 'nama_tingkat' => 'Kelas 2', 'grup_jenjang' => 'SD', 'seq' => 5, 'status' => 1],
        ],
        [
            'id_kelas' => 5, 'id_sekolah' => 'ARC', 'nama_kelas' => 'Kelas Lama Nonaktif', 'status' => 0,
            'tingkat' => ['nama_tingkat' => 'Kelas 3', 'grup_jenjang' => 'SD', 'seq' => 6, 'status' => 1],
        ],
        [
            'id_kelas' => 6, 'id_sekolah' => 'CMB', 'nama_kelas' => 'Kelas Bandung 2', 'status' => 1,
            'tingkat' => ['nama_tingkat' => 'Kelas 1', 'grup_jenjang' => 'SD', 'seq' => 4, 'status' => 1],
        ],
        [
            'id_kelas' => 7, 'id_sekolah' => 'UBR', 'nama_kelas' => 'SMP QLP 7A', 'status' => 1,
            'tingkat' => ['nama_tingkat' => 'Kelas 7', 'grup_jenjang' => 'SMP', 'seq' => 10, 'status' => 1],
        ],
    ],
]);
