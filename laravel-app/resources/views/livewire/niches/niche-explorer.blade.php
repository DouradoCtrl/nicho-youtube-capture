<div class="space-y-6">
    @if (! $hasApiKey)
        <x-ui.alert variant="warning" title="Configuração pendente">
            A chave <code class="font-mono text-xs bg-[#FFE171]/60 dark:bg-[#FFE171]/20 px-2 py-0.5 rounded-full">YOUTUBE_API_KEY</code> ainda não está configurada no arquivo <code class="font-mono text-xs bg-[#FFE171]/60 dark:bg-[#FFE171]/20 px-2 py-0.5 rounded-full">laravel-app/.env</code>. Você pode navegar normalmente pelos nichos e concorrentes já salvos em cache.
        </x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error" title="Aviso da API">{{ $errorMessage }}</x-ui.alert>
    @endif

    @if ($warningMessage)
        <x-ui.alert variant="warning" title="Tradução automática">{{ $warningMessage }}</x-ui.alert>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-medium tracking-tight text-[#222527] dark:text-[#F5F6F8]">
                {{ $activeNiche ? ucfirst($activeNiche->query_pt) : 'Explorar Nichos' }}
            </h1>
            @if ($activeNiche && $activeNiche->query_en)
                <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] mt-1 flex flex-wrap items-center gap-2">
                    <span>Referência gringa: <strong class="text-[#222527] dark:text-[#F5F6F8]">{{ $activeNiche->query_en }}</strong></span>
                    @if ($activeNiche->last_refreshed_at)
                        <span>· Atualizado em {{ $activeNiche->last_refreshed_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} BRT</span>
                        @if ($fromCache)
                            <x-ui.badge>Cache local</x-ui.badge>
                        @endif
                    @endif
                </p>
            @endif
        </div>

        @if ($activeNiche)
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    wire:click="refreshNiche"
                    wire:loading.attr="disabled"
                    class="w-10 h-10 rounded-full bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_4px_14px_rgba(34,37,39,0.06)] text-[#222527] dark:text-[#F5F6F8] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] dark:hover:text-[#222527] transition-colors flex items-center justify-center"
                    title="Atualizar snapshot (consome cota)"
                >
                    <x-ui.icon name="refresh" class="w-4 h-4" />
                </button>

                <button
                    type="button"
                    wire:click="toggleSaveNiche"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full text-xs font-semibold transition-all shadow-[0_4px_14px_rgba(34,37,39,0.06)] {{ $activeNiche->is_saved ? 'bg-[#FFE171] text-[#222527]' : 'bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] text-[#222527] dark:text-[#F5F6F8] hover:bg-[#FFE171]/60 dark:hover:bg-[#181A1D]' }}"
                >
                    <x-ui.icon :name="$activeNiche->is_saved ? 'star-filled' : 'star'" class="w-3.5 h-3.5" />
                    <span>{{ $activeNiche->is_saved ? 'Nicho Salvo' : 'Salvar Nicho' }}</span>
                </button>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">
            <x-ui.bento-card title="Pesquisa de Nicho" subtitle="Compare demanda Brasil vs. Gringo com cache local automático">
                <form wire:submit="search" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-6">
                            <label for="queryPt" class="block text-[11px] font-medium text-[#9CA3AF] mb-1.5">Palavra-chave (PT-BR)</label>
                            <input
                                id="queryPt"
                                type="text"
                                wire:model="queryPt"
                                placeholder="ex.: resumo de manhwa, anime, música lo-fi"
                                class="w-full rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2.5 text-sm text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] dark:placeholder:text-[#6B7280] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                            />
                            @error('queryPt')
                                <p class="text-xs text-[#FF7162] mt-1 pl-3">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-3">
                            <label for="periodDays" class="block text-[11px] font-medium text-[#9CA3AF] mb-1.5">Período</label>
                            <select
                                id="periodDays"
                                wire:model="periodDays"
                                class="w-full rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2.5 text-sm text-[#222527] dark:text-[#F5F6F8] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                            >
                                <option value="7">Últimos 7 dias</option>
                                <option value="30">Últimos 30 dias</option>
                                <option value="90">Últimos 90 dias</option>
                                <option value="180">Últimos 180 dias</option>
                            </select>
                        </div>

                        <div class="sm:col-span-3">
                            <label for="videoFormat" class="block text-[11px] font-medium text-[#9CA3AF] mb-1.5">Formato</label>
                            <select
                                id="videoFormat"
                                wire:model="videoFormat"
                                class="w-full rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2.5 text-sm text-[#222527] dark:text-[#F5F6F8] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                            >
                                <option value="long">Longos (&gt; 3 min)</option>
                                <option value="shorts">Shorts (≤ 3 min)</option>
                                <option value="all">Todos</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end justify-between gap-3 pt-3 border-t border-[#F0F1F4] dark:border-[#1E2024]">
                        <div class="flex-1 min-w-[220px]">
                            <label for="queryEn" class="block text-[11px] font-medium text-[#9CA3AF] mb-1.5">
                                Termo Gringo (EN — tradução automática editável)
                            </label>
                            <div class="flex gap-2">
                                <input
                                    id="queryEn"
                                    type="text"
                                    wire:model="queryEn"
                                    placeholder="Automático ao buscar (ex.: manhwa recap)"
                                    class="flex-1 rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2 text-sm text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] dark:placeholder:text-[#6B7280] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                                />
                                @if ($activeNiche)
                                    <button
                                        type="button"
                                        wire:click="searchWithCustomEnglish"
                                        class="px-4 py-2 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] dark:hover:text-[#222527] transition-colors"
                                    >
                                        Buscar com este EN
                                    </button>
                                @endif
                            </div>
                        </div>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-6 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-sm font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors disabled:opacity-50 shadow-[0_6px_18px_rgba(34,37,39,0.18)]"
                        >
                            <span wire:loading.remove wire:target="search,searchWithCustomEnglish,quickSearch">Analisar Nicho</span>
                            <span wire:loading wire:target="search,searchWithCustomEnglish,quickSearch">Buscando...</span>
                        </button>
                    </div>
                </form>
            </x-ui.bento-card>

            @if ($activeNiche)
                <x-ui.bento-card title="Métricas Comparativas" subtitle="Desempenho médio Brasil vs. Referência Gringa">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        <x-ui.kpi-stat
                            :value="number_format($activeNiche->outlier_rate, 1, ',', '.')"
                            suffix="%"
                            label="Taxa de Outliers"
                            sublabel="Ratio views/inscritos ≥ 2,0x"
                            trend="up"
                        />
                        <x-ui.kpi-stat
                            :value="number_format($activeNiche->avg_multiplier, 2, ',', '.')"
                            suffix="x"
                            label="Multiplicador Médio"
                            :sublabel="($activeNiche->br_video_count + $activeNiche->intl_video_count).' vídeos analisados'"
                            trend="up"
                        />
                        <x-ui.kpi-stat
                            :value="(string) $activeNiche->market_gap_score"
                            suffix="%"
                            label="Gap Gringo vs. BR"
                            :sublabel="number_format($activeNiche->intl_avg_views, 0, ',', '.').' EN · '.number_format($activeNiche->br_avg_views, 0, ',', '.').' BR'"
                            :trend="$activeNiche->market_gap_score >= 50 ? 'up' : 'down'"
                        />
                    </div>
                </x-ui.bento-card>

                @if ($activeNiche->br_video_count === 0 && $activeNiche->intl_video_count > 0)
                    <x-ui.alert variant="info" title="Gap forte detectado">
                        Nenhum resultado encontrado no Brasil para este filtro, enquanto o mercado gringo tem média de {{ number_format($activeNiche->intl_avg_views, 0, ',', '.') }} views — sinal forte de oportunidade de adaptação.
                    </x-ui.alert>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex items-center gap-1 bg-white/95 dark:bg-[#111214] border border-white dark:border-[#1E2024] rounded-full p-1.5 shadow-[0_4px_14px_rgba(34,37,39,0.04)]">
                        @foreach (['all' => 'Todos', 'INTL' => 'Gringo (EN)', 'BR' => 'Brasil (PT)'] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('marketFilter', '{{ $key }}')"
                                class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $marketFilter === $key ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.toggle-badge
                            model="outliersOnly"
                            label="Apenas Outliers (≥ 2x)"
                            :live="true"
                        />

                        <select
                            wire:model.live="sortBy"
                            class="rounded-full border border-white dark:border-[#1E2024] bg-white/95 dark:bg-[#111214] px-4 py-2 text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] shadow-[0_4px_14px_rgba(34,37,39,0.04)] focus:outline-none"
                        >
                            <option value="ratio">Maior Ratio (Views/Insc.)</option>
                            <option value="views">Mais Views</option>
                            <option value="recent">Mais Recentes</option>
                        </select>
                    </div>
                </div>

                @if ($videos->isEmpty())
                    <x-ui.empty-state
                        title="Nenhum vídeo neste filtro"
                        description="Tente desativar o filtro de outliers ou alternar entre Brasil, Gringo e Todos."
                    />
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($videos as $video)
                            <x-features.niches.video-card :video="$video" />
                        @endforeach
                    </div>
                @endif
            @else
                <x-ui.empty-state
                    title="Descubra sub-nichos promissores no YouTube"
                    description="Pesquise um nicho em português para comparar automaticamente com referências gringas, identificar vídeos outliers e analisar horários dos concorrentes."
                >
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        @foreach (['anime', 'mangá', 'manhwa', 'música'] as $starter)
                            <button
                                type="button"
                                wire:click="quickSearch('{{ $starter }}')"
                                class="px-5 py-2.5 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] dark:hover:text-[#222527] transition-colors"
                            >
                                {{ ucfirst($starter) }}
                            </button>
                        @endforeach
                    </div>
                </x-ui.empty-state>

                @if ($recentNiches->isNotEmpty())
                    <x-ui.bento-card title="Pesquisas recentes em cache" subtitle="Carregamento instantâneo com 0 unidades de cota">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($recentNiches as $recent)
                                <button
                                    type="button"
                                    wire:click="selectRecentNiche({{ $recent->id }})"
                                    class="px-4 py-2 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] hover:bg-[#FFE171]/60 dark:hover:bg-[#2E3338] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] flex items-center gap-2 transition-colors"
                                >
                                    <span>{{ $recent->query_pt }}</span>
                                    <x-ui.badge variant="dark">{{ $recent->opportunity_score }}%</x-ui.badge>
                                </button>
                            @endforeach
                        </div>
                    </x-ui.bento-card>
                @endif
            @endif
        </div>

        <div class="lg:col-span-4 space-y-5">
            <x-ui.hero-metric-card
                title="Opportunity Score"
                :percentage="$activeNiche?->opportunity_score ?? 0"
                primary-label="Outliers"
                :primary-value="($activeNiche ? number_format($activeNiche->outlier_rate, 0) : '0').'%'"
                secondary-label="Gap Gringo"
                :secondary-value="($activeNiche?->market_gap_score ?? 0).'%'"
            />

            <x-ui.bento-card title="Média de Views (BR vs Gringo)" subtitle="Comparativo direto de demanda média">
                @php
                    $marketBars = [
                        ['label' => 'Brasil', 'count' => $activeNiche?->br_avg_views ?? 0, 'is_peak' => false],
                        ['label' => 'Gringo', 'count' => $activeNiche?->intl_avg_views ?? 0, 'is_peak' => true],
                    ];
                @endphp
                <div class="flex items-baseline justify-between mb-4">
                    <div class="text-3xl font-light tracking-tight text-[#222527] dark:text-[#F5F6F8]">
                        {{ $activeNiche ? number_format($activeNiche->intl_avg_views, 0, ',', '.') : '0' }}
                    </div>
                    <x-ui.badge variant="outlier">Média EN</x-ui.badge>
                </div>
                <x-ui.bar-chart :items="$marketBars" height="h-20" />
            </x-ui.bento-card>

            <x-ui.bento-card title="Participação no Snapshot" subtitle="Proporção de vídeos Gringo vs. Brasil">
                <x-ui.arc-chart
                    :percentage="$intlShare"
                    left-label="Gringo"
                    :left-value="(string) ($activeNiche?->intl_video_count ?? 0)"
                    right-label="Brasil"
                    :right-value="(string) ($activeNiche?->br_video_count ?? 0)"
                />
            </x-ui.bento-card>
        </div>
    </div>

    <x-ui.modal
        :show="$confirmingUnsaveNiche && $activeNiche !== null"
        title="Remover dos Nichos Salvos?"
        subtitle="Confirme antes de desfavoritar este nicho"
        close-action="cancelUnsaveNiche"
    >
        @if ($activeNiche)
            <div class="space-y-5">
                <div class="px-4 py-3 rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D] text-sm font-semibold text-[#222527] dark:text-[#F5F6F8]">
                    {{ ucfirst($activeNiche->query_pt) }}
                </div>

                <p class="text-xs leading-relaxed text-[#6B7280] dark:text-[#9CA3AF]">
                    Este nicho será <strong class="text-[#222527] dark:text-[#F5F6F8]">removido dos Nichos Salvos</strong>, os concorrentes vinculados ficarão sem esta tag e os <strong class="text-[#222527] dark:text-[#F5F6F8]">dados já salvos em cache serão apagados</strong> (será necessário gastar cota da API do YouTube para consultar novamente).
                </p>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        wire:click="cancelUnsaveNiche"
                        class="px-4 py-2.5 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-xs font-semibold text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        wire:click="confirmUnsaveNiche"
                        class="px-5 py-2.5 rounded-full bg-[#FF7162] text-white text-xs font-semibold hover:bg-[#F25C4C] transition-colors"
                    >
                        Sim, remover
                    </button>
                </div>
            </div>
        @endif
    </x-ui.modal>
</div>
