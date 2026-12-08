<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Healthy Report Card {{ $d['kode'] }}</title>
<style>
    /* Dompdf hanya mendukung CSS 2.1 + sebagian CSS3: tidak ada flexbox/grid, jadi tata letak memakai tabel. */
    /* Margin halaman supaya halaman ke-2 dan seterusnya punya ruang atas/bawah. Pita judul dan footer
       memakai margin negatif agar tetap penuh sampai tepi halaman. */
    @page { margin: 28px 0 54px 0; }
    body { margin: 0; padding: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; line-height: 1.55; color: #10262B; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; text-align: left; }

    .band { background: #0F4C5C; color: #FFFFFF; padding: 26px 40px 18px 40px; margin-top: -28px; }
    .brand { font-size: 21px; font-weight: bold; color: #FFFFFF; }
    .judul-dok { font-size: 10.5px; color: #FFE9A8; }
    .kode { font-size: 13px; font-weight: bold; color: #FFE9A8; text-align: right; }
    .cetak { font-size: 8.5px; color: #CFE9E4; text-align: right; }
    .stripe { height: 5px; background: #FFE9A8; }

    .isi { padding: 4px 40px 8px 40px; }

    .h { font-size: 10.5px; font-weight: bold; color: #0F4C5C; border-bottom: 2px solid #0F4C5C; padding: 0 0 3px 0; margin: 11px 0 6px 0; }
    .kotak { background: #E4F3F0; border-radius: 6px; padding: 8px 11px; }
    .kotak-butter { background: #FFF6D6; border-radius: 6px; padding: 8px 11px; }
    .lbl { color: #4C6A70; font-size: 8px; }
    .val { font-weight: bold; }
    .kecil { font-size: 8.5px; color: #4C6A70; }
    .teks { white-space: pre-line; }
    .tag { background: #FFE9A8; color: #0B3944; border-radius: 8px; padding: 1px 7px; font-size: 8.5px; }

    .cek td { padding: 2px 0; vertical-align: top; }
    .cek img { margin-top: 2px; }
    .biaya td { padding: 6px 8px; border-bottom: 1px solid #D5E6EA; }
    .biaya .total td { border-bottom: 0; }
    .kanan { text-align: right; }

    .lunas { border: 2px solid #0F4C5C; color: #0F4C5C; background: #FFFFFF; border-radius: 6px; padding: 5px 14px; font-size: 13px; font-weight: bold; text-align: center; }
    .belum { border: 2px solid #CF3160; color: #CF3160; background: #FFFFFF; border-radius: 6px; padding: 5px 14px; font-size: 13px; font-weight: bold; text-align: center; }

    #footer { position: fixed; left: 0; right: 0; bottom: -54px; height: 36px; padding: 10px 40px 0 40px; border-top: 1px solid #CFE9E4; font-size: 8px; color: #4C6A70; background: #FFFFFF; }
    .hindari { page-break-inside: avoid; }
</style>
</head>
<body>

<div id="footer">
    <table>
        <tr>
            <td>{{ $d['toko']['nama'] }}, {{ $d['toko']['alamat'] }}</td>
            <td style="text-align: right;">{{ $d['toko']['jam_buka'] }}, WhatsApp {{ $d['toko']['wa'] }}</td>
        </tr>
    </table>
</div>

<div class="band">
    <table>
        <tr>
            <td style="width: 52px;"><img src="{{ $d['logo'] }}" width="42" height="42" alt=""></td>
            <td>
                <div class="brand">{{ $d['toko']['nama'] }}</div>
                <div class="judul-dok">Healthy Report Card</div>
            </td>
            <td>
                <div class="kode">{{ $d['kode'] }}</div>
                <div class="cetak">Dicetak {{ $d['dicetak'] }}</div>
            </td>
        </tr>
    </table>
</div>
<div class="stripe"></div>

<div class="isi">

    {{-- Identitas --}}
    <table style="margin-top: 12px;">
        <tr>
            <td style="width: 49%;">
                <div class="kotak">
                    <div class="lbl">Pemilik</div>
                    <div class="val" style="font-size: 11px;">{{ $d['pemilik']['nama'] }}</div>
                    <div class="kecil">WhatsApp {{ $d['pemilik']['wa'] }}</div>
                    <div class="lbl" style="margin-top: 7px;">Layanan</div>
                    <div class="val">{{ $d['layanan']['paket'] }} ({{ $d['layanan']['kategori'] }})</div>
                    <div class="lbl" style="margin-top: 7px;">Jadwal</div>
                    <div class="val">{{ $d['layanan']['jadwal'] }}</div>
                </div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%;">
                <div class="kotak">
                    <div class="lbl">Nama hewan</div>
                    <div class="val" style="font-size: 11px;">{{ $d['hewan']['nama'] }}</div>
                    <table style="margin-top: 5px;">
                        <tr>
                            <td style="width: 50%;"><div class="lbl">Jenis</div><div class="val">{{ $d['hewan']['jenis'] }}</div></td>
                            <td style="width: 50%;"><div class="lbl">Ras</div><div class="val">{{ $d['hewan']['ras'] }}</div></td>
                        </tr>
                        <tr>
                            <td style="padding-top: 6px;"><div class="lbl">Umur dan berat</div><div class="val">{{ $d['hewan']['umur_berat'] }}</div></td>
                            <td style="padding-top: 6px;"><div class="lbl">Status vaksin</div><div class="val">{{ $d['hewan']['vaksin'] }}</div></td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Keluhan awal dari pelanggan --}}
    @if (count($d['keluhan_tags']) || $d['keluhan_catatan'])
        <div class="h">Keluhan awal dari pemilik</div>
        <div class="hindari">
            @foreach ($d['keluhan_tags'] as $tag)
                <span class="tag">{{ $tag }}</span>&nbsp;
            @endforeach
            @if ($d['keluhan_catatan'])
                <div class="teks" style="margin-top: 4px;">{{ $d['keluhan_catatan'] }}</div>
            @endif
        </div>
    @endif

    {{-- Pengamatan fisik (terstruktur) + catatan --}}
    <div class="h">Hasil pengamatan fisik</div>
    <div class="hindari">
        @if (count($d['pengamatan']))
            <table class="cek">
                @foreach (array_chunk($d['pengamatan'], 3) as $baris)
                    <tr>
                        @foreach ($baris as $amat)
                            <td style="width: 33%; padding: 3px 6px 3px 0;">
                                <div class="lbl">{{ $amat['label'] }}</div>
                                <div class="val">{{ $amat['nilai'] }}</div>
                            </td>
                        @endforeach
                        @for ($i = count($baris); $i < 3; $i++)<td style="width: 33%;"></td>@endfor
                    </tr>
                @endforeach
            </table>
        @endif
        @if ($d['fisik_awal'])
            <div class="kotak-butter teks" style="margin-top: 6px;">{{ $d['fisik_awal'] }}</div>
        @endif
    </div>

    {{-- Tindakan --}}
    <div class="h">Tindakan yang dilakukan</div>
    <div class="hindari">
        @if (count($d['checklist']))
            <table class="cek">
                @foreach (array_chunk($d['checklist'], 2) as $baris)
                    <tr>
                        @foreach ($baris as $item)
                            <td style="width: 4%;"><img src="{{ $d['ikon_cek'] }}" width="10" height="10" alt=""></td>
                            <td style="width: 46%;">{{ $item }}</td>
                        @endforeach
                        @if (count($baris) < 2)
                            <td style="width: 4%;"></td><td style="width: 46%;"></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        @else
            <div class="kecil">Tidak ada item checklist yang dicentang.</div>
        @endif

        @if ($d['tindakan_tambahan'])
            <div style="margin-top: 8px;">
                <div class="lbl">Tindakan tambahan</div>
                <div class="teks">{{ $d['tindakan_tambahan'] }}</div>
            </div>
        @endif
    </div>

    {{-- Catatan akhir, saran, foto --}}
    <div class="h">Catatan dan saran</div>
    <table class="hindari">
        <tr>
            <td>
                <div class="lbl">Catatan akhir</div>
                <div class="teks" style="margin-bottom: 8px;">{{ $d['catatan_akhir'] ?: '-' }}</div>
                <div class="lbl">Saran perawatan di rumah</div>
                <div class="teks">{{ $d['saran'] ?: '-' }}</div>
            </td>
            @if ($d['foto_sebelum'])
                <td style="width: 124px; padding-left: 12px;">
                    <img src="{{ $d['foto_sebelum'] }}" width="112" alt="Foto sebelum perawatan" style="border-radius: 6px;">
                    <div class="kecil" style="margin-top: 3px;">Sebelum</div>
                </td>
            @endif
            @if ($d['foto'])
                <td style="width: 124px; padding-left: 12px;">
                    <img src="{{ $d['foto'] }}" width="112" alt="Foto setelah perawatan" style="border-radius: 6px;">
                    <div class="kecil" style="margin-top: 3px;">Sesudah</div>
                </td>
            @endif
        </tr>
    </table>

    {{-- Rincian biaya --}}
    <div class="hindari">
    <div class="h">Rincian biaya</div>
    <table>
        <tr>
            <td style="width: 62%; padding-right: 16px;">
                <table class="biaya">
                    <tr>
                        <td>
                            <div class="val">{{ $d['biaya']['rincian']['paket'] }}</div>
                            <div class="kecil">{{ $d['biaya']['rincian']['detail'] }}</div>
                        </td>
                        <td class="kanan val">{{ $d['biaya']['total'] }}</td>
                    </tr>
                    <tr>
                        <td>DP yang sudah dibayar</td>
                        <td class="kanan">- {{ $d['biaya']['dp'] }}</td>
                    </tr>
                    <tr class="total">
                        <td style="background: #E4F3F0;" class="val">Sisa tagihan</td>
                        <td style="background: #E4F3F0; font-size: 12px;" class="kanan val">{{ $d['biaya']['sisa'] }}</td>
                    </tr>
                </table>
                <div class="kecil" style="margin-top: 4px;">Total biaya - DP = sisa tagihan</div>
            </td>
            <td style="width: 38%; text-align: center; vertical-align: middle;">
                @if ($d['biaya']['lunas'])
                    <div class="lunas">LUNAS</div>
                    <div class="kecil" style="margin-top: 4px;">Seluruh tagihan sudah diselesaikan</div>
                @else
                    <div class="belum">BELUM LUNAS</div>
                    <div class="kecil" style="margin-top: 4px;">Sisa tagihan {{ $d['biaya']['sisa'] }} belum diterima</div>
                @endif
            </td>
        </tr>
    </table>
    </div>
</div>

</body>
</html>
