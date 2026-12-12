@props([
    'align' => 'right',
    'width' => 'w-48',
])

@php
    $alignClass = $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div
    x-data="{ open: false }"
    x-on:keydown.escape.window="open = false"
    x-on:click.outside="open = false"
    {{ $attributes->merge(['class' => 'relative inline-block text-left']) }}
>
    <div x-on:click="open = !open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-on:click="open = false"
        class="absolute z-30 mt-2 {{ $width }} {{ $alignClass }} rounded-2xl bg-white dark:bg-[#111214] border border-[#E5E7EB] dark:border-[#1E2024] shadow-[0_12px_32px_rgba(34,37,39,0.12)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.55)] p-1.5"
    >
        {{ $slot }}
    </div>
</div>
