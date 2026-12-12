@props([
    'title' => 'Opportunity Score',
    'subtitle' => '60% Outliers · 40% Gap Gringo',
    'percentage' => 0,
    'primaryLabel' => 'Outlier Rate',
    'primaryValue' => '0%',
    'secondaryLabel' => 'Market Gap',
    'secondaryValue' => '0%',
    'tertiaryLabel' => null,
    'tertiaryValue' => null,
])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-[28px] p-6 text-white shadow-[0_12px_36px_rgba(247,199,126,0.22)] dark:shadow-[0_14px_36px_rgba(0,0,0,0.4)] border border-transparent dark:border-[#252420] bg-gradient-to-br from-[#D9E2FF] via-[#EFE7D8] to-[#F7C67E] dark:from-[#161820] dark:via-[#171614] dark:to-[#241D11]']) }}>
    <div class="flex items-center justify-between mb-6">
        <div>
            <span class="text-sm font-semibold text-white drop-shadow-[0_1px_2px_rgba(34,37,39,0.12)]">{{ $title }}</span>
            @if ($subtitle)
                <p class="text-[11px] text-white/80 dark:text-[#9CA3AF] mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        <span class="w-9 h-9 rounded-full border border-white/50 dark:border-white/15 bg-white/15 dark:bg-white/5 backdrop-blur-sm flex items-center justify-center text-white dark:text-[#FFE171]">
            <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
        </span>
    </div>

    <div class="flex items-end justify-between gap-4 mb-6">
        <div class="text-6xl font-light tracking-tight leading-none text-white drop-shadow-[0_2px_8px_rgba(34,37,39,0.10)]">
            {{ (int) $percentage }}<span class="text-3xl text-white/80 dark:text-[#FFE171]">%</span>
        </div>

        <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-right">
            <div class="bg-white/25 dark:bg-white/10 backdrop-blur-sm rounded-2xl px-3 py-2">
                <div class="text-sm font-semibold text-[#222527] dark:text-white">{{ $primaryValue }}</div>
                <div class="text-[10px] font-medium text-[#222527]/70 dark:text-[#9CA3AF]">{{ $primaryLabel }}</div>
            </div>
            <div class="bg-white/25 dark:bg-white/10 backdrop-blur-sm rounded-2xl px-3 py-2">
                <div class="text-sm font-semibold text-[#222527] dark:text-[#FFE171]">{{ $secondaryValue }}</div>
                <div class="text-[10px] font-medium text-[#222527]/70 dark:text-[#9CA3AF]">{{ $secondaryLabel }}</div>
            </div>
            @if ($tertiaryLabel && $tertiaryValue)
                <div class="col-span-2 text-right pt-1">
                    <span class="text-[11px] text-[#222527]/75 dark:text-[#9CA3AF]">{{ $tertiaryLabel }}:</span>
                    <span class="text-xs font-semibold text-[#222527] dark:text-white ml-1">{{ $tertiaryValue }}</span>
                </div>
            @endif
        </div>
    </div>

    <x-ui.velocity-bar :percentage="$percentage" />
</div>
