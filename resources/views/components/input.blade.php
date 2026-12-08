@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'help' => null, 'col' => null])
<div class="{{ $col ?? 'mb-3' }}">
    <label for="f-{{ $name }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="f-{{ $name }}" name="{{ $name }}" rows="3" {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required)>{{ old($name, $value) }}</textarea>
    @else
        <input id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required)>
    @endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
</div>
