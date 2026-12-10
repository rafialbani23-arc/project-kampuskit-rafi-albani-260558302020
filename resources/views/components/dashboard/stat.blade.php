@props(['label', 'icon', 'metadata', 'tone' => 'neutral', 'value' => null])
<section @class(['dashboard-card workspace-stat', 'stat-'.(in_array($tone, ['neutral', 'forest', 'burgundy', 'gold']) ? $tone : 'neutral')])>
    <div class="stat-heading"><h2>{{ $label }}</h2><x-icon :name="$icon" size="18" /></div>
    <p class="stat-value" @if($value === null) aria-label="Belum tersedia" @endif>{{ $value ?? '—' }}</p>
    <p class="stat-metadata">{{ $metadata }}</p>
</section>
