<?php

namespace App\Livewire\Competitors;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Models\CompetitorRanking;
use App\Services\Competitors\CompetitorAnalysisService;
use App\Services\Competitors\CompetitorRankingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class SimilarRankingModal extends Component
{
    public bool $show = false;

    public ?int $channelId = null;

    public string $activeMarket = CompetitorRanking::MARKET_GLOBAL;

    public string $query = '';

    public string $sortBy = 'avg_views';

    public ?string $errorMessage = null;

    #[On('open-similar-ranking')]
    public function open(
        int $channelId,
        ?string $initialMarket = null,
        ?CompetitorAnalysisService $competitorService = null,
        ?CompetitorRankingService $rankingService = null,
    ): void {
        $competitorService ??= app(CompetitorAnalysisService::class);
        $rankingService ??= app(CompetitorRankingService::class);

        $channel = $competitorService->findChannel($channelId);
        if ($channel === null) {
            return;
        }

        $this->channelId = $channel->id;
        $this->errorMessage = null;
        $this->sortBy = 'avg_views';

        $this->activeMarket = $initialMarket !== null && in_array($initialMarket, CompetitorRankingService::MARKETS, true)
            ? $initialMarket
            : CompetitorRanking::MARKET_GLOBAL;

        $cached = $rankingService->getCachedRanking($channel->id);
        $this->query = $cached !== null
            ? $cached->query_used
            : $rankingService->suggestQueryForChannel($channel, CompetitorRanking::MARKET_GLOBAL);

        $this->show = true;
    }

    public function switchMarket(string $market): void
    {
        if (! in_array($market, CompetitorRankingService::MARKETS, true)) {
            return;
        }

        $this->activeMarket = $market;
        $this->errorMessage = null;
    }

    public function consultMarket(
        CompetitorAnalysisService $competitorService,
        CompetitorRankingService $rankingService,
    ): void {
        $this->validate([
            'query' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        if ($this->channelId === null) {
            return;
        }

        $channel = $competitorService->findChannel($this->channelId);
        if ($channel === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $rankingService->fetchAndStoreRanking($channel, CompetitorRanking::MARKET_GLOBAL, $this->query);
            $this->dispatch('quota-updated');
            $this->dispatch('ranking-updated');
            $this->dispatch('toast', message: 'Ranking Global atualizado e organizado para Global, US e BR.');
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function enrichActiveMarket(
        CompetitorAnalysisService $competitorService,
        CompetitorRankingService $rankingService,
    ): void {
        if ($this->channelId === null || ! in_array($this->activeMarket, [CompetitorRanking::MARKET_US, CompetitorRanking::MARKET_BR], true)) {
            return;
        }

        $channel = $competitorService->findChannel($this->channelId);
        if ($channel === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $rankingService->enrichMarket($channel, $this->activeMarket, $this->query);
            $this->dispatch('quota-updated');
            $this->dispatch('ranking-updated');
            $this->dispatch('toast', message: "Mais canais em {$this->activeMarket} adicionados ao ranking.");
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function saveRankedChannel(
        int $entryId,
        CompetitorAnalysisService $competitorService,
        CompetitorRankingService $rankingService,
    ): void {
        if ($this->channelId === null) {
            return;
        }

        $baseChannel = $competitorService->findChannel($this->channelId);
        if ($baseChannel === null) {
            return;
        }

        $saved = $rankingService->saveRankedChannel($entryId, $baseChannel);
        if ($saved !== null) {
            $this->dispatch('competitor-saved');
            $this->dispatch('toast', message: "Canal \"{$saved->title}\" salvo em Concorrentes Favoritos.");
        }
    }

    public function openXrayForEntry(int $entryId, CompetitorRankingService $rankingService): void
    {
        $channel = $rankingService->ensureLocalChannelForXray($entryId);
        if ($channel !== null) {
            $this->redirectRoute('competitors.show', ['channel' => $channel]);
        }
    }

    public function close(): void
    {
        $this->show = false;
        $this->errorMessage = null;
    }

    public function render(
        CompetitorAnalysisService $competitorService,
        CompetitorRankingService $rankingService,
    ): View {
        $channel = $this->channelId !== null ? $competitorService->findChannel($this->channelId) : null;
        $activeRanking = $channel !== null ? $rankingService->getCachedRanking($channel->id) : null;
        $entries = $activeRanking !== null ? $rankingService->getSortedEntries($activeRanking, $this->sortBy, $this->activeMarket) : [];
        $summary = $channel !== null ? $rankingService->getChannelRankSummary($channel, $this->sortBy) : null;

        return view('livewire.competitors.similar-ranking-modal', [
            'channel' => $channel,
            'activeRanking' => $activeRanking,
            'entries' => $entries,
            'summary' => $summary,
        ]);
    }
}
