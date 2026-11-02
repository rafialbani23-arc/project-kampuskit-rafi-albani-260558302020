@props(['title' => 'KampusKit', 'dashboard' => false, 'editorial' => false, 'livewire' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · KampusKit</title>
    @if($dashboard || $editorial)
        <script>
            // Apply the saved theme before styles load to prevent a theme flash.
            (() => {
                let theme = 'light';
                try { theme = localStorage.getItem('kampuskit-theme') === 'dark' ? 'dark' : 'light'; } catch {}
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
