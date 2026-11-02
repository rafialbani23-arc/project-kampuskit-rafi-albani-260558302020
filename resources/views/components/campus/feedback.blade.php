@props(['message' => ''])
<div aria-live="polite" role="status">@if($message)<p class="notes-notice">{{ $message }}</p>@endif<span wire:loading>Memproses…</span></div>
<p wire:offline role="alert">Koneksi terputus. Muat ulang untuk memastikan hasil sebelum mencoba kembali.</p>
<x-editor.errors subject="Data" />
