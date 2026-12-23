<?php

/*
| Biaya layanan platform.
|
| Tarifnya kebijakan komersial, jadi tidak ditanam di kode. Siapa yang
| menanggung biaya ini ditentukan per kampanye lewat kolom campaigns.fee_mode:
|
|   organization : donatur membayar persis nominal yang ia pilih, dan biaya
|                  dipotong dari dana yang bisa dicairkan lembaga.
|   donor        : biaya ditambahkan di atas nominal donasi, sehingga lembaga
|                  menerima nominal itu secara utuh.
|
| Nilai bawaan 0 persen membuat perilaku tidak berubah sampai tarif benar-benar
| ditetapkan, dan selama 0 persen tidak ada baris biaya yang ditampilkan kepada
| donatur.
*/
return [
    'wallet_enabled' => (bool) env('PLATFORM_WALLET_ENABLED', false),

    'fee' => [
        // Persen dari nominal donasi, boleh pecahan (contoh 2.5).
        'percent' => (float) env('PLATFORM_FEE_PERCENT', 0),

        // Biaya tetap per donasi, dalam rupiah.
        'flat' => (int) env('PLATFORM_FEE_FLAT', 0),

        // Batas bawah dan atas setelah persen dan biaya tetap dijumlahkan.
        // 0 pada 'max' berarti tanpa batas atas.
        'min' => (int) env('PLATFORM_FEE_MIN', 0),
        'max' => (int) env('PLATFORM_FEE_MAX', 0),

        // Mode bawaan untuk kampanye baru. 'organization' dipilih supaya
        // donatur tidak pernah dikejutkan tagihan tambahan tanpa keputusan
        // sadar dari lembaga.
        'default_mode' => env('PLATFORM_FEE_DEFAULT_MODE', 'organization'),
    ],
];
