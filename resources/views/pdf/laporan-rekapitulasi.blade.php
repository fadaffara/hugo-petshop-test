<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Rekapitulasi {{ $d['periode'] }}</title>
<style>
    /* Dompdf: CSS 2.1 saja. Semua tata letak memakai tabel (tanpa flexbox/grid). */
    @page { margin: 28px 0 54px 0; }
    body { margin: 0; padding: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9px; line-height: 1.5; color: #10262B; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; text-align: left; }

    .band { background: #0F4C5C; color: #FFFFFF; padding: 22px 36px 16px 36px; margin-top: -28px; }
    .brand { font-size: 19px; font-weight: bold; color: #FFFFFF; }
    .judul-dok { font-size: 10.5px; color: #FFE9A8; }
    .periode { font-size: 11px; font-weight: bold; color: #FFE9A8; text-align: right; }
    .cetak { font-size: 8px; color: #CFE9E4; text-align: right; }
    .stripe { height: 5px; background: #FFE9A8; }

    .isi { padding: 4px 36px 8px 36px; }
    .h { font-size: 10px; font-weight: bold; color: #0F4C5C; border-bottom: 2px solid #0F4C5C; padding: 0 0 3px 0; margin: 12px 0 6px 0; }
    .lbl { font-size: 8px; color: #4C6A70; }
    .kecil { font-size: 8px; color: #4C6A70; }

    .kartu { border-radius: 6px; padding: 9px 12px; }
    .k1 { background: #E4F3F0; }
    .k2 { background: #0F4C5C; color: #FFFFFF; }
    .k3 { background: #FFE9A8; }
    .angka { font-size: 17px; font-weight: bold; }

    .rekap th { background: #E4F3F0; color: #0B3944; font-size: 8px; padding: 5px 7px; }
    .rekap td { padding: 5px 7px; border-bottom: 1px solid #D5E6EA; }

    .rinci thead { display: table-header-group; }
    .rinci th { background: #0F4C5C; color: #FFFFFF; font-size: 8px; padding: 6px 6px; }
    .rinci td { padding: 5px 6px; border-bottom: 1px solid #D5E6EA; font-size: 8.5px; }
    .rinci tr { page-break-inside: avoid; }
    .rinci .z td { background: #F4FAF8; }
    .rinci .total td { background: #E4F3F0; font-weight: bold; border-top: 2px solid #0F4C5C; border-bottom: 0; }
    .kanan { text-align: right; white-space: nowrap; }
    .lunas { color: #0B3944; font-weight: bold; }
    .belum { color: #CF3160; font-weight: bold; }

    #footer { position: fixed; left: 0; right: 0; bottom: -54px; height: 36px; padding: 10px 36px 0 36px; border-top: 1px solid #CFE9E4; font-size: 8px; color: #4C6A70; background: #FFFFFF; }
</style>
</head>
<body>

<div id="footer">
    <table>
        <tr>
            <td>{{ $d['toko']['nama'] }}, {{ $d['toko']['alamat'] }}</td>
            <td style="text-align: right;">Laporan rekapitulasi, periode {{ $d['periode'] }}</td>
        </tr>
    </table>
</div>

<div class="band">
    <table>
        <tr>
            <td style="width: 50px;"><img src="{{ $d['logo'] }}" width="40" height="40" alt=""></td>
            <td>
                <div class="brand">{{ $d['toko']['nama'] }}</div>
                <div class="judul-dok">Laporan Rekapitulasi Transaksi dan Layanan</div>
            </td>
            <td>
                <div class="periode">{{ $d['periode'] }}</div>
                <div class="cetak">{{ $d['kategori'] }}, dicetak {{ $d['dicetak'] }}</div>
            </td>
        </tr>
    </table>
</div>
<div class="stripe"></div>

<div class="isi">

    {{-- Kartu ringkasan --}}
    <table style="margin-top: 12px;">
        <tr>
            <td style="width: 32%;">
                <div class="kartu k1">
                    <div class="lbl">Total reservasi selesai</div>
                    <div class="angka">{{ $d['ringkasan']['selesai'] }}</div>
                    <div class="kecil">dari {{ $d['ringkasan']['jumlah'] }} transaksi dengan DP terkonfirmasi</div>
                </div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 32%;">
                <div class="kartu k2">
                    <div class="lbl" style="color: #CFE9E4;">Total pendapatan lunas</div>
                    <div class="angka">{{ $d['ringkasan']['pendapatan'] }}</div>
                    <div class="kecil" style="color: #CFE9E4;">Total biaya reservasi yang sudah lunas</div>
                </div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 32%;">
                <div class="kartu k3">
                    <div class="lbl" style="color: #0B3944;">Total DP masuk yang belum lunas</div>
                    <div class="angka">{{ $d['ringkasan']['dp_belum'] }}</div>
                    <div class="kecil" style="color: #0B3944;">Sisa tagihan belum diterima {{ $d['ringkasan']['sisa_belum'] }}</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Per kategori --}}
    <div class="h">Ringkasan per kategori</div>
    <table class="rekap">
        <tr>
            <th>Kategori</th>
            <th class="kanan">Transaksi</th>
            <th class="kanan">Selesai</th>
            <th class="kanan">Pendapatan lunas</th>
            <th class="kanan">DP belum lunas</th>
        </tr>
        @foreach ($d['per_kategori'] as $k)
            <tr>
                <td><b>{{ $k['nama'] }}</b></td>
                <td class="kanan">{{ $k['jumlah'] }}</td>
                <td class="kanan">{{ $k['selesai'] }}</td>
                <td class="kanan">{{ $k['pendapatan'] }}</td>
                <td class="kanan">{{ $k['dp_belum'] }}</td>
            </tr>
        @endforeach
    </table>

    {{-- Rincian --}}
    <div class="h">Rincian transaksi</div>
    @if (count($d['baris']))
        <table class="rinci">
            <thead>
                <tr>
                    <th style="width: 3%;">No</th>
                    <th style="width: 14%;">Jadwal</th>
                    <th style="width: 11%;">Kode booking</th>
                    <th style="width: 13%;">Pemilik</th>
                    <th style="width: 12%;">Hewan</th>
                    <th style="width: 13%;">Layanan</th>
                    <th class="kanan" style="width: 9%;">Total</th>
                    <th class="kanan" style="width: 9%;">DP</th>
                    <th class="kanan" style="width: 9%;">Sisa</th>
                    <th style="width: 7%;">Bayar</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($d['baris'] as $i => $b)
                    <tr class="{{ $i % 2 ? 'z' : '' }}">
                        <td>{{ $b['no'] }}</td>
                        <td>{{ $b['jadwal'] }}</td>
                        <td>{{ $b['kode'] }}</td>
                        <td>{{ $b['pemilik'] }}</td>
                        <td>{{ $b['hewan'] }}</td>
                        <td>{{ $b['layanan'] }}<br><span class="kecil">{{ $b['kategori'] }}, {{ $b['status'] }}</span></td>
                        <td class="kanan">{{ $b['total'] }}</td>
                        <td class="kanan">{{ $b['dp'] }}</td>
                        <td class="kanan">{{ $b['sisa'] }}</td>
                        <td>
                            @if ($b['lunas'])
                                <span class="lunas">Lunas</span>
                            @else
                                <span class="belum">Belum</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="6">Total periode</td>
                    <td class="kanan">{{ $d['ringkasan']['total_biaya'] }}</td>
                    <td class="kanan">{{ $d['ringkasan']['dp_total'] }}</td>
                    <td class="kanan">{{ $d['ringkasan']['sisa_total'] }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="kecil" style="padding: 10px 0;">Tidak ada transaksi pada periode ini.</div>
    @endif

    <div class="kecil" style="margin-top: 10px;">
        Dasar perhitungan: tanggal jadwal layanan. Hanya reservasi dengan DP terkonfirmasi (Terkonfirmasi, Sedang dirawat, Selesai).
        Pending DP dan Dibatalkan tidak dihitung.
    </div>
</div>

</body>
</html>
