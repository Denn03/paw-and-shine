@props(['form', 'name', 'label', 'choices', 'value'])

<select class="form-select form-select-sm appointment-select" id="{{ $form }}-{{ $name }}" name="{{ $name }}"
    form="{{ $form }}" aria-label="{{ $label }}" data-saved-value="{{ $value }}">
    @foreach($choices as $key => $choice)
        <option value="{{ $key }}" @selected($value === $key)>{{ $choice }}</option>
    @endforeach
</select>
