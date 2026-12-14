@props(['name', 'label', 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)<p class="mt-1 text-xs text-stone-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
</div>
