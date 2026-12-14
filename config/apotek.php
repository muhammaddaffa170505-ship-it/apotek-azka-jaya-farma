<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Identitas Resmi Apotek Azka Jaya Farma
    |--------------------------------------------------------------------------
    */
    'identitas' => [
        'nama' => 'APOTEK AZKA JAYA FARMA',
        'alamat' => 'Jln. Baringin RT 003/RW 013, Kel. Balai Gadang, Kec. Koto Tangah, Padang.',
        'hp' => '081977040153',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Jatuh Tempo Pembayaran Penerimaan Obat (PBF)
    |--------------------------------------------------------------------------
    |
    | Mengatur jumlah hari sebelum tanggal jatuh tempo di mana sistem mulai
    | menampilkan pengingat pembayaran faktur yang belum lunas.
    |
    */
    'pembelian' => [
        'due_reminder_days' => (int) env('PEMBELIAN_DUE_REMINDER_DAYS', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Profil Tim Pengembang (Ditampilkan pada Bagian About Halaman Login)
    |--------------------------------------------------------------------------
    |
    | Letakkan foto asli tim di public/images/tim-pengembang.jpg (atau .png/.webp)
    | dan isi daftar anggota di bawah jika ingin menampilkan nama & peran.
    |
    */
    'tim_pengembang' => [
        'foto' => 'images/tim-pengembang.jpg',
        'caption' => 'Tim Pengembang Sistem Informasi Manajemen Apotek Azka Jaya Farma',
        'anggota' => [
            ['nama' => 'Rajib Hakim', 'peran' => 'Project Manager'],
            ['nama' => 'Aisyah Tul Akbar', 'peran' => 'System Analyst'],
            ['nama' => 'Zaqqi Aulia Kenza', 'peran' => 'Solution/Design Lead'],
            ['nama' => 'Muhammad Daffa', 'peran' => 'Development Lead'],
            ['nama' => 'Tila Sri Wahyuni', 'peran' => 'Business/Requirements Lead'],
            ['nama' => 'Tintia Dea Zammiati', 'peran' => 'QA/Documentation Lead'],
        ],
    ],
];
