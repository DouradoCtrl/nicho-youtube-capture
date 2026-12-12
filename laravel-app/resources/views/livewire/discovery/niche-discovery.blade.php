@php
    $outlierRate = ($activeRun !== null && $activeRun->video_count > 0)
        ? (int) round(($activeRun->outlier_count / $activeRun->video_count) * 100)
        : 0;
    $newChannelRate = ($activeRun !== null && $activeRun->video_count > 0)
        ? (int) round(($activeRun->new_channel_count / $activeRun->video_count) * 100)
        : 0;
    $hasLocalFilters = $maxChannelAgeMonths !== null || $maxSubscribers !== null || $outliersOnly || $sortBy !== 'ratio';
    $formatLabels = [
        'long' => 'Longos (> 3 min)',
        'shorts' => 'Shorts (≤ 3 min)',
        'all' => 'Todos',
    ];
@endphp

<div class="space-y-6">
    @if (! $hasApiKey)
        <x-ui.alert variant="warning" title="Configuração pendente">
            A chave <code class="font-mono text-xs bg-[#FFE171]/60 dark:bg-[#FFE171]/20 px-2 py-0.5 rounded-full">YOUTUBE_API_KEY</code> ainda não está configurada no arquivo <code class="font-mono text-xs bg-[#FFE171]/60 dark:bg-[#FFE171]/20 px-2 py-0.5 rounded-full">laravel-app/.env</code>. Você pode navegar e filtrar normalmente os garimpos já salvos em cache.
        </x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error" title="Aviso da API">{{ $errorMessage }}</x-ui.alert>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-medium tracking-tight text-[#222527] dark:text-[#F5F6F8]">
                {{ $activePreset !== null ? $activePreset['label'] : 'Descobrir Nichos' }}
            </h1>
            <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] mt-1 flex flex-wrap items-center gap-2">
                @if ($activeRun)
                    <span>Mercado: <strong class="text-[#222527] dark:text-[#F5F6F8]">{{ $activeRun->market === 'BR' ? 'Brasil (BR)' : 'Gringo (US)' }}</strong></span>
                    <span>· {{ $activeRun->period_days }} dias</span>
                    <span>· {{ $formatLabels[$activeRun->video_format] ?? $activeRun->video_format }}</span>
                    @if ($activeRun->last_refreshed_at)
                        <span>· Atualizado em {{ $activeRun->last_refreshed_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} BRT</span>
                        @if ($fromCache)
                            <x-ui.badge>Cache local</x-ui.badge>
                        @endif
                    @endif
                @else
                    <span>Minere canais novos e vídeos outliers sem precisar digitar uma palavra-chave</span>
                @endif
            </p>
        </div>

        @if ($activeRun)
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    wire:click="refreshDiscovery"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_4px_14px_rgba(34,37,39,0.06)] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] dark:hover:text-[#222527] transition-colors disabled:opacity-50"
                    title="Atualizar snapshot (consome ~102 unidades de cota)"
                >
                    <x-ui.icon name="refresh" class="w-3.5 h-3.5" />
                    <span wire:loading.remove wire:target="refreshDiscovery">Atualizar</span>
                    <span wire:loading wire:target="refreshDiscovery">Atualizando...</span>
                </button>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">
            <x-ui.bento-card title="Radar de Garimpo" subtitle="Escolha mercado, estilo viral, período e formato — sem palavra-chave">
                <form wire:submit="discover" class="space-y-5">
                    <div>
                        <div class="text-[11px] font-medium text-[#9CA3AF] mb-2">Estilo Viral</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                            @foreach ($presets as $key => $preset)
                                @php
                                    $isSelected = $styleKey === $key;
                                @endphp
                                <button
                                    type="button"
                                    wire:click="$set('styleKey', '{{ $key }}')"
                                    class="text-left rounded-2xl p-3.5 border transition-all {{ $isSelected ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] border-[#222527] dark:border-[#FFE171] shadow-[0_6px_18px_rgba(34,37,39,0.16)]' : 'bg-[#F5F6F8] dark:bg-[#181A1D] text-[#222527] dark:text-[#F5F6F8] border-transparent dark:border-[#24272C] hover:border-[#D1D5DB] dark:hover:border-[#3A3E45]' }}"
                                >
                                    <div class="text-xs font-semibold leading-snug">{{ $preset['label'] }}</div>
                                    <div class="text-[11px] mt-1 leading-snug {{ $isSelected ? 'text-white/75 dark:text-[#222527]/75' : 'text-[#6B7280] dark:text-[#9CA3AF]' }}">
                                        {{ $preset['description'] }}
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-4 border-t border-[#F0F1F4] dark:border-[#1E2024] items-end">
                        <div class="sm:col-span-4">
                            <div class="text-[11px] font-medium text-[#9CA3AF] mb-1.5">Mercado</div>
                            <div class="grid grid-cols-2 gap-1.5 bg-[#F5F6F8] dark:bg-[#181A1D] border border-[#E5E7EB] dark:border-[#24272C] rounded-full p-1">
                                @foreach (['US' => 'Gringo (US)', 'BR' => 'Brasil (BR)'] as $mKey => $mLabel)
                                    <button
                                        type="button"
                                        wire:click="$set('market', '{{ $mKey }}')"
                                        class="px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $market === $mKey ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                                    >
                                        {{ $mLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="sm:col-span-3">
                            <label for="discoverPeriodDays" class="block text-[11px] font-medium text-[#9CA3AF] mb-1.5">Período</label>
                            <select
                                id="discoverPeriodDays"
                                wire:model="periodDays"
                                class="w-full rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2 text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                            >
                                <option value="7">Últimos 7 dias</option>
                                <option value="14">Últimos 14 dias</option>
                                <option value="30">Últimos 30 dias</option>
                            </select>
                        </div>

                        <div class="sm:col-span-3">
                            <label for="discoverVideoFormat" class="block text-[11px] font-medium text-[#9CA3AF] mb-1.5">Formato</label>
                            <select
                                id="discoverVideoFormat"
                                wire:model="videoFormat"
                                class="w-full rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2 text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                            >
                                <option value="long">Longos (&gt; 3 min)</option>
                                <option value="shorts">Shorts (≤ 3 min)</option>
                                <option value="all">Todos</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="w-full px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors disabled:opacity-50 shadow-[0_6px_18px_rgba(34,37,39,0.18)]"
                            >
                                <span wire:loading.remove wire:target="discover">Garimpar</span>
                                <span wire:loading wire:target="discover">Buscando...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </x-ui.bento-card>

            @if ($activeRun)
                <x-ui.bento-card title="Filtros Locais (0 cota)" subtitle="Filtre instantaneamente por idade do canal, tamanho e outliers sem gastar API">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-4">
                            <div>
                                <div class="text-[11px] font-medium text-[#9CA3AF] mb-1.5">Idade do canal</div>
                                <div class="inline-flex items-center gap-1 bg-[#F5F6F8] dark:bg-[#181A1D] border border-[#E5E7EB] dark:border-[#24272C] rounded-full p-1">
                                    @foreach ([['value' => null, 'label' => 'Qualquer'], ['value' => 6, 'label' => '< 6 meses'], ['value' => 12, 'label' => '< 1 ano']] as $ageOption)
                                        @php
                                            $ageArg = $ageOption['value'] === null ? 'null' : (string) $ageOption['value'];
                                            $ageSelected = $maxChannelAgeMonths === $ageOption['value'];
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="$set('maxChannelAgeMonths', {{ $ageArg }})"
                                            class="px-3 py-1 rounded-full text-[11px] font-semibold transition-colors {{ $ageSelected ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                                        >
                                            {{ $ageOption['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <div class="text-[11px] font-medium text-[#9CA3AF] mb-1.5">Máx. inscritos</div>
                                <div class="inline-flex items-center gap-1 bg-[#F5F6F8] dark:bg-[#181A1D] border border-[#E5E7EB] dark:border-[#24272C] rounded-full p-1">
                                    @foreach ([['value' => null, 'label' => 'Qualquer'], ['value' => 10000, 'label' => '< 10k'], ['value' => 50000, 'label' => '< 50k'], ['value' => 100000, 'label' => '< 100k']] as $subOption)
                                        @php
                                            $subArg = $subOption['value'] === null ? 'null' : (string) $subOption['value'];
                                            $subSelected = $maxSubscribers === $subOption['value'];
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="$set('maxSubscribers', {{ $subArg }})"
                                            class="px-3 py-1 rounded-full text-[11px] font-semibold transition-colors {{ $subSelected ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                                        >
                                            {{ $subOption['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[#F0F1F4] dark:border-[#1E2024]">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <x-ui.toggle-badge
                                    model="outliersOnly"
                                    label="Apenas Outliers (≥ 2x)"
                                    :live="true"
                                />

                                <select
                                    wire:model.live="sortBy"
                                    aria-label="Ordenar resultados"
                                    class="rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-1.5 text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] focus:outline-none"
                                >
                                    <option value="ratio">Maior Ratio (Views/Insc.)</option>
                                    <option value="views">Mais Views</option>
                                    <option value="newest_channel">Canal Mais Novo</option>
                                </select>
                            </div>

                            <div class="flex items-center gap-3 text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                                <span>
                                    <strong class="text-[#222527] dark:text-[#F5F6F8]">{{ $videos->count() }}</strong> de {{ $activeRun->video_count }} vídeos
                                </span>
                                @if ($hasLocalFilters)
                                    <button
                                        type="button"
                                        wire:click="resetLocalFilters"
                                        class="text-[#FF7162] hover:underline font-semibold"
                                    >
                                        Limpar filtros
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </x-ui.bento-card>

                @if ($videos->isEmpty())
                    <x-ui.empty-state
                        title="Nenhum vídeo neste filtro local"
                        description="Nenhum vídeo do garimpo atual atende à combinação de idade do canal, limite de inscritos e outliers."
                    >
                        <button
                            type="button"
                            wire:click="resetLocalFilters"
                            class="px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors"
                        >
                            Limpar filtros
                        </button>
                    </x-ui.empty-state>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($videos as $video)
                            <x-features.niches.video-card
                                :video="$video"
                                :investigate-url="$investigateUrls[$video->id] ?? null"
                            />
                        @endforeach
                    </div>
                @endif
            @else
                <x-ui.empty-state
                    title="Minere nichos orgânicos sem palavra-chave"
                    description="Selecione o estilo viral e o mercado acima (US ou BR) e clique em Garimpar para encontrar canais novos e vídeos outliers em ascensão."
                >
                    <button
                        type="button"
                        wire:click="discover"
                        wire:loading.attr="disabled"
                        class="px-6 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors shadow-[0_6px_18px_rgba(34,37,39,0.18)]"
                    >
                        Garimpar agora
                    </button>
                </x-ui.empty-state>
            @endif
        </div>

        <div class="lg:col-span-4 space-y-5">
            <x-ui.hero-metric-card
                title="Taxa de Outliers"
                :percentage="$outlierRate"
                primary-label="Canais Novos"
                :primary-value="(string) ($activeRun?->new_channel_count ?? 0)"
                secondary-label="Top Ratio"
                :secondary-value="($activeRun ? number_format($activeRun->top_multiplier, 1, ',', '.') : '0,0').'x'"
            />

            <x-ui.bento-card title="Resumo do Garimpo" subtitle="Indicadores do snapshot salvo no SQLite">
                <div class="grid grid-cols-2 gap-4">
                    <x-ui.kpi-stat
                        :value="(string) ($activeRun?->video_count ?? 0)"
                        label="Vídeos"
                        sublabel="No snapshot"
                    />
                    <x-ui.kpi-stat
                        :value="(string) ($activeRun?->new_channel_count ?? 0)"
                        label="Canais Novos"
                        :sublabel="$newChannelRate.'% com < 12m'"
                        trend="up"
                    />
                    <x-ui.kpi-stat
                        :value="(string) ($activeRun?->outlier_count ?? 0)"
                        label="Outliers"
                        sublabel="Ratio ≥ 2,0x"
                        trend="up"
                    />
                    <x-ui.kpi-stat
                        :value="$activeRun ? number_format($activeRun->top_multiplier, 1, ',', '.') : '0,0'"
                        suffix="x"
                        label="Maior Ratio"
                        sublabel="Melhor destaque"
                        trend="up"
                    />
                </div>
            </x-ui.bento-card>

            @if ($recentRuns->isNotEmpty())
                <x-ui.bento-card title="Garimpos Salvos" subtitle="Carregamento instantâneo com 0 cota">
                    <div class="space-y-2">
                        @foreach ($recentRuns as $recent)
                            @php
                                $recentPresetLabel = $presets[$recent->style_key]['label'] ?? $recent->style_key;
                                $isCurrent = $activeRun !== null && $activeRun->id === $recent->id;
                            @endphp
                            <button
                                type="button"
                                wire:click="selectRun({{ $recent->id }})"
                                class="w-full text-left flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl transition-colors {{ $isCurrent ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'bg-[#F5F6F8] dark:bg-[#181A1D] text-[#222527] dark:text-[#F5F6F8] hover:bg-[#FFE171]/40 dark:hover:bg-[#24272C]' }}"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold truncate">{{ $recentPresetLabel }}</div>
                                    <div class="text-[10px] {{ $isCurrent ? 'text-white/75 dark:text-[#222527]/75' : 'text-[#6B7280] dark:text-[#9CA3AF]' }}">
                                        {{ $recent->market }} · {{ $recent->period_days }}d · {{ $recent->video_format === 'long' ? 'Longos' : ($recent->video_format === 'shorts' ? 'Shorts' : 'Todos') }}
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full shrink-0 {{ $isCurrent ? 'bg-white/15 dark:bg-[#222527]/15 text-white dark:text-[#222527]' : 'bg-white dark:bg-[#111214] text-[#222527] dark:text-[#FFE171]' }}">
                                    {{ $recent->outlier_count }} outliers
                                </span>
                            </button>
                        @endforeach
                    </div>
                </x-ui.bento-card>
            @endif
        </div>
    </div>
</div>
