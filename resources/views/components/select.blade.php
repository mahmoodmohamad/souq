@props(['name', 'options' => [], 'selected' => null, 'placeholder' => null])
<select id="{{ $name }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'field-input']) }}>
    @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected((string) old($name, $selected) === (string) $value)>{{ $label }}</option>
    @endforeach
</select>
