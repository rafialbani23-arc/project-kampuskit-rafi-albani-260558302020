@props(['label', 'value', 'icon', 'description'])
<div class="academic-metric"><div><span>{{ $label }}</span><x-icon :name="$icon" size="18" /></div><strong>{{ $value }}</strong><p>{{ $description }}</p></div>
