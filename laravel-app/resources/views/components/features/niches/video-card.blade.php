@props([
    'video',
    'showFavoriteButton' => true,
    'investigateUrl' => null,
])

@php
    $channel = $video->channel;
    $youtubeUrl = 'https://www.youtube.com/watch?v='.$video->youtube_video_id;
    $publishedBrt = $video->published_at?->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i');
    $minutes = intdiv((int) $video->duration_seconds, 60);
    $seconds = (int) $video->duration_seconds % 60;
    $durationFormatted = sprintf('%d:%02d', $minutes, $seconds);
@endphp

<article class="bg-white/95 dark:bg-[#111214] rounded-[26px] border border-white dark:border-[#1E2024] shadow-[0_8px_28px_rgba(34,37,39,0.04)] dark:shadow-[0_10px_30px_rgba(0,0,0,0.3)] overflow-hidden flex flex-col hover:shadow-[0_12px_34px_rgba(34,37,39,0.08)] transition-shadow">
    <a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" class="relative block aspect-video bg-[#F5F6F8] dark:bg-[#181A1D] overflow-hidden">
        @if ($video->thumbnail_url)
            <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}" class="w-full h-full object-cover" loading="lazy" />
        @endif

        <div class="absolute top-3 left-3 flex items-center gap-1.5">
            @if ($video->market === 'BR')
                <x-ui.badge variant="br">BR</x-ui.badge>
            @elseif ($video->market === 'INTL')
                <x-ui.badge variant="intl">GRINGO</x-ui.badge>
            @endif

            @if ($video->is_outlier)
                <x-ui.badge variant="outlier">OUTLIER</x-ui.badge>
            @endif

            @if ($video->is_short)
                <x-ui.badge variant="short">SHORT</x-ui.badge>
            @endif
        </div>

        @if ($video->duration_seconds > 0)
            <span class="absolute bottom-2.5 right-2.5 bg-[#222527]/85 backdrop-blur-sm text-white text-[10px] font-semibold px-2 py-0.5 rounded-full">
                {{ $durationFormatted }}
            </span>
        @endif
    </a>

    <div class="p-5 flex-1 flex flex-col justify-between gap-3">
        <div>
            <a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] line-clamp-2 hover:underline leading-snug">
                {{ $video->title }}
            </a>

            @if ($channel)
                <div class="flex items-center justify-between gap-2 mt-3">
                    <a href="{{ route('competitors.show', $channel) }}" class="flex items-center gap-2 min-w-0 group">
                        @if ($channel->thumbnail_url)
                            <img src="{{ $channel->thumbnail_url }}" alt="{{ $channel->title }}" class="w-6 h-6 rounded-full object-cover shrink-0 ring-2 ring-white dark:ring-[#1E2024] shadow-sm" loading="lazy" />
                        @else
                            <span class="w-6 h-6 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-[10px] font-semibold flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($channel->title, 0, 1)) }}
                            </span>
                        @endif
                        <span class="text-xs font-medium text-[#6B7280] dark:text-[#9CA3AF] group-hover:text-[#222527] dark:group-hover:text-white truncate">{{ $channel->title }}</span>
                        @if ($channel->isNewChannel())
                            @php
                                $ageMonths = $channel->ageInMonths();
                                $ageLabel = $ageMonths === 0 ? '<1m' : $ageMonths.'m';
                            @endphp
                            <x-ui.badge variant="new" class="shrink-0 px-2! py-0.5! text-[10px]!">Novo · {{ $ageLabel }}</x-ui.badge>
                        @endif
                    </a>

                    @if ($showFavoriteButton)
                        <button
                            type="button"
                            wire:click="toggleFavoriteChannel({{ $channel->id }})"
                            class="inline-flex items-center gap-1.5 text-[11px] px-3 py-1 rounded-full font-semibold transition-colors shrink-0 {{ $channel->is_favorite ? 'bg-[#FFE171] text-[#222527]' : 'bg-[#F5F6F8] dark:bg-[#181A1D] text-[#6B7280] dark:text-[#9CA3AF] hover:bg-[#222527] dark:hover:bg-[#FFE171] hover:text-white dark:hover:text-[#222527]' }}"
                            title="{{ $channel->is_favorite ? 'Remover dos favoritos' : 'Favoritar concorrente' }}"
                        >
                            <x-ui.icon :name="$channel->is_favorite ? 'star-filled' : 'star'" class="w-3 h-3" />
                            <span>{{ $channel->is_favorite ? 'Salvo' : 'Favoritar' }}</span>
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <div class="pt-3 border-t border-[#F0F1F4] dark:border-[#1E2024] flex items-center justify-between text-xs">
            <div class="flex items-center gap-3 text-[#6B7280] dark:text-[#9CA3AF]">
                <span><strong class="text-[#222527] dark:text-[#F5F6F8] font-semibold">{{ number_format((int) $video->view_count, 0, ',', '.') }}</strong> views</span>
                @if ($channel && $channel->subscriber_count !== null)
                    <span class="text-[#9CA3AF] dark:text-[#6B7280]">{{ number_format((int) $channel->subscriber_count, 0, ',', '.') }} inscritos</span>
                @endif
            </div>

            <div class="text-right">
                @if ($video->views_to_subs_ratio !== null)
                    <span class="font-semibold px-2.5 py-0.5 rounded-full {{ $video->is_outlier ? 'bg-[#FFE171] text-[#222527]' : 'bg-[#F5F6F8] dark:bg-[#181A1D] text-[#4B5563] dark:text-[#D1D5DB]' }}">
                        {{ number_format((float) $video->views_to_subs_ratio, 2, ',', '.') }}x
                    </span>
                @else
                    <span class="text-[#9CA3AF] dark:text-[#6B7280]">N/A</span>
                @endif
            </div>
        </div>

        @if ($publishedBrt || $investigateUrl || $channel)
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">
                <span>{{ $publishedBrt ? $publishedBrt.' BRT' : '' }}</span>
                <div class="flex items-center gap-2.5">
                    @if ($investigateUrl)
                        <a
                            href="{{ $investigateUrl }}"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] text-[#222527] dark:text-[#F5F6F8] dark:hover:text-[#222527] font-semibold transition-colors"
                        >
                            <span>Investigar Nicho</span>
                            <x-ui.icon name="arrow-right" class="w-3 h-3" />
                        </a>
                    @endif
                    @if ($channel)
                        <a href="{{ route('competitors.show', $channel) }}" class="inline-flex items-center gap-1 text-[#222527] dark:text-[#FFE171] hover:text-[#FF7162] font-semibold transition-colors">
                            <span>Raio-X</span>
                            <x-ui.icon name="arrow-right" class="w-3 h-3" />
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</article>
