<button type="button" class="academic-secondary-button" wire:click="$refresh" wire:loading.attr="disabled">Perbarui ringkasan akademik</button>

    <section class="academic-overview" aria-label="Ringkasan akademik">
        <x-academic.metric label="Total semester" :value="$overview['semesters']" icon="book" description="Bab perjalanan akademikmu" />
        <x-academic.metric label="Mata kuliah" :value="$overview['courses']" icon="grid" description="Tercatat di seluruh semester" />
        <x-academic.metric label="Total SKS" :value="$overview['credits']" icon="calculator" description="Seluruh SKS yang dicatat, termasuk yang belum dinilai" />
        <x-academic.metric label="IPK Kumulatif" :value="$gpa['gpa_label']" icon="calculator" description="Tertimbang berdasarkan SKS yang sudah dinilai" />
        <x-academic.metric label="Total SKS Dinilai" :value="$gpa['graded_credits']" icon="check" description="Termasuk mata kuliah bernilai E" />
        <x-academic.metric label="Total SKS Belum Dinilai" :value="$gpa['ungraded_credits']" icon="clock" description="Belum dimasukkan ke perhitungan IPK" />
    </section>
    @if($gpa['gpa'] === null)<p role="status" class="academic-gpa-notice">IPK belum tersedia. Tambahkan nilai pada mata kuliah untuk melihat ringkasan akademikmu.</p>@endif
    <x-academic.progress :progress="$progress" />
    <div class="academic-section-heading"><div><p class="workspace-eyebrow">THE SEMESTER COLLECTION</p><h2>Semester milikmu</h2></div><span>{{ $semesters->total() }} semester</span></div>
    @if($semesters->isEmpty())
        <x-academic.empty title="Mulai dari semester pertamamu." description="Belum ada semester. Tambahkan semester untuk mulai mencatat mata kuliah dan nilai." :href="route('academic.semesters.create')" action="Tambah semester" />
    @else
        <ul class="academic-semester-grid" aria-label="Daftar semester">@foreach($semesters as $semester)<x-academic.semester-card :wire:key="'semester-'.$semester->id" :semester="$semester" />@endforeach</ul>
    @endif
    <x-notes.pagination :livewire="true" :notes="$semesters" />
    <p class="academic-footnote">Skala default KampusKit · Seluruh entri bernilai, termasuk mata kuliah yang diulang, dihitung sesuai SKS. Kebijakan kampusmu dapat berbeda.</p>
