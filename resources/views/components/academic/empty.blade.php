@props(['title', 'description', 'href', 'action'])
<section class="academic-empty"><span class="academic-empty-art" aria-hidden="true"><x-icon name="book" size="30" /></span><p class="workspace-eyebrow">A NEW CHAPTER AWAITS</p><h2>{{ $title }}</h2><p>{{ $description }}</p><a class="notes-primary-button" href="{{ $href }}">{{ $action }}<x-icon name="plus" size="16" /></a></section>
