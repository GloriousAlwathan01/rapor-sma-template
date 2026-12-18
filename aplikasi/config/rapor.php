<?php

return [
    'versi' => '0.8.0',
    /* ada setelah pemasangan selesai; selama ada, halaman pemasangan tertutup */
    'penanda' => storage_path('app/terpasang'),
    /* dibaca lewat pengelola file hosting, supaya hanya pemilik server yang bisa memasang */
    'kode_pasang' => storage_path('app/kode-pasang.txt'),
    /* dibuat sendiri oleh pemilik server bila admin lupa kata sandi */
    'pulihkan' => storage_path('app/pulihkan-admin.txt'),
    'env' => app()->environmentFilePath(),
    /* "windows" untuk paket gratis yang dipasang di satu komputer sekolah */
    'paket' => env('RAPOR_PAKET', ''),
    'cadangan' => storage_path('app/cadangan'),
    /* jumlah cadangan otomatis yang disimpan, yang lebih lama dihapus */
    'simpan_cadangan' => (int) env('RAPOR_SIMPAN_CADANGAN', 30),
    'sumber' => 'https://github.com/GloriousAlwathan01/rapor-sma-template',
];
