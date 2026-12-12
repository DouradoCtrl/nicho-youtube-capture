@props([
    'value' => null,
    'model',
    'label',
    'live' => false,
])

<label class="inline-flex cursor-pointer select-none">
    <input
        type="checkbox"
        @if ($value !== null) value="{{ $value }}" @endif
        @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif
        class="sr-only peer"
    />
    <span class="px-4 py-2 rounded-full text-xs font-semibold border transition-all bg-white/95 dark:bg-[#111214] border-white dark:border-[#1E2024] text-[#6B7280] dark:text-[#9CA3AF] hover:border-[#222527] dark:hover:border-[#FFE171]/60 hover:text-[#222527] dark:hover:text-[#F5F6F8] peer-checked:bg-[#222527] dark:peer-checked:bg-[#FFE171] peer-checked:border-[#222527] dark:peer-checked:border-[#FFE171] peer-checked:text-white dark:peer-checked:text-[#222527] shadow-[0_4px_14px_rgba(34,37,39,0.04)]">
        {{ $label }}
    </span>
</label>
