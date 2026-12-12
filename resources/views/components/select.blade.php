@props(['name', 'label', 'options' => [], 'value' => null, 'col' => 'col-md-6', 'placeholder' => null, 'hint' => null])
<div class="{{ $col }}">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
        @if ($placeholder !== null) <option value="">{{ $placeholder }}</option> @endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($hint) <div class="form-text">{{ $hint }}</div> @endif
    @error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
