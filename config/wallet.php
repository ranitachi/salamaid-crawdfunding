<?php

/*
| Batas Saku Kebaikan.
|
| Angka di sini mengikuti peraturan yang berlaku dan kebijakan operasional,
| jadi sengaja tidak ditanam di kode. Konfirmasikan batas saldo dan transaksi
| ke peraturan Bank Indonesia terbaru sebelum dirilis ke publik.
*/
return [
    'topup' => [
        'min' => (int) env('WALLET_TOPUP_MIN', 10_000),
        'max' => (int) env('WALLET_TOPUP_MAX', 10_000_000),
    ],

    'withdrawal' => [
        'min' => (int) env('WALLET_WITHDRAWAL_MIN', 50_000),
        'fee' => (int) env('WALLET_WITHDRAWAL_FEE', 0),

        // Penarikan di atas ambang ini sebaiknya ditinjau lebih ketat.
        'review_threshold' => (int) env('WALLET_WITHDRAWAL_REVIEW_THRESHOLD', 5_000_000),

        // Jeda setelah pengisian saldo sebelum dana boleh ditarik. Mencegah
        // dompet dipakai sebagai jalur pemindahan uang cepat.
        'hold_days_after_topup' => (int) env('WALLET_WITHDRAWAL_HOLD_DAYS', 3),

        // Batas sekali tarik per tingkat verifikasi. 'none' tidak boleh menarik.
        'max_per_level' => [
            'none' => 0,
            'basic' => (int) env('WALLET_WITHDRAWAL_MAX_BASIC', 2_000_000),
            'verified' => (int) env('WALLET_WITHDRAWAL_MAX_VERIFIED', 20_000_000),
        ],
    ],
];
