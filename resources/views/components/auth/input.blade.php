@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'wajib' => true])
<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="block text-sm font-semibold text-ink">
        {{ $label }}@if (! $wajib) <span class="font-normal text-ink/60">(opsional)</span>@endif
    </label>
    <input id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}"
           {{ $attributes->except('class') }}
           class="mt-2 block w-full rounded-xl border border-lagoon/30 bg-white px-4 py-3 text-sm text-ink placeholder:text-ink/40 focus:border-lagoon focus:ring-2 focus:ring-lagoon/30">
    @if ($hint)<p class="mt-1.5 text-xs text-ink/60">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1.5 text-sm font-medium text-pawpad-dark" role="alert">{{ $message }}</p>@enderror
</div>
