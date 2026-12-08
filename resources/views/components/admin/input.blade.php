@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'wajib' => true])
<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="block text-sm font-semibold text-zinc-800">
        {{ $label }}@if (! $wajib) <span class="font-normal text-zinc-500">(opsional)</span>@endif
    </label>
    <input id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}"
           {{ $attributes->except('class') }}
           @class([
               'mt-1.5 block w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10',
               'border-rose-400' => $errors->has($name),
               'border-stone-300' => ! $errors->has($name),
           ])>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1.5 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
</div>
