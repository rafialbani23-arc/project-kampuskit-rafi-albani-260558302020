@props(['label', 'value', 'icon', 'description' => null])
<div class="academic-metric"><div><span>{{ $label }}</span><x-icon :name="$icon" size="18" /></div><strong>{{ $value }}</strong>@if($description)<p>{{ $description }}</p>@endif</div>
