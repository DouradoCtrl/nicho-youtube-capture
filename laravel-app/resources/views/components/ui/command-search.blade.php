@props([
    'show' => false,
    'closeAction' => 'closeSearchModal',
])

@if ($show)
    <div
        class="fixed inset-0 m-0! w-screen h-dvh z-50 flex items-start justify-center pt-[12vh] px-4 bg-black/45 dark:bg-black/75 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        x-data
        x-init="$nextTick(() => $el.querySelector('input[type=text]')?.focus())"
        x-on:keydown.escape.window="$wire.{{ $closeAction }}()"
    >
        <div
            class="fixed inset-0"
            wire:click="{{ $closeAction }}"
            aria-hidden="true"
        ></div>

        <div class="relative z-10 w-full max-w-2xl rounded-[28px] bg-white/95 dark:bg-[#111214]/95 border border-white dark:border-[#1E2024] shadow-[0_30px_80px_rgba(0,0,0,0.35)] overflow-hidden">
            {{ $slot }}
        </div>
    </div>
@endif
