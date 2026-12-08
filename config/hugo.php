<?php

/*
| Nilai cadangan. Profil toko, DP, dan rekening bisa diubah admin di halaman Pengaturan (/admin/settings);
| nilai dari sana (tabel settings) selalu diutamakan. Lihat App\Support\Toko.
*/
return [
    'nama' => 'Hugo Petshop',

    // Nomor WhatsApp konsultasi, format internasional tanpa tanda "+"
    'wa_admin' => env('HUGO_WA_ADMIN', '6281286661860'),
    'telepon' => env('HUGO_TELEPON', '0812 8666 1860'),
    'email' => env('HUGO_EMAIL'),

    'alamat' => env('HUGO_ALAMAT', 'Purwokerto, Jawa Tengah (alamat lengkap dapat diatur di Pengaturan)'),
    'jam_buka' => env('HUGO_JAM_BUKA', 'Setiap hari, 09.00 sampai 17.00 WIB'),

    // Tautan resmi toko (bagian Kontak dan footer halaman depan)
    'tautan' => [
        'maps' => 'https://www.google.com/maps/place/HUGO+PETSHOP/@-7.4269869,109.24862,17z/data=!3m1!4b1!4m6!3m5!1s0x2e655f006ceb216d:0xad80ac99499d3b71!8m2!3d-7.4269869!4d109.24862!16s%2Fg%2F11l_2wmh75?entry=ttu&g_ep=EgoyMDI2MTEzMC4wIKXMDSoASAFQAw%3D%3D',
        // Embed tanpa API key (koordinat toko)
        'maps_embed' => 'https://www.google.com/maps?q=-7.4269869,109.24862&z=17&output=embed',
        'shopee' => 'https://shopee.co.id/hugo.petshop',
        'tiktok' => 'https://www.tiktok.com/@hugo.petshop?_r=1',
        'grab' => 'https://r.grab.com/g/2-2-6-C7KFRXJWVUMCHA',
    ],

    // Default pembayaran DP (bisa diubah di Pengaturan)
    'dp' => [
        'persen' => 50,   // 50% dari total estimasi biaya, dibulatkan ke atas
        'batas_jam' => 1, // batas bayar DP sejak reservasi dibuat
    ],

    // Cadangan bila QR Code QRIS belum diunggah admin (tampil di halaman pembayaran pelanggan)
    'rekening' => [
        'bank' => env('HUGO_BANK', 'BCA'),
        'nomor' => env('HUGO_REKENING', '1234567890'),
        'atas_nama' => env('HUGO_REKENING_NAMA', 'Hugo Petshop'),
    ],

    'booking' => [
        'maks_hari_ke_depan' => 90, // tanggal paling jauh yang boleh dipesan
        'maks_malam' => 30,         // lama menginap maksimal per reservasi
    ],

    // Smart Care Reminder di dashboard pelanggan
    'pengingat' => [
        'interval_hari_grooming' => 30, // rekomendasi grooming berikutnya = tanggal grooming terakhir + 30 hari
    ],

    // Syarat penitipan (Pet Hotel): tampil di halaman depan dan form reservasi
    'syarat_penitipan' => [
        'Hewan WAJIB sudah divaksinasi dalam jangka waktu 1 tahun terakhir.',
        'Tidak ada kutu atau caplak (jika ada, WAJIB bersedia diberikan obat kutu).',
        'Hewan WAJIB dalam kondisi sehat.',
    ],

    // value => label. Nilai harus sama dengan konstanta VAKSIN_* di model Reservation.
    'status_vaksin' => [
        'lengkap' => 'Sudah vaksin (1 tahun terakhir)',
        'belum_lengkap' => 'Belum lengkap',
        'belum_vaksin' => 'Belum vaksin',
        'tidak_tahu' => 'Tidak tahu',
    ],

    // Pilihan cepat di langkah "Keluhan awal" (disimpan ke kolom reservations.keluhan_tags)
    'tag_keluhan' => [
        'grooming' => [
            'Kutu', 'Jamur', 'Bulu kusut', 'Rontok parah', 'Kulit merah atau gatal',
            'Telinga kotor', 'Bau badan', 'Kuku panjang', 'Takut atau agresif',
        ],
        'penitipan' => [
            'Nafsu makan kurang', 'Alergi makanan', 'Butuh obat rutin',
            'Mudah stres', 'Agresif ke hewan lain', 'Sedang dalam pengobatan',
        ],
    ],

    // Pilihan cepat pengamatan pada Rapor Perawatan (admin). Kunci = nama field di treatment_records.pengamatan.
    'pengamatan' => [
        'bulu_kulit' => ['label' => 'Bulu & kulit', 'opsi' => ['Normal, bersih', 'Kusut', 'Rontok', 'Kering atau berketombe', 'Kemerahan atau luka']],
        'telinga' => ['label' => 'Telinga', 'opsi' => ['Bersih', 'Sedikit kotor', 'Kotor', 'Berbau', 'Kemerahan']],
        'mata' => ['label' => 'Mata', 'opsi' => ['Bersih', 'Berair', 'Belekan', 'Kemerahan']],
        'kuku' => ['label' => 'Kuku', 'opsi' => ['Normal', 'Panjang', 'Patah atau retak']],
        'kutu_jamur' => ['label' => 'Kutu / jamur', 'opsi' => ['Tidak ditemukan', 'Kutu ringan', 'Kutu banyak', 'Caplak', 'Jamur']],
        'perilaku' => ['label' => 'Perilaku', 'opsi' => ['Tenang', 'Aktif dan kooperatif', 'Gelisah', 'Takut', 'Agresif']],
    ],
];
