<div class="space-y-6">
    @if ($errorMessage)
        <x-ui.alert variant="error" title="Aviso da API">{{ $errorMessage }}</x-ui.alert>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            @if ($channel->thumbnail_url)
                <img src="{{ $channel->thumbnail_url }}" alt="{{ $channel->title }}" class="w-16 h-16 rounded-full object-cover ring-4 ring-white dark:ring-[#1E2024] shadow-sm" />
            @else
                <div class="w-16 h-16 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-2xl font-light flex items-center justify-center">
                    {{ mb_strtoupper(mb_substr($channel->title, 0, 1)) }}
                </div>
            @endif

            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-3xl sm:text-4xl font-medium tracking-tight text-[#222527] dark:text-[#F5F6F8]">{{ $channel->title }}</h1>
                    @if ($channel->country)
                        <x-ui.badge>{{ $channel->country }}</x-ui.badge>
                    @endif
                </div>
                <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] mt-1">
                    {{ $channel->custom_url ?? $channel->youtube_channel_id }}
                    @if ($channel->last_xray_at)
                        · Atualizado em {{ $channel->last_xray_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} BRT
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="https://www.youtube.com/channel/{{ $channel->youtube_channel_id }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_4px_14px_rgba(34,37,39,0.06)] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] hover:bg-[#F5F6F8] dark:hover:bg-[#181A1D]"
            >
                <span>Ver no YouTube</span>
                <x-ui.icon name="arrow-up-right" class="w-3.5 h-3.5" />
            </a>

            <button
                type="button"
                wire:click="toggleFavorite"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full text-xs font-semibold transition-colors shadow-[0_4px_14px_rgba(34,37,39,0.06)] cursor-pointer {{ $channel->is_favorite ? 'bg-[#FFE171] text-[#222527]' : 'bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] text-[#222527] dark:text-[#F5F6F8] hover:bg-[#FFE171]/60 dark:hover:bg-[#181A1D]' }}"
            >
                <x-ui.icon :name="$channel->is_favorite ? 'star-filled' : 'star'" class="w-3.5 h-3.5" />
                <span>{{ $channel->is_favorite ? 'Favorito' : 'Favoritar' }}</span>
            </button>

            <button
                type="button"
                wire:click="refreshXray"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] shadow-[0_6px_18px_rgba(34,37,39,0.16)] cursor-pointer disabled:opacity-50"
            >
                <x-ui.icon name="refresh" class="w-3.5 h-3.5" />
                <span wire:loading.remove wire:target="refreshXray">Atualizar Raio-X</span>
                <span wire:loading wire:target="refreshXray">Atualizando...</span>
            </button>
        </div>
    </div>

    @if ($is_small_sample)
        <x-ui.alert variant="info" title="Amostra pequena">
            Este canal possui menos de 5 vídeos recentes no snapshot ({{ $videos->count() }}). A frequência e os horários exibidos refletem apenas essa amostra inicial.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">
            <x-ui.bento-card title="Performance do Concorrente" subtitle="KPIs consolidados dos uploads mais recentes">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <x-ui.kpi-stat
                        :value="$channel->subscriber_count !== null ? number_format((int) $channel->subscriber_count, 0, ',', '.') : 'N/A'"
                        label="Inscritos"
                        trend="up"
                    />
                    <x-ui.kpi-stat
                        :value="number_format($avg_recent_views, 0, ',', '.')"
                        label="Média nos Recentes"
                        sublabel="views / vídeo"
                        trend="up"
                    />
                    <x-ui.kpi-stat
                        :value="number_format($weekly_upload_frequency, 1, ',', '.')"
                        suffix="/sem"
                        label="Frequência Semanal"
                        :sublabel="$videos->count().' uploads analisados'"
                        trend="up"
                    />
                </div>
            </x-ui.bento-card>

            <x-ui.bento-card title="Horários de Postagem (Horário de Brasília — BRT)" subtitle="Barras em destaque amarelo/coral indicam os horários de pico">
                <x-ui.bar-chart :items="$hour_distribution" height="h-32" />
            </x-ui.bento-card>

            <x-ui.bento-card title="Vídeos de Maior Desempenho" subtitle="Ordenados por volume de visualizações">
                @if ($top_videos->isEmpty())
                    <p class="text-sm text-[#9CA3AF] dark:text-[#6B7280]">Nenhum vídeo recente encontrado para este canal.</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($top_videos as $video)
                            <x-features.niches.video-card :video="$video" :show-favorite-button="false" />
                        @endforeach
                    </div>
                @endif
            </x-ui.bento-card>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <x-ui.hero-metric-card
                title="Cadência de Postagem (BRT)"
                subtitle="Frequência semanal e horários de pico"
                :percentage="min(100, (int) round($weekly_upload_frequency * 15))"
                primary-label="Dia Pico"
                :primary-value="$peak_day ?? '—'"
                secondary-label="Hora Pico"
                :secondary-value="$peak_hour ?? '—'"
                tertiary-label="Uploads analisados"
                :tertiary-value="(string) $videos->count()"
            />

            <x-ui.bento-card title="Dias da Semana (BRT)" subtitle="Distribuição semanal de publicações">
                <x-ui.bar-chart :items="$day_distribution" height="h-24" />
            </x-ui.bento-card>

            <x-ui.bento-card title="Anotações sobre o Concorrente">
                <form wire:submit="saveNotes" class="space-y-3">
                    <textarea
                        wire:model="notes"
                        rows="4"
                        placeholder="Estilo de thumbnail, títulos que mais convertem, duração média..."
                        class="w-full rounded-2xl border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-3.5 py-2.5 text-xs text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] dark:placeholder:text-[#6B7280] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                    ></textarea>
                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] cursor-pointer"
                    >
                        Salvar Anotações
                    </button>
                </form>
            </x-ui.bento-card>

            <x-ui.bento-card title="Posição no Ranking" subtitle="Comparação com canais similares salvos no SQLite">
                @if ($rankSummary['has_any'] && $rankSummary['primary'] !== null)
                    @php
                        $primary = $rankSummary['primary'];
                    @endphp
                    <div class="space-y-4">
                        <div class="flex items-end justify-between gap-3">
                            <div>
                                <div class="text-5xl font-light tracking-tight text-[#222527] dark:text-[#F5F6F8] leading-none">
                                    #{{ $primary['rank'] }}<span class="text-xl text-[#9CA3AF] dark:text-[#6B7280] ml-1">de {{ $primary['total'] }}</span>
                                </div>
                                <div class="text-[11px] text-[#6B7280] dark:text-[#9CA3AF] mt-1.5">
                                    Mercado {{ $primary['market'] }} · "{{ $primary['query_used'] }}"
                                </div>
                            </div>
                            <x-ui.badge variant="outlier">{{ $primary['market'] }}</x-ui.badge>
                        </div>

                        <x-ui.rank-position-bar :rank="$primary['rank']" :total="$primary['total']" />

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @foreach (['GLOBAL' => 'Global', 'US' => 'US', 'BR' => 'BR'] as $mKey => $mLabel)
                                @if (isset($rankSummary['markets'][$mKey]) && $rankSummary['markets'][$mKey]['total'] > 0)
                                    <button
                                        type="button"
                                        wire:click="$dispatch('open-similar-ranking', { channelId: {{ $channel->id }}, initialMarket: '{{ $mKey }}' })"
                                        class="px-3 py-1 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] text-[11px] font-semibold text-[#222527] dark:text-[#F5F6F8] dark:hover:text-[#222527] transition-colors cursor-pointer"
                                    >
                                        {{ $mLabel }}
                                        @if ($rankSummary['markets'][$mKey]['rank'] !== null)
                                            #{{ $rankSummary['markets'][$mKey]['rank'] }}
                                        @else
                                            ({{ $rankSummary['markets'][$mKey]['total'] }})
                                        @endif
                                    </button>
                                @endif
                            @endforeach
                        </div>

                        <button
                            type="button"
                            wire:click="$dispatch('open-similar-ranking', { channelId: {{ $channel->id }} })"
                            class="w-full py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors cursor-pointer"
                        >
                            Ver ranking completo
                        </button>
                    </div>
                @else
                    <div class="space-y-3 text-center py-2">
                        <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                            Nenhum ranking de similares consultado ainda para este canal (0 cota gasta automaticamente).
                        </p>
                        <button
                            type="button"
                            wire:click="$dispatch('open-similar-ranking', { channelId: {{ $channel->id }} })"
                            class="w-full py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors cursor-pointer"
                        >
                            Consultar Ranking
                        </button>
                    </div>
                @endif
            </x-ui.bento-card>
        </div>
    </div>

    <livewire:competitors.similar-ranking-modal />

    <x-ui.modal
        :show="$confirmingRemove"
        title="Remover dos Favoritos?"
        subtitle="Esta ação limpará os dados locais deste concorrente"
        close-action="cancelRemoveFavorite"
    >
        <div class="space-y-5">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D]">
                @if ($channel->thumbnail_url)
                    <img src="{{ $channel->thumbnail_url }}" alt="{{ $channel->title }}" class="w-10 h-10 rounded-full object-cover shrink-0" />
                @else
                    <div class="w-10 h-10 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-sm font-semibold flex items-center justify-center shrink-0">
                        {{ mb_strtoupper(mb_substr($channel->title, 0, 1)) }}
                    </div>
                @endif
                <div class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] truncate">{{ $channel->title }}</div>
            </div>

            <p class="text-xs leading-relaxed text-[#6B7280] dark:text-[#9CA3AF]">
                Ao remover este canal dos favoritos, você vai perder o <strong class="text-[#222527] dark:text-[#F5F6F8]">Raio-X salvo</strong>, o <strong class="text-[#222527] dark:text-[#F5F6F8]">ranking de similares</strong>, as <strong class="text-[#222527] dark:text-[#F5F6F8]">anotações</strong> e todas as <strong class="text-[#222527] dark:text-[#F5F6F8]">categorias de nicho associadas</strong>. Deseja continuar?
            </p>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    wire:click="cancelRemoveFavorite"
                    class="px-4 py-2.5 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-xs font-semibold text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white cursor-pointer"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    wire:click="confirmRemoveFavorite"
                    class="px-5 py-2.5 rounded-full bg-[#FF7162] text-white text-xs font-semibold hover:bg-[#F25C4C] transition-colors cursor-pointer"
                >
                    Sim, remover
                </button>
            </div>
        </div>
    </x-ui.modal>
</div>
