@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-6',
])

<div {{ $attributes->merge(['class' => "bg-white/95 dark:bg-[#111214] rounded-[28px] border border-white dark:border-[#1E2024] shadow-[0_8px_30px_rgba(34,37,39,0.04)] dark:shadow-[0_10px_30px_rgba(0,0,0,0.28)] {$padding}"]) }}>
    @if ($title || isset($actions))
        <div class="flex items-start justify-between gap-3 mb-5">
            <div>
                @if ($title)
                    <h3 class="text-sm font-semibold tracking-tight text-[#222527] dark:text-[#F5F6F8]">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-[#9CA3AF] dark:text-[#6B7280] mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</div>
