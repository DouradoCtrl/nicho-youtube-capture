@props([
    'title' => 'Nenhum dado ainda',
    'description' => '',
])

<div {{ $attributes->merge(['class' => 'bg-white/95 dark:bg-[#111214] rounded-[28px] border border-white dark:border-[#1E2024] shadow-[0_8px_30px_rgba(34,37,39,0.04)] dark:shadow-[0_10px_30px_rgba(0,0,0,0.28)] p-10 text-center']) }}>
    <h3 class="text-2xl font-light tracking-tight text-[#222527] dark:text-[#F5F6F8]">{{ $title }}</h3>
    @if ($description)
        <p class="text-sm text-[#6B7280] dark:text-[#9CA3AF] mt-2 max-w-md mx-auto">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-6">
            {{ $slot }}
        </div>
    @endif
</div>
