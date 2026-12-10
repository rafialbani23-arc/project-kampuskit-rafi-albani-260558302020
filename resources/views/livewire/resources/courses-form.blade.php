    <form wire:loading.attr="inert" wire:target="save" wire:submit="save" method="POST" action="{{ $course->exists ? route('academic.semesters.courses.update', [$semester, $course]) : route('academic.semesters.courses.store', $semester) }}" class="academic-form">
        @csrf
        @if($course->exists) @method('PUT') @endif
        <div class="academic-form-fields">
        @foreach(['course_name' => 'Nama mata kuliah', 'course_code' => 'Kode mata kuliah (opsional)', 'credits' => 'Jumlah SKS'] as $field => $label)
            <div class="notes-form-field academic-form-field"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" wire:model="data.{{ $field }}" type="{{ $field === 'credits' ? 'number' : 'text' }}" @if($field === 'credits') min="1" max="6" step="1" @else maxlength="255" @endif value="{{ is_scalar($course->$field) ? $course->$field : '' }}" @required($field !== 'course_code') aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}" @error($field) aria-describedby="{{ $field }}-error" @enderror>@error($field)<p id="{{ $field }}-error" class="notes-field-error">{{ $message }}</p>@enderror</div>
        @endforeach
        <div class="notes-form-field academic-form-field"><label for="grade">Nilai (opsional)</label><select id="grade" name="grade" wire:model="data.grade" aria-describedby="grade-hint{{ $errors->has('grade') ? ' grade-error' : '' }}" aria-invalid="{{ $errors->has('grade') ? 'true' : 'false' }}"><option value="">Nilai belum tersedia</option>@foreach(\App\Enums\AcademicGrade::cases() as $grade)<option value="{{ $grade->value }}" @selected($course->grade === $grade->value)>{{ $grade->value }}</option>@endforeach</select>@error('grade')<p id="grade-error" class="notes-field-error">{{ $message }}</p>@enderror<p id="grade-hint" class="academic-field-hint">Skala default KampusKit: nilai dapat dikosongkan sampai tersedia.</p></div>
        </div>
        <footer class="academic-form-actions"><button class="notes-primary-button" type="submit" wire:loading.attr="disabled" wire:target="save">Simpan mata kuliah</button>
        <a class="notes-cancel" href="{{ route('academic.semesters.show', $semester) }}">Batal</a>
        </footer>
    </form>
