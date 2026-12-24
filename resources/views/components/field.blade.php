@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])
<div class="field">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}"
        @unless(in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endunless
        @if($help || $errors->has($name)) aria-describedby="{{ $name }}-feedback" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @if($help || $errors->has($name))
        <div id="{{ $name }}-feedback" class="{{ $errors->has($name) ? 'invalid-feedback' : 'form-text' }}">{{ $errors->first($name) ?: $help }}</div>
    @endif
</div>
