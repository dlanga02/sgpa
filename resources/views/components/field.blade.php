@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'col' => 'col-md-6'])
<div class="{{ $col }}">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}"
           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @if ($hint) <div class="form-text">{{ $hint }}</div> @endif
    @error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
