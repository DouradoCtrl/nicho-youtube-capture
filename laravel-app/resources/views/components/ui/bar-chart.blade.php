@props([
    'items' => [],
    'height' => 'h-24',
    'showLabels' => true,
])

@php
    $counts = array_map(fn ($item) => (int) ($item['count'] ?? 0), $items);
    $max = count($counts) > 0 ? max($counts) : 0;
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    <div class="flex items-end gap-1.5 {{ $height }} w-full">
        @foreach ($items as $item)
            @php
                $count = (int) ($item['count'] ?? 0);
                $ratio = $max > 0 ? max(10, (int) round(($count / $max) * 100)) : 10;
                $isPeak = (bool) ($item['is_peak'] ?? ($max > 0 && $count === $max));
                $barClass = $isPeak
                    ? 'bg-gradient-to-t from-[#FF7162] to-[#FFE171]'
                    : ($count > 0 ? 'bg-[#FFE171]/45 dark:bg-[#FFE171]/35 hover:bg-[#FFE171]' : 'bg-[#F0F1F4] dark:bg-[#1E2024]');
            @endphp
            <div class="flex-1 h-full flex flex-col justify-end items-center" title="{{ $item['label'] ?? '' }}: {{ $count }}">
                <div class="w-full rounded-full transition-all {{ $barClass }}" style="height: {{ $ratio }}%"></div>
            </div>
        @endforeach
    </div>

    @if ($showLabels && count($items) > 0)
        <div class="flex items-center gap-1.5 mt-2.5">
            @foreach ($items as $index => $item)
                @php
                    $showThisLabel = count($items) <= 10 || ($index % 3 === 0);
                @endphp
                <div class="flex-1 text-center text-[10px] font-medium text-[#9CA3AF] dark:text-[#6B7280] truncate">
                    {{ $showThisLabel ? ($item['label'] ?? '') : '' }}
                </div>
            @endforeach
        </div>
    @endif
</div>
