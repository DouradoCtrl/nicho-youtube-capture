<div>
    <x-ui.modal
        :show="$show && $channel !== null"
        :title="$channel ? 'Ranking de Similares · '.$channel->title : 'Ranking de Similares'"
        subtitle="Compare canais que produzem o mesmo estilo de conteúdo em Global, US e BR (salvo no SQLite)"
        close-action="close"
        max-width="max-w-4xl"
    >
        @if ($channel)
            <div class="space-y-5">
                @if ($errorMessage)
                    <x-ui.alert variant="error" title="Aviso da API">{{ $errorMessage }}</x-ui.alert>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex items-center gap-1 bg-[#F5F6F8] dark:bg-[#181A1D] rounded-full p-1">
                        @foreach (['GLOBAL' => 'Global', 'US' => 'US', 'BR' => 'BR'] as $marketKey => $marketLabel)
                            @php
                                $marketCount = $summary['markets'][$marketKey]['total'] ?? 0;
                                $isActive = $activeMarket === $marketKey;
                            @endphp
                            <button
                                type="button"
                                wire:click="switchMarket('{{ $marketKey }}')"
                                class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors flex items-center gap-1.5 cursor-pointer {{ $isActive ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                            >
                                <span>{{ $marketLabel }}</span>
                                @if ($activeRanking)
                                    <span class="text-[10px] opacity-80">({{ $marketCount }})</span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    @if ($activeRanking)
                        <div class="flex flex-wrap items-center gap-2">
                            <select
                                wire:model.live="sortBy"
                                class="rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-3.5 py-1.5 text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] focus:outline-none"
                            >
                                <option value="avg_views">Ordenar: Média Views/Vídeo</option>
                                <option value="subscribers">Ordenar: Inscritos</option>
                                <option value="potential">Ordenar: Potencial</option>
                            </select>

                            @if (in_array($activeMarket, ['US', 'BR'], true))
                                <button
                                    type="button"
                                    wire:click="enrichActiveMarket"
                                    wire:loading.attr="disabled"
                                    class="px-3.5 py-1.5 rounded-full bg-[#FFE171]/25 dark:bg-[#FFE171]/15 border border-[#FFE171]/50 text-xs font-semibold text-[#222527] dark:text-[#FFE171] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] dark:hover:text-[#222527] transition-colors cursor-pointer"
                                    title="Ampliar busca especificamente para {{ $activeMarket }} (+101 unidades)"
                                >
                                    <span wire:loading.remove wire:target="enrichActiveMarket">+ Buscar mais em {{ $activeMarket }}</span>
                                    <span wire:loading wire:target="enrichActiveMarket">Buscando...</span>
                                </button>
                            @endif

                            <button
                                type="button"
                                wire:click="consultMarket"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] dark:hover:text-[#222527] transition-colors cursor-pointer"
                                title="Atualizar esta aba (~101 unidades de cota)"
                            >
                                <x-ui.icon name="refresh" class="w-3.5 h-3.5" />
                                <span wire:loading.remove wire:target="consultMarket">Atualizar</span>
                                <span wire:loading wire:target="consultMarket">Atualizando...</span>
                            </button>
                        </div>
                    @endif
                </div>

                <form wire:submit="consultMarket" class="flex flex-wrap items-center gap-2.5">
                    <input
                        type="text"
                        wire:model="query"
                        placeholder="Tema / estilo de conteúdo para comparar canais..."
                        class="flex-1 min-w-[220px] rounded-full border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-4 py-2 text-xs text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                    />
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="px-5 py-2 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors disabled:opacity-50 cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="consultMarket">
                            {{ $activeRanking ? 'Refinar Busca Global' : 'Consultar Ranking Global' }}
                        </span>
                        <span wire:loading wire:target="consultMarket">Consultando...</span>
                    </button>
                </form>

                @error('query')
                    <p class="text-xs text-[#FF7162] pl-2">{{ $message }}</p>
                @enderror

                @if ($activeRanking)
                    <div class="flex items-center justify-between text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">
                        <span>Termo salvo: <strong class="text-[#222527] dark:text-[#F5F6F8]">{{ $activeRanking->query_used }}</strong></span>
                        <span>Busca única no SQLite · {{ $activeRanking->last_refreshed_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} BRT (0 cota ao trocar aba)</span>
                    </div>

                    @if ($entries === [])
                        <div class="rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D] p-8 text-center space-y-3">
                            <p class="text-sm font-medium text-[#222527] dark:text-[#F5F6F8]">
                                Nenhum canal com país <strong>{{ $activeMarket }}</strong> encontrado neste snapshot Global.
                            </p>
                            <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                                Você pode ampliar a busca focando especificamente em <strong>{{ $activeMarket }}</strong> (+101 unidades) sem perder os canais já salvos.
                            </p>
                            @if (in_array($activeMarket, ['US', 'BR'], true))
                                <button
                                    type="button"
                                    wire:click="enrichActiveMarket"
                                    wire:loading.attr="disabled"
                                    class="px-5 py-2 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors cursor-pointer"
                                >
                                    <span wire:loading.remove wire:target="enrichActiveMarket">+ Buscar mais em {{ $activeMarket }}</span>
                                    <span wire:loading wire:target="enrichActiveMarket">Buscando...</span>
                                </button>
                            @endif
                        </div>
                    @else
                    <div class="space-y-2">
                        @foreach ($entries as $row)
                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 p-3.5 rounded-2xl border transition-colors {{ $row['is_base_channel'] ? 'bg-[#FFFBEA] dark:bg-[#1E1C13] border-[#FFE171] dark:border-[#FFE171]/60' : 'bg-[#F5F6F8] dark:bg-[#181A1D] border-transparent dark:border-[#24272C]' }}">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <span class="w-8 text-center text-sm font-semibold shrink-0 {{ $row['rank'] <= 3 ? 'text-[#222527] dark:text-[#FFE171]' : 'text-[#9CA3AF]' }}">
                                        #{{ $row['rank'] }}
                                    </span>

                                    @if ($row['thumbnail_url'])
                                        <img src="{{ $row['thumbnail_url'] }}" alt="{{ $row['title'] }}" class="w-10 h-10 rounded-full object-cover shrink-0 ring-2 ring-white dark:ring-[#1E2024]" loading="lazy" />
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold flex items-center justify-center shrink-0">
                                            {{ mb_strtoupper(mb_substr($row['title'], 0, 1)) }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] truncate">{{ $row['title'] }}</span>
                                            @if ($row['is_base_channel'])
                                                <x-ui.badge variant="outlier">Este canal</x-ui.badge>
                                            @endif
                                            @if ($row['country'])
                                                <x-ui.badge>{{ $row['country'] }}</x-ui.badge>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-[#6B7280] dark:text-[#9CA3AF] truncate">
                                            {{ number_format($row['avg_views_per_video'], 0, ',', '.') }} views/vídeo
                                            · {{ $row['subscriber_count'] !== null ? number_format($row['subscriber_count'], 0, ',', '.').' inscritos' : 'Inscritos ocultos' }}
                                            · Potencial: {{ $row['potential_ratio'] !== null ? number_format($row['potential_ratio'], 2, ',', '.').'x' : 'N/A' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if (! $row['is_base_channel'])
                                        @if ($row['already_saved'])
                                            <x-ui.badge variant="outlier">Já salvo</x-ui.badge>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="saveRankedChannel({{ $row['id'] }})"
                                                class="px-3.5 py-1.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors cursor-pointer"
                                            >
                                                + Salvar
                                            </button>
                                        @endif

                                        <button
                                            type="button"
                                            wire:click="openXrayForEntry({{ $row['id'] }})"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-white dark:bg-[#111214] border border-[#E5E7EB] dark:border-[#24272C] text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] hover:border-[#222527] dark:hover:border-[#FFE171] transition-colors cursor-pointer"
                                        >
                                            <span>Raio-X</span>
                                            <x-ui.icon name="arrow-right" class="w-3 h-3" />
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @endif
                @else
                    <div class="rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D] p-8 text-center space-y-3">
                        <p class="text-sm font-medium text-[#222527] dark:text-[#F5F6F8]">
                            Ranking ainda não foi consultado
                        </p>
                        <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] max-w-md mx-auto">
                            Ajuste o termo acima se desejar e clique em <strong>Consultar Ranking Global</strong> (~101 unidades de cota). Essa busca única já alimenta automaticamente as abas <strong>Global</strong>, <strong>US</strong> e <strong>BR</strong> no SQLite com 0 cota extra.
                        </p>
                    </div>
                @endif
            </div>
        @endif
    </x-ui.modal>
</div>
