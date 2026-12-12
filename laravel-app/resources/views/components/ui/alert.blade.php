@props([
    'variant' => 'warning',
    'title' => null,
])

@php
    $classes = match ($variant) {
        'error' => 'bg-[#FFF1F0] dark:bg-[#2E1919] border-[#FF7162]/30 dark:border-[#FF7162]/40 text-[#7F1D1D] dark:text-[#FECACA]',
        'info' => 'bg-white dark:bg-[#111214] border-[#E5E7EB] dark:border-[#1E2024] text-[#222527] dark:text-[#F5F6F8]',
        default => 'bg-[#FFFBEA] dark:bg-[#2A2516] border-[#FFE171] dark:border-[#FFE171]/40 text-[#5C4800] dark:text-[#FFE171]',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-3xl border px-5 py-3.5 text-sm shadow-[0_4px_16px_rgba(34,37,39,0.03)] {$classes}"]) }} role="alert">
    @if ($title)
        <div class="font-semibold text-[11px] uppercase tracking-wider mb-0.5">{{ $title }}</div>
    @endif
    <div>{{ $slot }}</div>
</div>
