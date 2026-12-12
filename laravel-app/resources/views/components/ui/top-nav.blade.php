@props([
    'active' => 'dashboard',
])

@php
    $navItems = [
        [
            'key' => 'discover',
            'label' => 'Descobrir',
            'href' => route('discover.index'),
        ],
        [
            'key' => 'dashboard',
            'label' => 'Explorar Nichos',
            'href' => route('dashboard'),
        ],
        [
            'key' => 'niches',
            'label' => 'Nichos Salvos',
            'href' => route('niches.index'),
        ],
        [
            'key' => 'competitors',
            'label' => 'Concorrentes',
            'href' => route('competitors.index'),
        ],
    ];
@endphp

<header class="flex flex-wrap items-center justify-between gap-4">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
        <span class="w-9 h-9 rounded-full bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_4px_14px_rgba(34,37,39,0.06)] flex items-center justify-center">
            <svg class="w-4 h-4 text-[#222527] dark:text-[#F5F6F8]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <circle cx="8" cy="8" r="3.2" />
                <circle cx="16" cy="8" r="3.2" />
                <circle cx="8" cy="16" r="3.2" />
                <circle cx="16" cy="16" r="3.2" class="text-[#FFE171]" />
            </svg>
        </span>
        <span class="text-sm font-semibold tracking-tight text-[#222527] dark:text-[#F5F6F8]">
            NichoCapture<span class="text-[#FF7162]">.</span>
        </span>
    </a>

    <nav class="inline-flex items-center gap-1 bg-white/70 dark:bg-[#111214]/90 backdrop-blur-sm border border-white dark:border-[#1E2024] rounded-full p-1.5 shadow-[0_4px_20px_rgba(34,37,39,0.04)]" aria-label="Navegação principal">
        @foreach ($navItems as $item)
            @php
                $isActive = $active === $item['key'];
                $linkClass = $isActive
                    ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] font-semibold shadow-[0_4px_14px_rgba(34,37,39,0.18)]'
                    : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white font-medium';
            @endphp
            <a
                href="{{ $item['href'] }}"
                class="px-5 py-2 rounded-full text-xs tracking-wide transition-all {{ $linkClass }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="flex items-center gap-2.5">
        <livewire:shared.quota-meter />
        <x-ui.theme-toggle />
    </div>
</header>
