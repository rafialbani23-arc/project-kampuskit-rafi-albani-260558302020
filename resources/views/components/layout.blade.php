@props(['title' => 'KampusKit', 'dashboard' => false, 'editorial' => false, 'livewire' => false])
<!DOCTYPE html>
<html lang="id" data-preferred-theme="{{ \App\Support\Campus\ThemePreference::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · KampusKit</title>
    @if($dashboard || $editorial)
        <script>
            // Apply the saved theme before styles load to prevent a theme flash.
            (() => {
                const preferred = document.documentElement.dataset?.preferredTheme === 'dark' ? 'dark' : 'light';
                let theme = preferred;
                try { const saved = localStorage.getItem('kampuskit-theme'); theme = saved === 'dark' ? 'dark' : saved === 'light' ? 'light' : preferred; } catch {}
                document.documentElement.classList.toggle('dark', theme === 'dark');
                document.documentElement.style.colorScheme = theme;
                try { document.documentElement.classList.toggle('sidebar-collapsed', localStorage.getItem('kampuskit-sidebar') === 'collapsed'); } catch {}
            })();
        </script>
    @endif
    @if($livewire)
        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/livewire-demo.js'])
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="{{ ($dashboard || $editorial) ? 'dashboard-body' : 'min-h-screen bg-slate-50 font-sans text-slate-900 antialiased selection:bg-blue-100' }}">
    {{ $slot }}
    @if($livewire) @livewireScriptConfig @endif
</body>
</html>
