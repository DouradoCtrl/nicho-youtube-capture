@props([
    'percentage' => 0,
    'segments' => 36,
])

@php
    $clamped = max(0, min(100, (int) $percentage));
    $activeCount = (int) round(($clamped / 100) * $segments);
    $coralThreshold = (int) floor($activeCount * 0.72);
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-[3px] h-5 w-full']) }} aria-label="Score {{ $clamped }}%">
    @for ($i = 1; $i <= $segments; $i++)
        @php
            $colorClass = match (true) {
                $i <= $coralThreshold => 'bg-white dark:bg-[#FFE171]',
                $i <= $activeCount => 'bg-[#FF7162]',
                default => 'bg-white/30 dark:bg-white/15',
            };
        @endphp
        <span class="flex-1 h-full rounded-full transition-colors {{ $colorClass }}"></span>
    @endfor
</div>
