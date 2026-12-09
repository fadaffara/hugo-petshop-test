<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Reservasi</title>
<style>
    @page { margin: 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #18181B; }
    h1 { font-size: 16px; margin: 0; }
    .sub { color: #78716C; margin: 4px 0 12px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #F59E0B; text-align: left; padding: 6px 5px; font-size: 8px; }
    td { padding: 5px; border-bottom: 1px solid #E7E5E4; vertical-align: top; }
    tr:nth-child(even) td { background: #FAF7F2; }
    .angka { text-align: right; white-space: nowrap; }
    .total td { font-weight: bold; background: #FEF3C7; border-top: 2px solid #18181B; }
</style>
</head>
<body>
    <x-brand-logo pdf style="float: right; width: 34px; height: 34px;"/>
    <h1>Rekap Reservasi · {{ \App\Support\Toko::nama() }}</h1>
    <p class="sub">Periode {{ $periode }} · Kategori: {{ $kategori }} · {{ count($baris) }} reservasi · dicetak {{ now()->locale('id')->translatedFormat('j F Y, H.i') }}</p>
    <table>
        <thead><tr>@foreach ($judul as $i => $j)<th class="{{ in_array($i, [8, 9]) ? 'angka' : '' }}">{{ $j }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>@foreach ($b as $i => $v)<td class="{{ in_array($i, [8, 9]) ? 'angka' : '' }}">{{ in_array($i, [8, 9]) ? number_format((int) $v, 0, ',', '.') : $v }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($judul) }}" style="text-align:center;padding:20px">Tidak ada reservasi pada periode ini.</td></tr>
            @endforelse
            <tr class="total"><td colspan="8">Total</td><td class="angka">{{ number_format($total, 0, ',', '.') }}</td><td class="angka">{{ number_format($dp, 0, ',', '.') }}</td><td colspan="2"></td></tr>
        </tbody>
    </table>
</body>
</html>
