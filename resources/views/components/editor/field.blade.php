@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'oldInput' => true])
@php
    $oldValue = $oldInput ? old($name, $value) : $value;
    $safeValue = is_scalar($oldValue) ? (string) $oldValue : '';
    $describedBy = trim(($hint ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : ''));
@endphp
<div class="editor-field">
    <label for="{{ $name }}">{{ $label }} @if($required)<span aria-hidden="true">*</span>@else<span class="editor-optional">opsional</span>@endif</label>
    @if($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>{{ $slot }}</select>
    @elseif($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>{{ $safeValue }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $safeValue }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>
    @endif
    @if($hint)<p id="{{ $name }}-hint" class="editor-field-hint">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="editor-field-error">{{ $message }}</p>@enderror
</div>
