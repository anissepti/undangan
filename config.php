<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$file_data   = __DIR__ . '/data_undangan.json';
$file_tamu   = __DIR__ . '/tamu.json';
$file_ucapan = __DIR__ . '/ucapan.json';
$upload_dir  = __DIR__ . '/uploads/';

if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0755, true);
}

$default_data = [
    'password_admin'   => 'anis2027',
    'wanita_panggilan' => 'Anis',
    'wanita_lengkap'   => 'Anis Septi Budiani, S.Kom., M.Kom.',
    'wanita_ortu'      => 'Putri dari Bapak ... & Ibu ...',
    'wanita_ig'        => '@anisseptib',
    'pria_panggilan'   => 'Aril',
    'pria_lengkap'     => 'Aril Rasyah',
    'pria_ortu'        => 'Putra dari Bapak ... & Ibu ...',
    'pria_ig'          => '@arilrasyah',
    'tanggal_acara'    => '2027-02-01 09:00:00',
    'tanggal_teks'     => 'Senin, 1 Februari 2027',
    'jam_akad'         => '09.00 WIB – Selesai',
    'jam_resepsi'      => '11.00 WIB – Selesai',
    'lokasi_nama'      => 'Kediaman Mempelai Wanita',
    'lokasi_alamat'    => 'Kp. Tegal Panjang RT 004 RW 001, Kec. Kibin, Kab. Serang, Banten',
    'google_maps_url'  => 'https://maps.google.com/?q=Kibin,Serang,Banten',
    'turut_mengundang' => 'Segenap Keluarga Besar Mempelai Wanita & Mempelai Pria',
    'bank1_nama'       => 'Bank Mandiri',
    'bank1_rek'        => '1234567890123',
    'bank1_an'         => 'Anis Septi Budiani',
    'bank2_nama'       => 'DANA / BCA / E-Wallet',
    'bank2_rek'        => '081234567890',
    'bank2_an'         => 'Anis Septi Budiani',
    'story1_tahun'     => 'Awal Pertemuan',
    'story1_judul'     => 'Takdir yang Mempertemukan',
    'story1_isi'       => 'Berawal dari perkenalan sederhana yang penuh doa, kami belajar memahami arti kesabaran dan ketulusan.',
    'story2_tahun'     => 'Menuju Halal',
    'story2_judul'     => 'Komitmen & Restu Keluarga',
    'story2_isi'       => 'Dengan restu kedua orang tua, kami memantapkan langkah untuk menyatukan niat dalam ikatan suci pernikahan.',
    'story3_tahun'     => '1 Februari 2027',
    'story3_judul'     => 'Hari Bahagia Akad & Resepsi',
    'story3_isi'       => 'Momen sakral awal perjalanan ibadah terpanjang kami bersama keluarga dan sahabat tercinta.',
    'galeri'           => []
];

if (!file_exists($file_data)) {
    @file_put_contents($file_data, json_encode($default_data, JSON_PRETTY_PRINT));
}
$saved_data = file_exists($file_data) ? (json_decode(file_get_contents($file_data), true) ?: []) : [];
$config = array_merge($default_data, $saved_data);

if (!file_exists($file_tamu)) {
    $default_tamu = [
        ['id' => uniqid(), 'nama' => 'Keluarga Besar PT Pigeon Indonesia', 'kategori' => 'Rekan Kerja'],
        ['id' => uniqid(), 'nama' => 'Sahabat & Tetangga Kibin', 'kategori' => 'Sahabat']
    ];
    @file_put_contents($file_tamu, json_encode($default_tamu, JSON_PRETTY_PRINT));
}
$daftar_tamu = file_exists($file_tamu) ? (json_decode(file_get_contents($file_tamu), true) ?: []) : [];

if (!file_exists($file_ucapan)) {
    $default_ucapan = [
        [
            'id' => uniqid(),
            'nama' => 'Rekan & Sahabat',
            'kehadiran' => 'Hadir',
            'jumlah' => 2,
            'pesan' => 'Selamat menempuh hidup baru Anis & Aril! Semoga menjadi keluarga sakinah, mawaddah, warahmah.',
            'waktu' => 'Baru saja'
        ]
    ];
    @file_put_contents($file_ucapan, json_encode($default_ucapan, JSON_PRETTY_PRINT));
}
$daftar_ucapan = file_exists($file_ucapan) ? (json_decode(file_get_contents($file_ucapan), true) ?: []) : [];

// Base URL folder saat ini
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$dir_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$base_folder_url = $protocol . $_SERVER['HTTP_HOST'] . $dir_path . '/';