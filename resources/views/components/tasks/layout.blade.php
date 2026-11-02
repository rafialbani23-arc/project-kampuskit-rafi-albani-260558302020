@props(['title'])
<x-layout :title="$title">
    <header class="border-b border-slate-200 bg-white">
        <nav aria-label="Navigasi tugas" class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-6 py-5">
            <x-brand />
            <div class="flex gap-5 text-sm text-slate-600">
                <a href="{{ route('tasks.index') }}" class="hover:underline focus-visible:outline-2 focus-visible:outline-blue-600">Daftar tugas</a>
                <a href="{{ route('dashboard') }}" class="hover:underline focus-visible:outline-2 focus-visible:outline-blue-600">Dashboard</a>
            </div>
        </nav>
    </header>
    <main class="mx-auto max-w-5xl px-6 py-10">
        <h1 class="mb-7 break-words text-2xl font-semibold">{{ $title }}</h1>
        @if(session('status'))
            <p role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
</x-layout>
