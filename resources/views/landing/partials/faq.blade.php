@use('App\Support\WhatsAppLink')

{{-- Isi FAQ ditulis langsung di sini. Ubah teks di array bila aturan toko berubah. --}}
@php
    $faq = [
        [
            'Apakah saya harus membuat akun untuk reservasi?',
            'Ya. Dengan akun, profil anabul Anda (termasuk berat badan untuk tarif Pet Hotel anjing) tersimpan, status pesanan bisa dipantau, dan Healthy Report Card dari setiap perawatan bisa diunduh kapan saja. Pendaftaran gratis dan hanya meminta nama, email, nomor WhatsApp, dan kata sandi.',
        ],
        [
            'Berapa DP yang harus dibayar dan bagaimana caranya?',
            'DP adalah 50% dari total biaya, berlaku untuk Grooming maupun Pet Hotel. Setelah reservasi dibuat, Anda diarahkan ke halaman pembayaran yang menampilkan nominal DP dan QR Code QRIS toko. Scan, transfer sesuai nominal, lalu unggah foto bukti transfernya di halaman yang sama.',
        ],
        [
            'Bagaimana jika saya terlambat membayar DP?',
            'Anda punya waktu 1 jam sejak reservasi dibuat. Jika bukti transfer belum diunggah setelah itu, reservasi dibatalkan otomatis dan jadwal atau kandang dilepas untuk pelanggan lain. Jika bukti sudah diunggah sebelum 1 jam, reservasi Anda tidak hangus dan menunggu verifikasi admin.',
        ],
        [
            'Kapan jadwal saya benar-benar terkunci?',
            'Setelah admin memeriksa bukti transfer dan mengonfirmasi DP, status pesanan berubah menjadi Terkonfirmasi. Sebelum itu, slot atau kandang ditahan sementara untuk Anda selama masih dalam batas waktu bayar atau menunggu verifikasi.',
        ],
        [
            'Bagaimana Pet Hotel dihitung?',
            'Per hari, dan hari check-out tidak dihitung: menginap tanggal 5 sampai 8 berarti 3 hari. Kucing Rp 45.000 per hari. Anjing mengikuti berat badan: Small (di bawah 4 kg) Rp 40.000, Medium (4 sampai 10 kg) Rp 60.000, dan Large (di atas 10 kg) Rp 80.000 per hari. Harga sudah termasuk tempat makan dan minum, air minum, update video 1x sehari, waktu bermain pagi dan sore, serta pasir khusus kucing.',
        ],
        [
            'Apa syarat menitipkan hewan di Pet Hotel?',
            'Hewan wajib sudah divaksinasi dalam 1 tahun terakhir, tidak ada kutu atau caplak (jika ada, wajib bersedia diberikan obat kutu), dan dalam kondisi sehat. Anda menyetujui syarat ini saat membuat reservasi Pet Hotel.',
        ],
        [
            'Kapan saya membayar sisa tagihan?',
            'Sisa 50% dibayar setelah perawatan selesai, langsung di toko. Admin akan menandai pesanan Anda sebagai lunas.',
        ],
        [
            'Bisakah saya mengubah jadwal yang sudah dibuat?',
            'Bisa, selama reservasi belum dimulai. Hubungi admin lewat WhatsApp. Admin dapat menjadwal ulang ke tanggal atau jam lain yang masih tersedia.',
        ],
        [
            'Apa itu Healthy Report Card?',
            'Laporan PDF dari setiap perawatan: hasil pengamatan fisik, daftar tindakan yang dikerjakan, catatan groomer, saran perawatan di rumah, serta foto sebelum dan sesudah perawatan. Unduh dari menu Riwayat di dashboard setelah layanan selesai.',
        ],
    ];
@endphp

<section id="faq" class="scroll-mt-20 bg-white py-20">
    <div class="mx-auto grid max-w-6xl gap-12 px-5 lg:grid-cols-[0.8fr_1.2fr]">
        <div>
            <h2 class="font-display text-3xl font-extrabold leading-tight tracking-tight text-lagoon sm:text-4xl">
                Pertanyaan yang sering diajukan
            </h2>
            <p class="mt-3 max-w-sm leading-relaxed text-ink/75">
                Belum menemukan jawabannya? Tanyakan langsung ke admin sebelum Anda mendaftar atau memesan.
            </p>
            <a href="{{ WhatsAppLink::konsultasi() }}" target="_blank" rel="noopener"
               class="mt-6 inline-block rounded-full border-2 border-lagoon px-6 py-3 text-sm font-bold text-lagoon hover:bg-lagoon hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon focus-visible:ring-offset-2">
                Konsultasi lewat WhatsApp
            </a>
        </div>

        <div class="divide-y divide-lagoon/15 border-y border-lagoon/15">
            @foreach ($faq as [$tanya, $jawab])
                <details class="group py-1" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-lg py-4 text-left font-display text-lg font-bold text-ink marker:content-none hover:text-lagoon focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon [&::-webkit-details-marker]:hidden">
                        {{ $tanya }}
                        <svg viewBox="0 0 20 20" class="h-5 w-5 shrink-0 text-lagoon transition-transform group-open:rotate-180 motion-reduce:transition-none" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/>
                        </svg>
                    </summary>
                    <p class="pb-5 pr-9 text-sm leading-relaxed text-ink/80">{{ $jawab }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
