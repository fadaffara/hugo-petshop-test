<?php

/*
| Nilai cadangan. Profil toko, DP, rekening, dan QRIS bisa diubah admin di Pengaturan (/admin/settings);
| nilai dari tabel settings selalu diutamakan. Lihat App\Support\Toko.
*/
return [
    'nama' => 'Hugo Petshop',
    'kota' => 'Purwokerto',

    // Nomor WhatsApp konsultasi, format internasional tanpa "+"
    'wa_admin' => '6281286661860',
    'telepon' => '0812 8666 1860',
    'email' => 'hugopetshoppwt@gmail.com',
    'instagram' => '@hugo.petshop',

    'alamat' => 'Jl. Pasar Wage No. 11, Kauman Lama, Purwokerto Lor, Purwokerto Timur, Banyumas 53114',
    'jam_buka' => 'Senin–Sabtu 09.00–20.00 WIB · Minggu 09.00–17.00 WIB',

    // Tautan resmi (Kontak & Footer landing page)
    'tautan' => [
        'maps' => 'https://www.google.com/maps/place/HUGO+PETSHOP/@-7.4269869,109.24862,17z/data=!3m1!4b1!4m6!3m5!1s0x2e655f006ceb216d:0xad80ac99499d3b71!8m2!3d-7.4269869!4d109.24862!16s%2Fg%2F11l_2wmh75?entry=ttu&g_ep=EgoyMDI2MTEzMC4wIKXMDSoASAFQAw%3D%3D',
        'whatsapp' => 'https://wa.me/6281286661860',
        'shopee' => 'https://shopee.co.id/hugo.petshop',
        'tiktok' => 'https://www.tiktok.com/@hugo.petshop?_r=1',
        'grab' => 'https://r.grab.com/g/2-2-6-C7KFRXJWVUMCHA',
    ],

    'gratis_ongkir_min' => 150000,

    'dp' => [
        'persen' => 50,
        'batas_jam' => 1,
    ],

    'rekening' => [
        'bank' => 'BCA',
        'nomor' => '0462426036',
        'atas_nama' => 'Julio Adinugroho',
    ],

    'booking' => [
        'maks_hari_ke_depan' => 60,
        'maks_hari_menginap' => 30,
    ],

    'pengingat_grooming_hari' => 30,

    'syarat_penitipan' => [
        'Hewan <b>WAJIB</b> sudah divaksinasi dalam jangka waktu 1 tahun terakhir.',
        'Tidak ada kutu atau caplak (jika ada, <b>WAJIB</b> bersedia diberikan obat kutu).',
        'Hewan <b>WAJIB</b> dalam kondisi sehat.',
    ],

    'ketentuan_grooming' => [
        'Datang 10 menit sebelum jadwal. Keterlambatan lebih dari 30 menit dapat dijadwalkan ulang.',
        'Hewan dengan kutu/jamur parah atau kondisi tidak sehat dapat ditunda demi keamanan.',
        'Hewan yang galak/agresif dapat dikenakan penanganan khusus sesuai keputusan groomer.',
    ],

    // Checklist wajib Health Report Pet Hotel (tidak ada suhu tubuh)
    'checklist_pet_hotel' => [
        'Jadwal makan pagi',
        'Jadwal makan sore',
        'Waktu lepas kandang / jalan-jalan',
        'Kebersihan bulu & kulit luar',
        'Kebersihan telinga & mata luar',
        'Kebersihan kuku & telapak',
    ],
];
