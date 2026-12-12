<?php

namespace App\Livewire\Competitors;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Models\Channel;
use App\Services\Competitors\CompetitorAnalysisService;
use App\Services\Competitors\CompetitorRankingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CompetitorXray extends Component
{
    public int $channelId;

    public string $notes = '';

    public bool $fromCache = true;

    public bool $confirmingRemove = false;

    public ?string $errorMessage = null;

    public function mount(Channel $channel, CompetitorAnalysisService $competitorService): void
    {
        $this->channelId = $channel->id;
        $this->notes = (string) ($channel->notes ?? '');

        if ($channel->last_xray_at === null) {
            try {
                $result = $competitorService->getOrFetchXray($channel, forceRefresh: false);
                $this->fromCache = $result['from_cache'];
                if (! $result['from_cache']) {
                    $this->dispatch('quota-updated');
                }
            } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
                $this->errorMessage = $exception->getMessage();
            }
        }
    }

    public function refreshXray(CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($this->channelId);
        if ($channel === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $competitorService->getOrFetchXray($channel, forceRefresh: true);
            $this->fromCache = false;
            $this->dispatch('toast', message: 'Raio-X atualizado com os uploads mais recentes.');
            $this->dispatch('quota-updated');
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function toggleFavorite(CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($this->channelId);
        if ($channel === null) {
            return;
        }

        if ($channel->is_favorite) {
            $this->confirmingRemove = true;

            return;
        }

        $competitorService->toggleFavorite($channel);
        $this->dispatch('toast', message: 'Canal adicionado aos favoritos.');
    }

    public function cancelRemoveFavorite(): void
    {
        $this->confirmingRemove = false;
    }

    public function confirmRemoveFavorite(CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($this->channelId);
        if ($channel !== null && $channel->is_favorite) {
            $competitorService->removeFromFavorites($channel);
            $this->notes = '';
            $this->dispatch('toast', message: 'Concorrente removido dos favoritos.');
        }

        $this->confirmingRemove = false;
        $this->redirectRoute('competitors.index');
    }

    public function saveNotes(CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($this->channelId);
        if ($channel === null) {
            return;
        }

        $competitorService->updateNotes($channel, $this->notes);
        $this->dispatch('toast', message: 'Anotações do concorrente salvas.');
    }

    #[On('ranking-updated')]
    public function refreshRankingSummary(): void
    {
        // Triggers Livewire re-render so the right-column Posição no Ranking card updates immediately.
    }

    public function render(
        CompetitorAnalysisService $competitorService,
        CompetitorRankingService $rankingService,
    ): View {
        $channel = $competitorService->findChannel($this->channelId);
        abort_if($channel === null, 404);

        $analytics = $competitorService->getCachedAnalytics($channel);
        $rankSummary = $rankingService->getChannelRankSummary($channel);

        return view('livewire.competitors.competitor-xray', [
            'channel' => $channel,
            'rankSummary' => $rankSummary,
            ...$analytics,
        ]);
    }
}
