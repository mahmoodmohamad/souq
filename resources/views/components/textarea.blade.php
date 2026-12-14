@props(['name', 'value' => null, 'rows' => 4])
<textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'field-input']) }}>{{ old($name, $value) }}</textarea>
