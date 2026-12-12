<?php

namespace App\Livewire\Niches;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Services\Niches\NicheSearchService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class SavedNiches extends Component
{
    /** @var array<int, string> */
    public array $notesByNiche = [];

    public ?string $errorMessage = null;

    public ?int $confirmingDeleteNicheId = null;

    public string $confirmingDeleteNicheTitle = '';

    public function mount(NicheSearchService $nicheSearchService): void
    {
        foreach ($nicheSearchService->getSavedNiches() as $niche) {
            $this->notesByNiche[$niche->id] = (string) ($niche->notes ?? '');
        }
    }

    public function saveNotes(int $nicheId, NicheSearchService $nicheSearchService): void
    {
        $niche = $nicheSearchService->findNiche($nicheId);
        if ($niche === null) {
            return;
        }

        $nicheSearchService->updateNotes($niche, $this->notesByNiche[$nicheId] ?? null);
        $this->dispatch('toast', message: 'Anotações salvas.');
    }

    public function refreshNiche(int $nicheId, NicheSearchService $nicheSearchService): void
    {
        $niche = $nicheSearchService->findNiche($nicheId);
        if ($niche === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $nicheSearchService->refreshNiche($niche);
            $this->dispatch('toast', message: "Nicho \"{$niche->query_pt}\" atualizado com sucesso.");
            $this->dispatch('quota-updated');
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function requestDeleteNiche(int $nicheId, NicheSearchService $nicheSearchService): void
    {
        $niche = $nicheSearchService->findNiche($nicheId);
        if ($niche === null) {
            return;
        }

        $this->confirmingDeleteNicheId = $niche->id;
        $this->confirmingDeleteNicheTitle = ucfirst($niche->query_pt);
    }

    public function cancelDeleteNiche(): void
    {
        $this->confirmingDeleteNicheId = null;
        $this->confirmingDeleteNicheTitle = '';
    }

    public function confirmDeleteNiche(NicheSearchService $nicheSearchService): void
    {
        if ($this->confirmingDeleteNicheId === null) {
            return;
        }

        $niche = $nicheSearchService->findNiche($this->confirmingDeleteNicheId);
        if ($niche !== null) {
            $nicheSearchService->deleteNiche($niche);
            unset($this->notesByNiche[$niche->id]);
            $this->dispatch('toast', message: 'Nicho removido.');
        }

        $this->cancelDeleteNiche();
    }

    public function deleteNiche(int $nicheId, NicheSearchService $nicheSearchService): void
    {
        $niche = $nicheSearchService->findNiche($nicheId);
        if ($niche === null) {
            return;
        }

        $nicheSearchService->deleteNiche($niche);
        unset($this->notesByNiche[$nicheId]);
        $this->dispatch('toast', message: 'Nicho removido.');
    }

    public function render(NicheSearchService $nicheSearchService): View
    {
        return view('livewire.niches.saved-niches', [
            'niches' => $nicheSearchService->getSavedNiches(),
        ]);
    }
}
