@props(['icon', 'title', 'description', 'compact' => false])
<div {{ $attributes->class(['workspace-empty', 'is-compact' => $compact]) }}>
    <h3>{{ $title }}</h3>
    <p>{{ $description }}</p>
</div>
