@props([
    'title' => 'Nicho YouTube Capture',
    'activeNav' => 'dashboard',
    'eyebrow' => 'YouTube Niche Intelligence',
])

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <script>
        (function () {
            const saved = localStorage.getItem('nicho-theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=urbanist:300,400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F5F6F8] dark:bg-[#08090A] text-[#222527] dark:text-[#F5F6F8] font-sans antialiased min-h-screen transition-colors selection:bg-[#FFE171] selection:text-[#222527]">
    <div class="min-h-screen max-w-[1440px] mx-auto flex flex-col px-4 sm:px-6 lg:px-10 py-6">
        <x-ui.top-nav :active="$activeNav" />

        <main class="flex-1 mt-6">
            {{ $slot }}
        </main>
    </div>

    <x-ui.toast />
    @livewireScripts
</body>
</html>
