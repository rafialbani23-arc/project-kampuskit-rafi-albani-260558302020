@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'hint' => null])
<div class="auth-field" @if($type === 'password') x-data="{ visible: false }" @endif>
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="auth-input-wrap">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if($type === 'password') :type="visible ? 'text' : 'password'" @else value="{{ is_scalar(old($name, $value)) ? old($name, $value) : '' }}" @endif
            @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            required aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            @if($hint || $errors->has($name)) aria-describedby="{{ trim(($hint ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : '')) }}" @endif
            {{ $attributes->class(['auth-input', 'auth-password' => $type === 'password']) }}>
        @if($type === 'password')
            <button type="button" x-cloak @click="visible = !visible" :aria-pressed="visible" aria-controls="{{ $name }}" :aria-label="visible ? @js('Sembunyikan '.$label) : @js('Tampilkan '.$label)" class="auth-password-toggle" x-text="visible ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
        @endif
    </div>
    @if($hint)<p id="{{ $name }}-hint" class="auth-field-hint">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="auth-field-error">{{ $message }}</p>@enderror
</div>
