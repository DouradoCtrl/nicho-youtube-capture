@props([
    'variant' => 'neutral',
])

@php
    $classes = match ($variant) {
        'outlier' => 'bg-[#FFE171] text-[#222527] font-semibold',
        'dark' => 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] font-semibold',
        'br' => 'bg-white/95 dark:bg-[#181A1D] text-[#222527] dark:text-[#F5F6F8] border border-[#E5E7EB] dark:border-[#24272C] font-semibold',
        'intl' => 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] font-semibold',
        'short' => 'bg-[#FF7162] text-white font-semibold',
        'new' => 'bg-emerald-500/15 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300 border border-emerald-500/25 font-semibold',
        default => 'bg-[#F5F6F8] dark:bg-[#181A1D] text-[#4B5563] dark:text-[#D1D5DB] font-medium',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-3 py-1 rounded-full text-[11px] leading-tight {$classes}"]) }}>
    {{ $slot }}
</span>
