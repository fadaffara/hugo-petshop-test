@props(['name', 'label', 'options', 'value' => null])
<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="block text-sm font-semibold text-zinc-800">{{ $label }}</label>
    <select id="f-{{ $name }}" name="{{ $name }}" {{ $attributes->except('class') }}
            class="mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">
        @foreach ($options as $nilai => $nama)
            <option value="{{ $nilai }}" @selected((string) old($name, $value) === (string) $nilai)>{{ $nama }}</option>
        @endforeach
    </select>
    @error($name)<p class="mt-1.5 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
</div>
