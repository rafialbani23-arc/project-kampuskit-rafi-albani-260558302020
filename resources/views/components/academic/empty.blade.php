@props(['title', 'description', 'href' => null, 'action' => null])
<section class="academic-empty"><span class="academic-empty-art" aria-hidden="true"><x-icon name="book" size="30" /></span><h2>{{ $title }}</h2><p>{{ $description }}</p>@if($href)<a class="notes-primary-button kk-add-button" href="{{ $href }}">{{ $action }}</a>@endif</section>
