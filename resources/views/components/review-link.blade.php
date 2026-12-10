@props(['kind' => 'content_report', 'type', 'record', 'label' => 'Laporkan konten'])
@if(app(\App\Support\SchemaReadiness::class)->table('review_requests'))
<a {{ $attributes->class(['review-action']) }} href="{{ route('reviews.create', ['kind' => $kind, 'subject_type' => $type, 'subject_id' => $record]) }}">{{ $label }}</a>
@else<span class="review-action" aria-disabled="true">Pengajuan menunggu pembaruan</span>@endif
