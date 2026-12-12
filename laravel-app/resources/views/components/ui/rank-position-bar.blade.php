@props([
    'rank' => 1,
    'total' => 1,
])

@php
    $safeTotal = max(1, (int) $total);
    $safeRank = max(1, min($safeTotal, (int) $rank));
    $positionPct = $safeTotal === 1
        ? 100
        : (int) round((($safeTotal - $safeRank) / ($safeTotal - 1)) * 100);
    $clampedLeft = max(4, min(96, $positionPct));
@endphp

<div {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <div class="relative h-2 w-full rounded-full bg-[#F0F1F4] dark:bg-[#1E2024]">
        <div
            class="h-full rounded-full bg-gradient-to-r from-[#FF7162] to-[#FFE171] transition-all"
            style="width: {{ max(8, $positionPct) }}%"
        ></div>
        <span
            class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3.5 h-3.5 rounded-full bg-[#FFE171] ring-2 ring-white dark:ring-[#111214] shadow-sm"
            style="left: {{ $clampedLeft }}%"
        ></span>
    </div>

    <div class="flex items-center justify-between text-[10px] font-medium text-[#9CA3AF] dark:text-[#6B7280]">
        <span>#{{ $safeTotal }}</span>
        <span class="text-[#222527] dark:text-[#FFE171] font-semibold">Posição #{{ $safeRank }}</span>
        <span>#1</span>
    </div>
</div>
