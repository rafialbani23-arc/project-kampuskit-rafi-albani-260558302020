@props(['section', 'title', 'description' => null])
<header {{ $attributes->class(['workspace-page-heading']) }}>
    <div class="workspace-page-copy"><p class="workspace-eyebrow">{{ $section }}</p><h1>{{ $title }}</h1>@if($description)<p class="workspace-page-description">{{ $description }}</p>@endif</div>
    @isset($actions)@if(trim((string)$actions)!=='')<div class="workspace-page-actions">{{ $actions }}</div>@endif@endisset
</header>
