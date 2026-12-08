{{-- Instruksi bayar QRIS / transfer. Butuh Alpine var `metode`. $nominalAlpine = ekspresi Alpine nominal, atau $nominal (int). --}}
@php $nominalJs = $nominalAlpine ?? (string) (int) ($nominal ?? 0); @endphp
<div x-show="metode === 'qris'" class="mt-4 grid gap-5 rounded-2xl border border-garis p-5 sm:grid-cols-[180px_1fr]">
    <div class="grid aspect-square place-items-center overflow-hidden rounded-xl border border-garis bg-white">
        @if ($bayar['qris'])
            <img src="{{ $bayar['qris'] }}" alt="QRIS {{ $bayar['nama'] }}" class="h-full w-full object-contain">
        @else
            <p class="p-4 text-center text-xs text-stone-400"><x-ikon nama="qr" class="mx-auto mb-2 h-8 w-8"/>QRIS belum diupload admin. Gunakan transfer bank.</p>
        @endif
    </div>
    <div>
        <p class="text-xs text-stone-500">Scan QRIS · {{ $bayar['nama'] }}</p>
        <p class="mt-1 text-3xl font-semibold" x-text="$rupiah({{ $nominalJs }})"></p>
        <ol class="mt-3 list-inside list-decimal space-y-1 text-sm text-stone-600">
            <li>Buka aplikasi e-wallet / m-banking, pilih scan QR.</li>
            <li>Pastikan nominal sesuai, lalu bayar.</li>
            <li>Screenshot bukti bayar dan upload di bawah.</li>
        </ol>
        @if ($bayar['qris'])
            <a href="{{ $bayar['qris'] }}" download="qris-hugo-petshop" class="btn-garis mt-4">Unduh QR <x-ikon nama="unduh" class="h-4 w-4"/></a>
        @endif
    </div>
</div>
<div x-show="metode === 'transfer_bank'" class="mt-4 rounded-2xl border border-garis p-5" x-data="{ disalin: false }">
    <p class="text-xs text-stone-500">Transfer ke rekening</p>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <span class="rounded-lg bg-ink px-2.5 py-1 text-xs font-bold text-white">{{ $bayar['rekening']['bank'] }}</span>
        <span class="text-2xl font-semibold tracking-wide">{{ $bayar['rekening']['nomor'] }}</span>
        <button type="button" class="btn-garis btn-kecil" @click="navigator.clipboard?.writeText('{{ preg_replace('/\D/', '', $bayar['rekening']['nomor']) }}'); disalin = true; setTimeout(() => disalin = false, 1500)">
            <x-ikon nama="salin" class="h-4 w-4"/><span x-text="disalin ? 'Tersalin' : 'Salin'"></span>
        </button>
    </div>
    <p class="mt-1 text-sm text-stone-600">a.n. {{ $bayar['rekening']['atas_nama'] }}</p>
    <p class="mt-4 text-xs text-stone-500">Nominal</p>
    <p class="text-3xl font-semibold" x-text="$rupiah({{ $nominalJs }})"></p>
</div>
