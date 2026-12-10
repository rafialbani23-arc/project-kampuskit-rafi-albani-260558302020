<a href="{{ auth()->check() ? route('dashboard') : url('/') }}" {{ $attributes->class(['inline-flex items-center gap-3 font-bold tracking-tight']) }} aria-label="KampusKit beranda">
    <span class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-violet-600 text-lg text-white shadow-lg shadow-blue-600/20" aria-hidden="true">K</span>
    <span class="text-xl">Kampus<span class="text-blue-600">Kit</span></span>
</a>
