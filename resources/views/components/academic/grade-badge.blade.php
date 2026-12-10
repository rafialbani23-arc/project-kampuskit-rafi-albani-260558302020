@props(['grade' => null])
<span @class(['academic-grade', 'is-pending' => $grade === null, 'is-strong' => in_array($grade, ['A', 'AB'])]) aria-label="{{ $grade === null ? 'Nilai belum tersedia' : 'Nilai '.$grade }}">{{ $grade ?? 'Belum dinilai' }}</span>
