<div
    class="space-y-6"
    x-data
    x-on:keydown.window.prevent.ctrl.k="$wire.openSearchModal()"
    x-on:keydown.window.prevent.meta.k="$wire.openSearchModal()"
>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-medium tracking-tight text-[#222527] dark:text-[#F5F6F8]">Concorrentes Favoritos</h1>
            <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] mt-1">Organize canais por nicho e acompanhe horários de postagem</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($savedNiches->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5 bg-white/90 dark:bg-[#111214] border border-white dark:border-[#1E2024] rounded-full p-1.5 shadow-[0_4px_14px_rgba(34,37,39,0.04)]">
                    <button
                        type="button"
                        wire:click="filterByNiche(null)"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer {{ $selectedNicheId === null ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                    >
                        Todos
                    </button>
                    @foreach ($savedNiches as $niche)
                        <button
                            type="button"
                            wire:click="filterByNiche({{ $niche->id }})"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer {{ $selectedNicheId === $niche->id ? 'bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527]' : 'text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white' }}"
                        >
                            {{ $niche->query_pt }}
                        </button>
                    @endforeach
                </div>
            @endif

            <button
                type="button"
                wire:click="openSearchModal"
                aria-label="Pesquisar canal"
                title="Pesquisar e adicionar canal (Ctrl+K)"
                class="w-10 h-10 rounded-full bg-white/95 dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_4px_14px_rgba(34,37,39,0.06)] text-[#222527] dark:text-[#FFE171] hover:bg-[#FFE171] dark:hover:bg-[#FFE171] dark:hover:text-[#222527] flex items-center justify-center transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                </svg>
            </button>
        </div>
    </div>

    @if ($channels->isEmpty())
        <x-ui.empty-state
            title="Nenhum concorrente favorito ainda"
            description="Clique na lupa no canto superior direito (ou pressione Ctrl+K) para pesquisar e salvar um canal específico."
        >
            <button
                type="button"
                wire:click="openSearchModal"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                </svg>
                <span>Pesquisar Canal</span>
            </button>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($channels as $channel)
                <x-features.competitors.channel-card :channel="$channel" />
            @endforeach
        </div>
    @endif

    <x-ui.command-search :show="$showSearchModal" close-action="closeSearchModal">
        <form wire:submit="searchChannels" class="p-4 sm:p-5">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-[#9CA3AF] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                </svg>

                <input
                    type="text"
                    wire:model="searchQuery"
                    placeholder="Buscar canal por @handle, handle sem @, URL ou nome..."
                    class="flex-1 bg-transparent text-base text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] dark:placeholder:text-[#6B7280] focus:outline-none"
                />

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors disabled:opacity-50 shrink-0 cursor-pointer"
                >
                    <span wire:loading.remove wire:target="searchChannels">Buscar</span>
                    <span wire:loading wire:target="searchChannels">Buscando...</span>
                </button>

                <button
                    type="button"
                    wire:click="closeSearchModal"
                    aria-label="Fechar busca"
                    class="w-8 h-8 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white flex items-center justify-center shrink-0 cursor-pointer"
                >
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </div>

            @error('searchQuery')
                <p class="text-xs text-[#FF7162] mt-2 pl-8">{{ $message }}</p>
            @enderror

            @if ($searchError)
                <div class="mt-3">
                    <x-ui.alert variant="error" title="Aviso da API">{{ $searchError }}</x-ui.alert>
                </div>
            @endif
        </form>

        @if ($savedNiches->isNotEmpty() && $searchResults !== [])
            <div class="px-5 py-3 border-t border-[#F0F1F4] dark:border-[#1E2024] flex flex-wrap items-center gap-2 bg-[#FAFAFB] dark:bg-[#0D0E10]">
                <span class="text-[11px] font-medium text-[#9CA3AF]">Atribuir nichos ao salvar:</span>
                @foreach ($savedNiches as $niche)
                    <x-ui.toggle-badge
                        :value="$niche->id"
                        model="searchTargetNicheIds"
                        :label="$niche->query_pt"
                    />
                @endforeach
            </div>
        @endif

        @if ($hasSearched && $searchError === null)
            <div class="px-5 py-4 border-t border-[#F0F1F4] dark:border-[#1E2024] max-h-[50vh] overflow-y-auto">
                @if ($searchResults === [])
                    <p class="text-sm text-[#6B7280] dark:text-[#9CA3AF] text-center py-6">
                        Nenhum canal encontrado para "{{ $searchQuery }}".
                    </p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($searchResults as $result)
                            <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D] border border-transparent dark:border-[#24272C]">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($result['thumbnail_url'])
                                        <img src="{{ $result['thumbnail_url'] }}" alt="{{ $result['title'] }}" class="w-11 h-11 rounded-full object-cover shrink-0 ring-2 ring-white dark:ring-[#1E2024]" loading="lazy" />
                                    @else
                                        <div class="w-11 h-11 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-sm font-semibold flex items-center justify-center shrink-0">
                                            {{ mb_strtoupper(mb_substr($result['title'], 0, 1)) }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] truncate">{{ $result['title'] }}</div>
                                        <div class="text-[11px] text-[#6B7280] dark:text-[#9CA3AF] truncate">
                                            {{ $result['custom_url'] ?? $result['youtube_channel_id'] }}
                                            · {{ $result['subscriber_count'] !== null ? number_format((int) $result['subscriber_count'], 0, ',', '.').' inscritos' : 'Inscritos ocultos' }}
                                            · {{ number_format((int) $result['video_count'], 0, ',', '.') }} vídeos
                                        </div>
                                    </div>
                                </div>

                                @if ($result['already_saved'])
                                    <x-ui.badge variant="outlier" class="shrink-0">Já salvo</x-ui.badge>
                                @else
                                    <button
                                        type="button"
                                        wire:click="saveSearchedChannel('{{ $result['youtube_channel_id'] }}')"
                                        class="px-4 py-2 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors shrink-0 cursor-pointer"
                                    >
                                        Salvar
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="px-5 py-3 border-t border-[#F0F1F4] dark:border-[#1E2024] flex items-center justify-between text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">
                <span>Dica: digite o @handle ou cole a URL do canal para gastar apenas 1 unidade de cota</span>
                <span>ESC para fechar</span>
            </div>
        @endif
    </x-ui.command-search>

    <x-ui.modal
        :show="$editingChannelId !== null"
        title="Configurar Concorrente"
        subtitle="Mova este canal entre categorias de nicho ou atualize suas anotações"
        close-action="closeEditModal"
    >
        <form wire:submit="saveChannelConfiguration" class="space-y-5">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D]">
                @if ($editingChannelAvatar)
                    <img src="{{ $editingChannelAvatar }}" alt="{{ $editingChannelTitle }}" class="w-10 h-10 rounded-full object-cover shrink-0" />
                @else
                    <div class="w-10 h-10 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-sm font-semibold flex items-center justify-center shrink-0">
                        {{ mb_strtoupper(mb_substr($editingChannelTitle, 0, 1)) }}
                    </div>
                @endif
                <div class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] truncate">{{ $editingChannelTitle }}</div>
            </div>

            <div>
                <div class="text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] mb-2">Categorias de Nicho</div>
                @if ($savedNiches->isEmpty())
                    <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF]">
                        Você ainda não tem nichos salvos.
                        <a href="{{ route('dashboard') }}" class="underline font-semibold text-[#222527] dark:text-[#FFE171]">Explorar e salvar um nicho</a>
                    </p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach ($savedNiches as $niche)
                            <x-ui.toggle-badge
                                :value="$niche->id"
                                model="editingNicheIds"
                                :label="$niche->query_pt"
                            />
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <label for="editingNotes" class="block text-xs font-semibold text-[#222527] dark:text-[#F5F6F8] mb-2">Anotações</label>
                <textarea
                    id="editingNotes"
                    wire:model="editingNotes"
                    rows="3"
                    placeholder="Observações sobre formato, estilo de título ou frequência..."
                    class="w-full rounded-2xl border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-3.5 py-2.5 text-xs text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] dark:placeholder:text-[#6B7280] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    wire:click="closeEditModal"
                    class="px-4 py-2.5 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-xs font-semibold text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white cursor-pointer"
                >
                    Cancelar
                </button>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] cursor-pointer"
                >
                    Salvar alterações
                </button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal
        :show="$confirmingRemoveChannelId !== null"
        title="Remover dos Favoritos?"
        subtitle="Esta ação limpará os dados locais deste concorrente"
        close-action="cancelRemoveFavorite"
    >
        <div class="space-y-5">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D]">
                @if ($confirmingRemoveChannelAvatar)
                    <img src="{{ $confirmingRemoveChannelAvatar }}" alt="{{ $confirmingRemoveChannelTitle }}" class="w-10 h-10 rounded-full object-cover shrink-0" />
                @else
                    <div class="w-10 h-10 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-sm font-semibold flex items-center justify-center shrink-0">
                        {{ mb_strtoupper(mb_substr($confirmingRemoveChannelTitle, 0, 1)) }}
                    </div>
                @endif
                <div class="text-sm font-semibold text-[#222527] dark:text-[#F5F6F8] truncate">{{ $confirmingRemoveChannelTitle }}</div>
            </div>

            <p class="text-xs leading-relaxed text-[#6B7280] dark:text-[#9CA3AF]">
                Ao remover este canal dos favoritos, você vai perder o <strong class="text-[#222527] dark:text-[#F5F6F8]">Raio-X salvo</strong>, as <strong class="text-[#222527] dark:text-[#F5F6F8]">anotações</strong> e todas as <strong class="text-[#222527] dark:text-[#F5F6F8]">categorias de nicho associadas</strong>. Deseja continuar?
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

    <livewire:competitors.similar-ranking-modal />
</div>
