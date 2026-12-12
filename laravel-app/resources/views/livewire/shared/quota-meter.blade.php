<div class="inline-flex items-center gap-2.5 bg-white/95 dark:bg-[#111214] border border-white dark:border-[#1E2024] rounded-full px-4 py-2 text-xs shadow-[0_4px_16px_rgba(34,37,39,0.05)]">
    <span class="w-2 h-2 rounded-full {{ $percentage >= 85 ? 'bg-[#FF7162]' : ($percentage >= 50 ? 'bg-[#FFE171]' : 'bg-[#222527] dark:bg-[#FFE171]') }}"></span>
    <span class="text-[#6B7280] dark:text-[#9CA3AF] font-medium">Cota</span>
    <span class="font-semibold text-[#222527] dark:text-[#F5F6F8] tabular-nums">
        {{ number_format($unitsUsed, 0, ',', '.') }}
        <span class="text-[#9CA3AF] dark:text-[#6B7280] font-normal">/ {{ number_format($dailyLimit, 0, ',', '.') }}</span>
    </span>
    <div class="w-12 h-1.5 bg-[#F0F1F4] dark:bg-[#1E2024] rounded-full overflow-hidden">
        <div
            class="h-full rounded-full transition-all {{ $percentage >= 85 ? 'bg-[#FF7162]' : 'bg-gradient-to-r from-[#FFE171] to-[#FF7162]' }}"
            style="width: {{ min(100, $percentage) }}%"
        ></div>
    </div>
</div>
