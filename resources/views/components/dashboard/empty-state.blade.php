@props(['icon', 'title', 'description', 'compact' => false])
<div {{ $attributes->class(['workspace-empty', 'is-compact' => $compact]) }}>
    <div class="empty-geometry" aria-hidden="true">
        <svg width="100" height="76" viewBox="0 0 100 76" fill="none">
            <circle cx="50" cy="38" r="32" stroke="var(--ws-gold)" opacity=".6" />
            <path d="M17 63h67M50 2v7M50 67v7" stroke="var(--ws-border)" />
            <rect x="27" y="13" width="42" height="49" rx="2" transform="rotate(-8 27 13)" fill="var(--ws-bg)" stroke="var(--ws-gold)" />
            <rect x="33" y="11" width="40" height="51" rx="2" fill="var(--ws-surface)" stroke="var(--ws-burgundy)" opacity=".85" />
            <path d="M41 48h23M41 54h15" stroke="var(--ws-border)" stroke-linecap="round" />
        </svg>
        <x-icon :name="$icon" size="20" class="empty-geometry-icon" />
    </div>
    <h3>{{ $title }}</h3>
    <p>{{ $description }}</p>
</div>
