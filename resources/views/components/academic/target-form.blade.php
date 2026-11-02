@props(['mode', 'initial', 'semesters' => []])
<section class="target-simulator-panel" x-data="targetSimulator(@js($initial))" aria-labelledby="{{ $mode }}-title">
    <header><p class="workspace-eyebrow">{{ $mode === 'cumulative' ? 'THE BIGGER PICTURE' : 'ONE SEMESTER AT A TIME' }}</p><h2 id="{{ $mode }}-title">{{ $mode === 'cumulative' ? 'Target IPK kumulatif' : 'Target IP semester' }}</h2><p>{{ $mode === 'cumulative' ? 'Eksplorasi kebutuhan nilai pada SKS berikutnya.' : 'Gunakan mata kuliah yang belum dinilai sebagai ruang perencanaan.' }}</p></header>
    <form x-cloak @submit.prevent="runNow()" novalidate :aria-busy="busy">
        @if($mode === 'semester')
            <div class="notes-form-field"><label for="semester-selection">Pilih semester</label><select id="semester-selection" :value="semesterId" @change="selectSemester($event.target.value)" aria-describedby="semester-selection-hint"><option value="">Pilih semester milikmu</option>@foreach($semesters as $semester)<option value="{{ $semester['id'] }}">{{ $semester['label'] }}</option>@endforeach</select><p id="semester-selection-hint">SKS tersisa diambil dari mata kuliah yang belum dinilai.</p></div>
            <dl class="target-semester-facts" x-show="selectedSemester" x-cloak><div><dt>IP semester saat ini</dt><dd x-text="result ? (result.current_gpa ?? 'Belum tersedia') : (selectedSemester?.summary.gpa_label ?? '—')"></dd></div><div><dt>SKS sudah dinilai</dt><dd x-text="result ? result.current_credits : selectedSemester?.summary.graded_credits"></dd></div><div><dt>SKS belum dinilai</dt><dd x-text="result ? result.planned_credits : selectedSemester?.summary.ungraded_credits"></dd></div></dl>
        @endif
        <div class="target-input-heading"><label for="{{ $mode }}-target">{{ $mode === 'cumulative' ? 'Target IPK' : 'Target IP semester' }}</label><output for="{{ $mode }}-target {{ $mode }}-slider" x-text="targetLabel">3.50</output></div>
        <label for="{{ $mode }}-slider" class="sr-only">Geser {{ $mode === 'cumulative' ? 'target IPK' : 'target IP semester' }}</label>
        <input class="target-slider" id="{{ $mode }}-slider" type="range" min="0" max="4" step="0.01" value="3.50" :value="sliderTarget" @input="targetInput($event.target.value)" aria-describedby="{{ $mode }}-target-hint" :aria-valuetext="sliderTarget + ' dari 4.00'">
        <div class="target-range-labels" aria-hidden="true"><span>0.00</span><span>4.00</span></div>
        <div class="notes-form-field"><input id="{{ $mode }}-target" type="number" min="0" max="4" step="0.01" value="3.50" :value="target" @input="targetInput($event.target.value)" @blur="normalizeTarget()" :aria-invalid="(!targetValid).toString()" aria-describedby="{{ $mode }}-target-hint {{ $mode }}-error" required><p id="{{ $mode }}-target-hint">Gunakan slider atau ketik target 0.00–4.00, hingga dua desimal.</p></div>
        @if($mode === 'cumulative')
            <div class="notes-form-field"><label for="planned-credits">Rencana SKS Berikutnya</label><input id="planned-credits" type="number" min="1" max="24" step="1" value="18" :value="credits" @input="creditsInput($event.target.value)" :aria-invalid="(!creditsValid).toString()" aria-describedby="planned-credits-hint cumulative-error" required><p id="planned-credits-hint">1–24 SKS untuk simulasi. Tidak membuat mata kuliah secara otomatis dan tidak otomatis memasukkan SKS belum dinilai.</p></div>
        @endif
        <button class="academic-secondary-button target-submit" type="submit" :disabled="busy">Hitung sekarang</button>
    </form>
    <div class="target-state" role="status" aria-live="polite" aria-atomic="true"><p x-text="state === 'waiting' ? 'Menunggu perubahan input…' : state === 'loading' ? 'Menghitung dari data akademik…' : state === 'success' ? statusLabel : (mode === 'semester' && !selectedSemester ? 'Pilih semester untuk mulai simulasi.' : '')"></p></div>
    <p id="{{ $mode }}-error" class="target-error" role="alert" x-text="error"></p>
    <x-academic.target-result :mode="$mode" />
</section>
