@props([
    'show' => false,
    'title' => '',
    'subtitle' => null,
    'closeAction' => 'closeEditModal',
    'maxWidth' => 'max-w-lg',
])

@if ($show)
    <div
        class="fixed inset-0 m-0! w-screen h-dvh z-50 flex items-center justify-center p-4 bg-black/50 dark:bg-black/75 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        x-data
        x-on:keydown.escape.window="$wire.{{ $closeAction }}()"
    >
        <div
            class="fixed inset-0"
            wire:click="{{ $closeAction }}"
            aria-hidden="true"
        ></div>

        <div class="relative z-10 w-full {{ $maxWidth }} max-h-[90vh] flex flex-col rounded-[28px] bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_24px_60px_rgba(0,0,0,0.28)] p-6 space-y-5 overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0">
                <div>
                    <h2 class="text-lg font-semibold text-[#222527] dark:text-[#F5F6F8]">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>

                <button
                    type="button"
                    wire:click="{{ $closeAction }}"
                    aria-label="Fechar modal"
                    class="w-8 h-8 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white flex items-center justify-center transition-colors cursor-pointer"
                >
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <div class="overflow-y-auto pr-1">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
