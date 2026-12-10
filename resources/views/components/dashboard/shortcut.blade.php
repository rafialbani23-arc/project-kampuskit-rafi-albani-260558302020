@props(['label', 'icon', 'description' => null, 'href' => null])
@if($href)
<a href="{{ $href }}" class="workspace-shortcut is-available">
@else
<button type="button" disabled class="workspace-shortcut" aria-label="{{ $label }} — Segera Hadir">
@endif
    <span class="shortcut-icon"><x-icon :name="$icon" size="18" /></span>
    <span class="shortcut-copy"><span>{{ $label }}</span><span>{{ $description ?? 'Segera Hadir' }}</span></span>
    @if($href)<x-icon name="arrow" size="14" class="shortcut-end-icon" />@elseif($description)<span class="coming-soon-badge">Segera Hadir</span>@else<x-icon name="plus" size="14" class="shortcut-end-icon" />@endif
@if($href)</a>@else</button>@endif
