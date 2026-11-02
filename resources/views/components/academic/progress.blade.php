@props(['progress'])
@php($chart = app(\App\Support\AcademicProgressChart::class)->layout($progress['points']))
<section wire:key="academic-progress-{{ hash('sha256', json_encode($progress['points'])) }}" class="academic-progress" aria-labelledby="academic-progress-title" x-data="academicProgress(@js($progress['points']))" @mouseleave="leave()">
    <header class="academic-section-heading"><div><p class="workspace-eyebrow">THE LEARNING CURVE</p><h2 id="academic-progress-title">Perkembangan Akademik</h2><p class="progress-description">IP semester dan IPK kumulatif, sesuai urutan tahun akademik dan nomor semester.</p></div></header>
    <ul class="progress-legend" aria-label="Legenda grafik"><li><span class="progress-legend-semester" aria-hidden="true"></span>IP Semester · garis penuh</li><li><span class="progress-legend-cumulative" aria-hidden="true"></span>IPK Kumulatif · garis putus-putus</li></ul>
    @if($progress['has_grades'])
        <p id="progress-chart-help" class="progress-help">Arahkan kursor atau gunakan Tab untuk melihat detail. Panah kiri/kanan berpindah semester; Escape menutup detail. Geser area grafik pada layar kecil.</p>
        <div class="progress-chart-viewport" role="region" aria-label="Grafik perkembangan akademik, dapat digeser" tabindex="0">
            <svg class="progress-chart" width="{{ $chart['width'] }}" height="310" viewBox="0 0 {{ $chart['width'] }} 310" aria-labelledby="progress-svg-title progress-svg-description" aria-describedby="progress-chart-help" style="--progress-width: {{ $chart['width'] }}px">
                <title id="progress-svg-title">Grafik IP Semester dan IPK Kumulatif</title><desc id="progress-svg-description">Skala nilai 0 sampai 4. Nilai belum tersedia tidak digambar sebagai nol. Data lengkap tersedia pada tabel di bawah grafik.</desc>
                @foreach(range(0, 4) as $value)
                    <line class="progress-grid-line" x1="50" x2="{{ $chart['width'] - 30 }}" y1="{{ 245 - $value * 55 }}" y2="{{ 245 - $value * 55 }}" />
                    <text class="progress-axis-label" x="35" y="{{ 250 - $value * 55 }}" text-anchor="end">{{ $value }}.00</text>
                @endforeach
                <path class="progress-line progress-semester" d="{{ $chart['paths']['semester_gpa'] }}" />
                <path class="progress-line progress-cumulative" d="{{ $chart['paths']['cumulative_gpa'] }}" />
                @foreach($progress['points'] as $index => $point)
                    @php($position = $chart['points'][$index])
                    <g class="progress-point" data-progress-point="{{ $index }}" tabindex="0" role="img" aria-label="{{ $point['name'] }}, {{ $point['academic_year'] }}. IP Semester {{ $point['semester_gpa'] ?? 'Belum tersedia' }}. IPK Kumulatif {{ $point['cumulative_gpa'] ?? 'Belum tersedia' }}. {{ $point['graded_credits'] }} SKS dinilai." @focus="show({{ $index }})" @blur="hide()" @mouseenter="show({{ $index }})" @keydown.right.prevent="move($event, 1)" @keydown.left.prevent="move($event, -1)" @keydown.escape.stop="hide()">
                        <rect class="progress-focus-column" x="{{ $position['x'] - 20 }}" y="15" width="40" height="240" rx="7" />
                        @if($position['semester_gpa'] !== null)<circle class="progress-dot progress-semester" cx="{{ $position['x'] }}" cy="{{ $position['semester_gpa'] }}" r="5" />@endif
                        @if($position['cumulative_gpa'] !== null)<rect class="progress-dot progress-cumulative" x="{{ $position['x'] - 4 }}" y="{{ $position['cumulative_gpa'] - 4 }}" width="8" height="8" />@endif
                        @if($position['show_label'])<text class="progress-axis-label" x="{{ $position['x'] }}" y="278" text-anchor="middle">{{ \Illuminate\Support\Str::limit($point['name'], 14) }}</text><text class="progress-axis-year" x="{{ $position['x'] }}" y="297" text-anchor="middle">{{ $point['academic_year'] }}</text>@endif
                    </g>
                @endforeach
            </svg>
        </div>
        <div class="progress-tooltip" x-cloak x-show="selected" role="status" aria-live="polite" aria-atomic="true"><strong x-text="selected?.name"></strong><span x-text="selected?.academic_year"></span><p>IP Semester: <b x-text="selected?.semester_gpa ?? 'Belum tersedia'"></b> · IPK Kumulatif: <b x-text="selected?.cumulative_gpa ?? 'Belum tersedia'"></b></p><p><span x-text="selected?.graded_credits"></span> SKS dinilai dari <span x-text="selected?.total_credits"></span> total SKS semester</p></div>
    @else
        <div class="progress-empty"><x-icon name="activity" size="28" /><h3>{{ count($progress['points']) ? 'Perjalananmu menunggu nilai pertama.' : 'Belum ada perjalanan akademik yang dicatat.' }}</h3><p>{{ count($progress['points']) ? 'Semester tanpa mata kuliah atau nilai belum menghasilkan titik grafik. Tambahkan nilai ketika sudah tersedia.' : 'Tambahkan semester dan mata kuliah untuk mulai melihat perkembangan akademik.' }}</p></div>
    @endif
    <div class="progress-trend" aria-label="Ringkasan tren IP semester"><h3>Tren IP semester</h3><p>{{ $progress['trend']['message'] }}</p>
        @if($progress['trend']['latest'])<dl><div><dt>IP terbaru yang dinilai</dt><dd>{{ $progress['trend']['latest']['semester_gpa'] }} <span>{{ $progress['trend']['latest']['name'] }}</span></dd></div>@if($progress['trend']['previous'])<div><dt>IP sebelumnya yang dinilai</dt><dd>{{ $progress['trend']['previous']['semester_gpa'] }} <span>{{ $progress['trend']['previous']['name'] }}</span></dd></div><div><dt>Selisih IP semester</dt><dd>{{ $progress['trend']['difference'] }}</dd></div>@endif</dl>@endif
    </div>
    @if(count($progress['points']))
        <details class="progress-table-disclosure" open><summary>Lihat data perkembangan akademik</summary><div class="progress-table-scroll" role="region" aria-label="Tabel perkembangan akademik, dapat digeser" tabindex="0"><table><caption>Data yang sama dengan grafik; Belum tersedia berarti belum ada SKS dinilai.</caption><thead><tr><th scope="col">Semester</th><th scope="col">Tahun akademik</th><th scope="col">IP semester</th><th scope="col">IPK kumulatif</th><th scope="col">SKS dinilai</th></tr></thead><tbody>@foreach($progress['points'] as $point)<tr data-progress-row="{{ $point['id'] }}"><th scope="row"><a href="{{ route('academic.semesters.show', $point['id']) }}">{{ $point['name'] }}</a></th><td>{{ $point['academic_year'] }}</td><td>{{ $point['semester_gpa'] ?? 'Belum tersedia' }}</td><td>{{ $point['cumulative_gpa'] ?? 'Belum tersedia' }}</td><td>{{ $point['graded_credits'] }}</td></tr>@endforeach</tbody></table></div></details>
    @endif
    <p class="progress-footnote">IPK tiap titik memakai seluruh mutu dan SKS dinilai sampai semester tersebut. Nilai E dihitung; nilai kosong dikecualikan. Garis IP terputus jika nilai belum tersedia. Tren memakai IP asli; tampilan dibulatkan dua desimal.</p>
</section>
