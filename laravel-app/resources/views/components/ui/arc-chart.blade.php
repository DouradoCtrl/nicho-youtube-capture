@props([
    'percentage' => 0,
    'leftLabel' => 'INTL',
    'leftValue' => '0',
    'rightLabel' => 'BR',
    'rightValue' => '0',
])

@php
    $pct = max(0, min(100, round((float) $percentage, 1)));
    $circumference = 2 * 3.14159 * 48;
    $dashOffset = $circumference * (1 - ($pct / 100));
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4']) }}>
    <div class="space-y-4">
        <div>
            <div class="flex items-center gap-1.5 text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                <span class="w-2 h-2 rounded-full bg-[#FFE171]"></span>
                <span>{{ $leftLabel }}</span>
            </div>
            <div class="text-2xl font-medium text-[#222527] dark:text-[#F5F6F8] mt-0.5">{{ $leftValue }}</div>
        </div>
        <div>
            <div class="flex items-center gap-1.5 text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                <span class="w-2 h-2 rounded-full bg-[#FF7162]"></span>
                <span>{{ $rightLabel }}</span>
            </div>
            <div class="text-2xl font-medium text-[#222527] dark:text-[#F5F6F8] mt-0.5">{{ $rightValue }}</div>
        </div>
    </div>

    <div class="relative w-32 h-32 shrink-0 flex items-center justify-center">
        <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" aria-hidden="true">
            <defs>
                <linearGradient id="lendoraArcGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#FFE171" />
                    <stop offset="100%" stop-color="#FF7162" />
                </linearGradient>
            </defs>
            <circle cx="60" cy="60" r="48" fill="none" class="stroke-[#F0F1F4] dark:stroke-[#1E2024]" stroke-width="6" />
            <circle
                cx="60"
                cy="60"
                r="48"
                fill="none"
                stroke="url(#lendoraArcGrad)"
                stroke-width="6"
                stroke-linecap="round"
                stroke-dasharray="{{ $circumference }}"
                stroke-dashoffset="{{ $dashOffset }}"
            />
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center">
            <span class="px-2.5 py-0.5 rounded-full bg-[#FFE171] text-[#222527] text-xs font-semibold">
                {{ number_format($pct, 0) }}%
            </span>
            <span class="text-[10px] text-[#9CA3AF] dark:text-[#6B7280] mt-1">{{ $leftLabel }}</span>
        </div>
    </div>
</div>
