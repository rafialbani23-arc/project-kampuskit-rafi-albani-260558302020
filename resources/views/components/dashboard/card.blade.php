@props(['title', 'subtitle' => null, 'icon' => null, 'eyebrow' => null])
<section {{ $attributes->class(['dashboard-card']) }}>
    <header class="card-heading">
        <div>
            @if($eyebrow)<p class="workspace-eyebrow card-eyebrow">{{ $eyebrow }}</p>@endif
            <h2>{{ $title }}</h2>
            @if($subtitle)<p class="card-subtitle">{{ $subtitle }}</p>@endif
        </div>

    </header>
    {{ $slot }}
</section>
