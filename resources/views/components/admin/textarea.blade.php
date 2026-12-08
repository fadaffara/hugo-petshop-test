@props(['name', 'label', 'value' => null, 'hint' => null, 'wajib' => true, 'rows' => 4])
<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="block text-sm font-semibold text-zinc-800">
        {{ $label }}@if (! $wajib) <span class="font-normal text-zinc-500">(opsional)</span>@endif
    </label>
    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('class') }}
              class="mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1.5 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
</div>
