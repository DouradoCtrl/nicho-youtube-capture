@props([
    'value' => '0',
    'suffix' => null,
    'label' => '',
    'sublabel' => null,
    'trend' => 'up',
])

@php
    $parts = explode(',', (string) $value);
    $mainPart = $parts[0] ?? (string) $value;
    $decimalPart = isset($parts[1]) ? ','.$parts[1] : null;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col']) }}>
    <div class="flex items-start gap-1">
        <div class="text-4xl sm:text-5xl font-light tracking-tight leading-none text-[#222527] dark:text-[#F5F6F8]">
            {{ $mainPart }}@if ($decimalPart)<span class="text-[#B4B8BF] dark:text-[#6B7280]">{{ $decimalPart }}</span>@endif@if ($suffix)<span class="text-2xl text-[#B4B8BF] dark:text-[#6B7280] ml-0.5">{{ $suffix }}</span>@endif
        </div>
        @if ($trend === 'up')
            <span class="text-[#F5B800] dark:text-[#FFE171] mt-1"><x-ui.icon name="arrow-up" class="w-3.5 h-3.5" /></span>
        @elseif ($trend === 'down')
            <span class="text-[#FF7162] mt-1"><x-ui.icon name="arrow-down" class="w-3.5 h-3.5" /></span>
        @endif
    </div>
    <div class="mt-2 leading-tight">
        <div class="text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF]">{{ $label }}</div>
        @if ($sublabel)
            <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280] mt-0.5">{{ $sublabel }}</div>
        @endif
    </div>
</div>
