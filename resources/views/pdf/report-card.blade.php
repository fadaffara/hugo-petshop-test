<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Healthy Report Card {{ $r->nama_hewan }}</title>
<style>
    @page { margin: 22px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #18181B; }
    .kepala { background: #F59E0B; border-radius: 10px; padding: 12px 14px; }
    .kepala h1 { margin: 0; font-size: 17px; letter-spacing: .5px; }
    .kepala p { margin: 3px 0 0; font-size: 10px; }
    .label { font-size: 8px; text-transform: uppercase; letter-spacing: 1.2px; color: #78716C; margin: 14px 0 5px; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; }
    .info td { padding: 5px 6px; vertical-align: top; width: 33%; }
    .info .k { color: #78716C; font-size: 8px; }
    .info .v { font-weight: bold; font-size: 10.5px; }
    .kotak { background: #FAF7F2; border: 1px solid #E7E5E4; border-radius: 8px; padding: 8px 10px; }
    .cek td { padding: 4px 6px; width: 50%; }
    .ok { color: #047857; font-weight: bold; }
    .tidak { color: #A8A29E; text-decoration: line-through; }
    .foto td { width: 25%; padding: 3px; }
    .foto img { width: 100%; height: 95px; object-fit: cover; border-radius: 6px; }
    .sampul { width: 100%; height: 170px; object-fit: cover; border-radius: 10px; margin-top: 10px; }
    .kaki { margin-top: 16px; border-top: 1px solid #E7E5E4; padding-top: 8px; font-size: 8px; color: #78716C; }
</style>
</head>
<body>
    <div class="kepala">
        <x-brand-logo pdf style="float: right; width: 38px; height: 38px;"/>
        <h1>HEALTHY REPORT CARD</h1>
        <p><b>{{ $r->nama_hewan }}</b> · {{ $r->isPetHotel() ? 'Pet Hotel' : 'Grooming' }} · {{ $r->labelPaket() }} · {{ ($r->selesai_at ?? $r->tanggal)->locale('id')->translatedFormat('j F Y') }} · {{ $r->nomor() }}</p>
    </div>

    @if (! empty($foto))
        <img src="{{ $foto[0] }}" class="sampul" alt="">
    @endif

    <div class="label">Profil anabul</div>
    <table class="info kotak">
        <tr>
            <td><div class="k">Nama</div><div class="v">{{ $r->nama_hewan }}</div></td>
            <td><div class="k">Jenis / ras</div><div class="v">{{ ucfirst($r->jenis_hewan) }}{{ $r->ras ? ' · ' . $r->ras : '' }}</div></td>
            <td><div class="k">Pemilik</div><div class="v">{{ $r->nama_pemilik }}</div></td>
        </tr>
        <tr>
            <td><div class="k">Berat saat datang</div><div class="v">{{ $laporan->berat_saat_datang ? rtrim(rtrim(number_format($laporan->berat_saat_datang, 1, ',', ''), '0'), ',') . ' kg' : '—' }}</div></td>
            <td><div class="k">Kondisi umum</div><div class="v">{{ $laporan->kondisi_umum ?: '—' }}</div></td>
            <td><div class="k">{{ $r->isPetHotel() ? 'Penjaga' : 'Groomer' }}</div><div class="v">{{ $laporan->nama_groomer ?: '—' }}</div></td>
        </tr>
        @if ($r->isPetHotel())
            <tr><td colspan="3"><div class="k">Menginap</div><div class="v">{{ $r->jadwalLengkap() }} · {{ $r->jumlah_hari }} hari</div></td></tr>
        @endif
    </table>

    <div class="label">{{ $r->isPetHotel() ? 'Checklist penitipan' : 'Checklist perawatan' }}</div>
    <table class="cek">
        @foreach (array_chunk((array) $laporan->checklist_hasil, 2) as $baris)
            <tr>
                @foreach ($baris as $c)
                    <td class="{{ ($c['ok'] ?? false) ? 'ok' : 'tidak' }}">{{ ($c['ok'] ?? false) ? '✔' : '✘' }} {{ $c['item'] }}</td>
                @endforeach
                @if (count($baris) === 1)<td></td>@endif
            </tr>
        @endforeach
    </table>

    <div class="label">Catatan {{ $r->isPetHotel() ? 'penjaga' : 'groomer' }}</div>
    <div class="kotak">{!! nl2br(e($laporan->catatan_groomer ?: '—')) !!}</div>

    @if (count($foto) > 1)
        <div class="label">Foto</div>
        <table class="foto"><tr>@foreach (array_slice($foto, 0, 4) as $f)<td><img src="{{ $f }}" alt=""></td>@endforeach</tr></table>
    @endif

    <div class="kaki">
        {{ $toko }} · {{ \App\Support\Toko::alamat() }} · WA {{ \App\Support\Toko::telepon() }}<br>
        Catatan pengamatan setelah layanan, bukan diagnosis medis. Dikirim {{ $laporan->sent_at?->locale('id')->translatedFormat('j F Y, H.i') ?? 'draf' }}.
    </div>
</body>
</html>
