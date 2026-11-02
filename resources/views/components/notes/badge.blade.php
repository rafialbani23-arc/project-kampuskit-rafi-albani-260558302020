@props(['visibility'])
<span class="notes-badge" data-visibility="{{ $visibility }}"><x-icon :name="$visibility === 'public' ? 'globe' : 'lock'" size="12" />{{ $visibility === 'public' ? 'Public' : 'Private' }}</span>
