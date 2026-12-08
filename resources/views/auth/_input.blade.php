{{-- Input auth dengan ikon. $nama, $label, $ikon, $tipe, $attr (string atribut tambahan), $placeholder --}}
@php $galat = $errors->has($nama); @endphp
<div>
    <label for="f-{{ $nama }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
    <div class="relative" @if (($tipe ?? 'text') === 'password') x-data="{ lihat: false }" @endif>
        <x-ikon :nama="$ikon" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 {{ $galat ? 'text-rose-700' : 'text-stone-400' }}"/>
        <input id="f-{{ $nama }}" name="{{ $nama }}"
               @if (($tipe ?? 'text') === 'password') :type="lihat ? 'text' : 'password'" type="password" @else type="{{ $tipe ?? 'text' }}" value="{{ old($nama, $nilai ?? '') }}" @endif
               placeholder="{{ $placeholder ?? '' }}" {!! $attr ?? '' !!}
               @if ($galat) aria-invalid="true" aria-describedby="g-{{ $nama }}" @endif
               class="input py-3 pl-12 {{ ($tipe ?? 'text') === 'password' ? 'pr-12' : '' }} {{ $galat ? 'input-galat' : '' }}">
        @if (($tipe ?? 'text') === 'password')
            <button type="button" @click="lihat = !lihat" :aria-label="lihat ? 'Sembunyikan password' : 'Lihat password'" class="absolute right-3 top-1/2 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-full text-stone-500 hover:text-ink">
                <x-ikon nama="mata" class="h-5 w-5" x-show="lihat"/>
                <x-ikon nama="mata-tutup" class="h-5 w-5" x-show="!lihat"/>
            </button>
        @endif
    </div>
    @error($nama)<p id="g-{{ $nama }}" class="galat" role="alert">{{ $message }}</p>@enderror
</div>
