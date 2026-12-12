@props([
    'name',
])

@switch($name)
    @case('arrow-up-right')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7m0 0H9m8 0v8" />
        </svg>
        @break

    @case('arrow-right')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
        </svg>
        @break

    @case('arrow-up')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-6 6 6-6 6 6" />
        </svg>
        @break

    @case('arrow-down')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m6-6-6 6-6-6" />
        </svg>
        @break

    @case('refresh')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-2.64-6.36L21 8m0-5v5h-5" />
        </svg>
        @break

    @case('star-filled')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2.75l2.92 5.92 6.53.95-4.72 4.6 1.11 6.5L12 17.65l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.75z" />
        </svg>
        @break

    @case('star')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.85 5.77 6.37.93-4.61 4.49 1.09 6.34L12 17.54l-5.7 2.99 1.09-6.34L2.78 9.7l6.37-.93L12 3z" />
        </svg>
        @break

    @case('x')
        <svg {{ $attributes->merge(['class' => 'w-3.5 h-3.5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
        </svg>
        @break

    @case('dots-horizontal')
        <svg {{ $attributes->merge(['class' => 'w-4 h-4 shrink-0']) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <circle cx="6" cy="12" r="1.75" />
            <circle cx="12" cy="12" r="1.75" />
            <circle cx="18" cy="12" r="1.75" />
        </svg>
        @break
@endswitch
