@props([
    'channel',
])

<x-ui.bento-card padding="p-6" class="flex flex-col justify-between gap-4 hover:shadow-[0_12px_34px_rgba(34,37,39,0.08)] transition-shadow">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            @if ($channel->thumbnail_url)
                <img src="{{ $channel->thumbnail_url }}" alt="{{ $channel->title }}" class="w-12 h-12 rounded-full object-cover ring-2 ring-white dark:ring-[#1E2024] shadow-sm shrink-0" loading="lazy" />
            @else
                <div class="w-12 h-12 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-sm font-semibold flex items-center justify-center shrink-0">
                    {{ mb_strtoupper(mb_substr($channel->title, 0, 1)) }}
                </div>
            @endif
            <div class="min-w-0">
                <a href="{{ route('competitors.show', $channel) }}" class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] hover:underline block truncate">
                    {{ $channel->title }}
                </a>
                <div class="text-xs text-[#9CA3AF] dark:text-[#6B7280] truncate">
                    {{ $channel->custom_url ?? $channel->youtube_channel_id }}
                    @if ($channel->country)
                        · {{ $channel->country }}
                    @endif
                </div>
            </div>
        </div>

        <x-ui.dropdown class="shrink-0">
            <x-slot:trigger>
                <button
                    type="button"
                    aria-label="Opções do canal {{ $channel->title }}"
                    class="w-8 h-8 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-[#FFE171] flex items-center justify-center transition-colors cursor-pointer"
                >
                    <x-ui.icon name="dots-horizontal" class="w-4 h-4" />
                </button>
            </x-slot:trigger>

            <button
                type="button"
                wire:click="$dispatch('open-similar-ranking', { channelId: {{ $channel->id }} })"
                class="w-full text-left px-3 py-2 rounded-xl text-xs font-medium text-[#222527] dark:text-[#F5F6F8] hover:bg-[#F5F6F8] dark:hover:bg-[#181A1D] transition-colors cursor-pointer"
            >
                Ranking de Similares
            </button>

            <button
                type="button"
                wire:click="openEditModal({{ $channel->id }})"
                class="w-full text-left px-3 py-2 rounded-xl text-xs font-medium text-[#222527] dark:text-[#F5F6F8] hover:bg-[#F5F6F8] dark:hover:bg-[#181A1D] transition-colors cursor-pointer"
            >
                Editar nichos
            </button>

            <button
                type="button"
                wire:click="requestRemoveFavorite({{ $channel->id }})"
                class="w-full text-left px-3 py-2 rounded-xl text-xs font-medium text-[#FF7162] hover:bg-[#FFF1F0] dark:hover:bg-[#2E1919] transition-colors cursor-pointer"
            >
                Remover dos favoritos
            </button>
        </x-ui.dropdown>
    </div>

    <div class="grid grid-cols-3 gap-2 py-3.5 border-y border-[#F0F1F4] dark:border-[#1E2024] text-center">
        <div>
            <div class="text-base font-semibold text-[#222527] dark:text-[#F5F6F8]">
                {{ $channel->subscriber_count !== null ? number_format((int) $channel->subscriber_count, 0, ',', '.') : 'N/A' }}
            </div>
            <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">Inscritos</div>
        </div>
        <div>
            <div class="text-base font-semibold text-[#222527] dark:text-[#F5F6F8]">
                {{ number_format((int) $channel->video_count, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">Vídeos</div>
        </div>
        <div>
            <div class="text-base font-semibold text-[#222527] dark:text-[#F5F6F8]">
                {{ $channel->weekly_upload_frequency !== null ? number_format((float) $channel->weekly_upload_frequency, 1, ',', '.').'/sem' : '—' }}
            </div>
            <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">Frequência</div>
        </div>
    </div>

    <div class="flex flex-wrap gap-1.5 min-h-[24px]">
        @if ($channel->relationLoaded('niches') && $channel->niches->isNotEmpty())
            @foreach ($channel->niches as $niche)
                <x-ui.badge>{{ $niche->query_pt }}</x-ui.badge>
            @endforeach
        @else
            <span class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">Sem nicho atribuído</span>
        @endif
    </div>

    <div class="flex items-center justify-between text-xs">
        <span class="text-[#9CA3AF] dark:text-[#6B7280]">
            @if ($channel->last_xray_at)
                Raio-X: {{ $channel->last_xray_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m H:i') }}
            @else
                Ainda sem Raio-X
            @endif
        </span>

        <a href="{{ route('competitors.show', $channel) }}" class="px-4 py-2 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors">
            Abrir Raio-X
        </a>
    </div>
</x-ui.bento-card>
