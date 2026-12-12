<?php

namespace App\Livewire\Niches;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Models\Niche;
use App\Services\Competitors\CompetitorAnalysisService;
use App\Services\Niches\NicheSearchService;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class NicheExplorer extends Component
{
    public string $queryPt = '';

    public string $queryEn = '';

    public int $periodDays = 30;

    public string $videoFormat = 'long';

    public string $marketFilter = 'all';

    public bool $outliersOnly = false;

    public string $sortBy = 'ratio';

    public ?int $activeNicheId = null;

    public ?string $errorMessage = null;

    public ?string $warningMessage = null;

    public bool $fromCache = false;

    public bool $hasApiKey = true;

    public bool $confirmingUnsaveNiche = false;

    public function mount(
        ?int $nicheId,
        NicheSearchService $nicheSearchService,
        YouTubeApiService $youTubeApiService,
        string $initialQueryPt = '',
        string $initialQueryEn = '',
    ): void {
        $this->hasApiKey = $youTubeApiService->hasApiKey();

        if ($nicheId !== null) {
            $niche = $nicheSearchService->findNiche($nicheId);
            if ($niche !== null) {
                $this->loadNicheState($niche, fromCache: true);
            }

            return;
        }

        if ($initialQueryPt !== '') {
            $this->queryPt = $initialQueryPt;
        }
        if ($initialQueryEn !== '') {
            $this->queryEn = $initialQueryEn;
        }
    }

    public function search(NicheSearchService $nicheSearchService): void
    {
        $this->executeSearch($nicheSearchService, useCustomEnglish: false, forceRefresh: false);
    }

    public function searchWithCustomEnglish(NicheSearchService $nicheSearchService): void
    {
        $this->executeSearch($nicheSearchService, useCustomEnglish: true, forceRefresh: false);
    }

    public function quickSearch(string $keyword, NicheSearchService $nicheSearchService): void
    {
        $this->queryPt = $keyword;
        $this->queryEn = '';
        $this->executeSearch($nicheSearchService, useCustomEnglish: false, forceRefresh: false);
    }

    public function refreshNiche(NicheSearchService $nicheSearchService): void
    {
        if ($this->activeNicheId === null) {
            return;
        }

        $niche = $nicheSearchService->findNiche($this->activeNicheId);
        if ($niche === null) {
            return;
        }

        $this->errorMessage = null;
        $this->warningMessage = null;

        try {
            $refreshed = $nicheSearchService->refreshNiche($niche);
            $this->loadNicheState($refreshed, fromCache: false);
            $this->dispatch('quota-updated');
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function toggleSaveNiche(NicheSearchService $nicheSearchService): void
    {
        if ($this->activeNicheId === null) {
            return;
        }

        $niche = $nicheSearchService->findNiche($this->activeNicheId);
        if ($niche === null) {
            return;
        }

        if ($niche->is_saved) {
            $this->confirmingUnsaveNiche = true;

            return;
        }

        $nicheSearchService->toggleSaveNiche($niche);
        $this->dispatch('toast', message: 'Nicho salvo em Nichos Salvos.');
    }

    public function cancelUnsaveNiche(): void
    {
        $this->confirmingUnsaveNiche = false;
    }

    public function confirmUnsaveNiche(NicheSearchService $nicheSearchService): void
    {
        if ($this->activeNicheId === null) {
            $this->confirmingUnsaveNiche = false;

            return;
        }

        $niche = $nicheSearchService->findNiche($this->activeNicheId);
        if ($niche !== null) {
            $nicheSearchService->deleteNiche($niche);
            $this->activeNicheId = null;
            $this->queryPt = '';
            $this->queryEn = '';
            $this->fromCache = false;
            $this->dispatch('toast', message: 'Nicho removido dos Nichos Salvos.');
        }

        $this->confirmingUnsaveNiche = false;
    }

    public function toggleFavoriteChannel(int $channelId, CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($channelId);
        if ($channel === null) {
            return;
        }

        $competitorService->toggleFavorite($channel, $this->activeNicheId);
    }

    public function selectRecentNiche(int $nicheId, NicheSearchService $nicheSearchService): void
    {
        $niche = $nicheSearchService->findNiche($nicheId);
        if ($niche !== null) {
            $this->loadNicheState($niche, fromCache: true);
        }
    }

    public function render(NicheSearchService $nicheSearchService, YouTubeApiService $youTubeApiService): View
    {
        $this->hasApiKey = $youTubeApiService->hasApiKey();
        $activeNiche = $this->activeNicheId !== null ? $nicheSearchService->findNiche($this->activeNicheId) : null;

        $videos = $activeNiche !== null
            ? $nicheSearchService->getFilteredVideos(
                $activeNiche->id,
                $this->marketFilter,
                $this->outliersOnly,
                $this->sortBy,
            )
            : collect();

        $totalVideos = $activeNiche !== null ? ($activeNiche->br_video_count + $activeNiche->intl_video_count) : 0;
        $intlShare = $activeNiche !== null && $totalVideos > 0
            ? round(($activeNiche->intl_video_count / $totalVideos) * 100, 1)
            : 0.0;

        return view('livewire.niches.niche-explorer', [
            'activeNiche' => $activeNiche,
            'videos' => $videos,
            'recentNiches' => $nicheSearchService->getRecentNiches(5),
            'intlShare' => $intlShare,
        ]);
    }

    private function executeSearch(
        NicheSearchService $nicheSearchService,
        bool $useCustomEnglish,
        bool $forceRefresh,
    ): void {
        $this->validate([
            'queryPt' => ['required', 'string', 'min:2', 'max:150'],
            'queryEn' => ['nullable', 'string', 'max:150'],
            'periodDays' => ['required', 'integer', 'in:7,30,90,180'],
            'videoFormat' => ['required', 'string', 'in:long,shorts,all'],
        ]);

        $this->errorMessage = null;
        $this->warningMessage = null;

        $customEn = $useCustomEnglish && trim($this->queryEn) !== ''
            ? trim($this->queryEn)
            : null;

        try {
            $result = $nicheSearchService->searchOrLoadCached(
                queryPt: $this->queryPt,
                queryEn: $customEn,
                periodDays: $this->periodDays,
                videoFormat: $this->videoFormat,
                forceRefresh: $forceRefresh,
            );

            $this->loadNicheState($result['niche'], fromCache: $result['from_cache']);

            if ($result['translation_failed']) {
                $this->warningMessage = 'A tradução automática falhou no momento. Resultados do Brasil foram carregados e você pode digitar o termo em inglês manualmente acima.';
            }

            if (! $result['from_cache']) {
                $this->dispatch('quota-updated');
            }
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    private function loadNicheState(Niche $niche, bool $fromCache): void
    {
        $this->activeNicheId = $niche->id;
        $this->queryPt = $niche->query_pt;
        $this->queryEn = (string) ($niche->query_en ?? '');
        $this->periodDays = $niche->period_days;
        $this->videoFormat = $niche->video_format;
        $this->fromCache = $fromCache;
    }
}
