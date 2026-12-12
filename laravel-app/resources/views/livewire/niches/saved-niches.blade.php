<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-medium tracking-tight text-[#222527] dark:text-[#F5F6F8]">Nichos Salvos</h1>
            <p class="text-xs text-[#6B7280] dark:text-[#9CA3AF] mt-1">Seus nichos monitorados em cache local (SQLite)</p>
        </div>
        <a href="{{ route('dashboard') }}" class="px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D] transition-colors shadow-[0_6px_18px_rgba(34,37,39,0.16)]">
            + Nova Pesquisa
        </a>
    </div>

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    @if ($niches->isEmpty())
        <x-ui.empty-state
            title="Nenhum nicho salvo ainda"
            description="Pesquise um nicho no Explorer e clique em Salvar Nicho para acompanhar seus resultados sem gastar cota novamente."
        >
            <a href="{{ route('dashboard') }}" class="inline-flex px-5 py-2.5 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] text-xs font-semibold">
                Explorar Nichos
            </a>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($niches as $niche)
                <x-ui.bento-card padding="p-6" class="flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('niches.show', $niche) }}" class="text-lg font-semibold text-[#222527] dark:text-[#F5F6F8] hover:underline">
                                    {{ ucfirst($niche->query_pt) }}
                                </a>
                                <p class="text-xs text-[#9CA3AF] dark:text-[#6B7280] mt-0.5">
                                    EN: {{ $niche->query_en ?? '—' }} · {{ $niche->period_days }}d · {{ $niche->video_format }}
                                </p>
                            </div>
                            <x-ui.badge variant="outlier">{{ $niche->opportunity_score }}%</x-ui.badge>
                        </div>

                        <div class="grid grid-cols-3 gap-2 my-4 py-3.5 border-y border-[#F0F1F4] dark:border-[#1E2024] text-center">
                            <div>
                                <div class="text-base font-semibold text-[#222527] dark:text-[#F5F6F8]">{{ number_format($niche->outlier_rate, 0) }}%</div>
                                <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">Outliers</div>
                            </div>
                            <div>
                                <div class="text-base font-semibold text-[#222527] dark:text-[#F5F6F8]">{{ number_format($niche->avg_multiplier, 1, ',', '.') }}x</div>
                                <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">Ratio médio</div>
                            </div>
                            <div>
                                <div class="text-base font-semibold text-[#222527] dark:text-[#F5F6F8]">{{ $niche->br_video_count }} / {{ $niche->intl_video_count }}</div>
                                <div class="text-[11px] text-[#9CA3AF] dark:text-[#6B7280]">BR / EN</div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <textarea
                                wire:model="notesByNiche.{{ $niche->id }}"
                                rows="2"
                                placeholder="Anotações sobre sub-nicho, ângulo ou formato..."
                                class="w-full rounded-2xl border border-[#E5E7EB] dark:border-[#24272C] bg-[#F5F6F8] dark:bg-[#181A1D] px-3.5 py-2.5 text-xs text-[#222527] dark:text-[#F5F6F8] placeholder:text-[#9CA3AF] dark:placeholder:text-[#6B7280] focus:bg-white dark:focus:bg-[#08090A] focus:border-[#222527] dark:focus:border-[#FFE171] focus:outline-none"
                            ></textarea>
                            <button
                                type="button"
                                wire:click="saveNotes({{ $niche->id }})"
                                class="text-xs font-semibold text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-[#FFE171]"
                            >
                                Salvar anotação
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-[#F0F1F4] dark:border-[#1E2024] text-xs">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('niches.show', $niche) }}" class="px-4 py-2 rounded-full bg-[#222527] dark:bg-[#FFE171] text-white dark:text-[#222527] font-semibold hover:bg-[#373B3E] dark:hover:bg-[#FFD84D]">
                                Abrir
                            </a>
                            <button
                                type="button"
                                wire:click="refreshNiche({{ $niche->id }})"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-[#222527] dark:text-[#F5F6F8] font-semibold hover:bg-[#FFE171] dark:hover:bg-[#FFE171] dark:hover:text-[#222527]"
                            >
                                <x-ui.icon name="refresh" class="w-3.5 h-3.5" />
                                <span>Atualizar</span>
                            </button>
                        </div>
                        <button
                            type="button"
                            wire:click="requestDeleteNiche({{ $niche->id }})"
                            aria-label="Excluir nicho {{ $niche->query_pt }}"
                            title="Excluir nicho"
                            class="w-8 h-8 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-[#9CA3AF] hover:text-[#FF7162] hover:bg-[#FFF1F0] dark:hover:bg-[#2E1919] flex items-center justify-center transition-colors cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16m-10 4v6m4-6v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3" />
                            </svg>
                        </button>
                    </div>
                </x-ui.bento-card>
            @endforeach
        </div>
    @endif

    <x-ui.modal
        :show="$confirmingDeleteNicheId !== null"
        title="Excluir Nicho?"
        subtitle="Confirme antes de remover este nicho salvo"
        close-action="cancelDeleteNiche"
    >
        <div class="space-y-5">
            <div class="px-4 py-3 rounded-2xl bg-[#F5F6F8] dark:bg-[#181A1D] text-sm font-semibold text-[#222527] dark:text-[#F5F6F8]">
                {{ $confirmingDeleteNicheTitle }}
            </div>

            <p class="text-xs leading-relaxed text-[#6B7280] dark:text-[#9CA3AF]">
                Os concorrentes vinculados continuarão salvos, mas ficarão <strong class="text-[#222527] dark:text-[#F5F6F8]">sem este nicho associado</strong>. Os dados salvos deste nicho serão apagados e, para consultá-lo novamente, será necessário gastar <strong class="text-[#222527] dark:text-[#F5F6F8]">cota da API do YouTube</strong>.
            </p>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    wire:click="cancelDeleteNiche"
                    class="px-4 py-2.5 rounded-full bg-[#F5F6F8] dark:bg-[#181A1D] text-xs font-semibold text-[#6B7280] dark:text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white cursor-pointer"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    wire:click="confirmDeleteNiche"
                    class="px-5 py-2.5 rounded-full bg-[#FF7162] text-white text-xs font-semibold hover:bg-[#F25C4C] transition-colors cursor-pointer"
                >
                    Sim, excluir
                </button>
            </div>
        </div>
    </x-ui.modal>
</div>
