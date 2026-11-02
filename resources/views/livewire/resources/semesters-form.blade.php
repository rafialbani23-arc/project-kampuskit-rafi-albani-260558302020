    <form wire:loading.attr="inert" wire:target="save" wire:submit="save" method="POST" action="{{ $semester->exists ? route('academic.semesters.update', $semester) : route('academic.semesters.store') }}" class="academic-form">
        @csrf
        @if($semester->exists) @method('PUT') @endif
        <div class="academic-form-fields">
        @foreach(['name' => 'Nama semester', 'academic_year' => 'Tahun akademik', 'semester_number' => 'Nomor semester'] as $field => $label)
            <div class="notes-form-field academic-form-field"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" wire:model="data.{{ $field }}" type="{{ $field === 'semester_number' ? 'number' : 'text' }}" @if($field === 'semester_number') min="1" max="14" step="1" @else maxlength="{{ $field === 'academic_year' ? 9 : 255 }}" @endif value="{{ is_scalar($semester->$field) ? $semester->$field : '' }}" required aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}" aria-describedby="{{ $field }}-hint{{ $errors->has($field) ? ' '.$field.'-error' : '' }}"><p id="{{ $field }}-hint">{{ $field === 'academic_year' ? 'Contoh: 2026/2027. Tahun kedua harus satu tahun setelah tahun pertama.' : ($field === 'semester_number' ? 'Nomor semester 1–14.' : 'Contoh: Semester 1.') }}</p>@error($field)<p id="{{ $field }}-error" class="notes-field-error">{{ $message }}</p>@enderror</div>
        @endforeach
        </div>
        <footer class="academic-form-actions"><button class="notes-primary-button" type="submit" wire:loading.attr="disabled" wire:target="save">Simpan semester</button>
        <a class="notes-cancel" href="{{ route('academic.semesters.index') }}">Batal</a>
        </footer>
    </form>
