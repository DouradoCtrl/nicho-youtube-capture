<?php

namespace App\Livewire\Discovery;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Models\DiscoveryRun;
use App\Services\Competitors\CompetitorAnalysisService;
use App\Services\Discovery\NicheDiscoveryService;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class NicheDiscovery extends Component
{
    public string $market = 'US';

    public string $styleKey = 'explainers';

    public int $periodDays = 14;

    public string $videoFormat = 'long';

    public ?int $activeRunId = null;

    public bool $fromCache = false;

    public bool $hasApiKey = true;

    public ?string $errorMessage = null;

    public ?int $maxChannelAgeMonths = null;

    public ?int $maxSubscribers = null;

    public bool $outliersOnly = false;

    public string $sortBy = 'ratio';

    public function mount(NicheDiscoveryService $discoveryService, YouTubeApiService $youTubeApiService): void
    {
        $this->hasApiKey = $youTubeApiService->hasApiKey();

        $latest = $discoveryService->getRecentRuns(1)->first();
        if ($latest !== null) {
            $this->loadRunState($latest, fromCache: true);
        }
    }

    public function discover(NicheDiscoveryService $discoveryService): void
    {
        $this->validate([
            'market' => ['required', 'string', 'in:US,BR'],
            'styleKey' => ['required', 'string', 'in:explainers,recaps,stories,lists,documentaries,guides'],
            'periodDays' => ['required', 'integer', 'in:7,14,30'],
            'videoFormat' => ['required', 'string', 'in:long,shorts,all'],
        ]);

        $this->errorMessage = null;

        try {
            $result = $discoveryService->discoverOrLoadCached(
                market: $this->market,
                styleKey: $this->styleKey,
                periodDays: $this->periodDays,
                videoFormat: $this->videoFormat,
                forceRefresh: false,
            );

            $this->loadRunState($result['run'], fromCache: $result['from_cache']);

            if (! $result['from_cache']) {
                $this->dispatch('quota-updated');
                $this->dispatch('toast', message: 'Garimpo concluído e salvo no SQLite.');
            }
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function refreshDiscovery(NicheDiscoveryService $discoveryService): void
    {
        if ($this->activeRunId === null) {
            return;
        }

        $run = $discoveryService->findRun($this->activeRunId);
        if ($run === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $refreshed = $discoveryService->refreshRun($run);
            $this->loadRunState($refreshed, fromCache: false);
            $this->dispatch('quota-updated');
            $this->dispatch('toast', message: 'Radar atualizado com vídeos recentes.');
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function selectRun(int $runId, NicheDiscoveryService $discoveryService): void
    {
        $run = $discoveryService->findRun($runId);
        if ($run !== null) {
            $this->loadRunState($run, fromCache: true);
        }
    }

    public function resetLocalFilters(): void
    {
        $this->maxChannelAgeMonths = null;
        $this->maxSubscribers = null;
        $this->outliersOnly = false;
        $this->sortBy = 'ratio';
    }

    public function toggleFavoriteChannel(int $channelId, CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($channelId);
        if ($channel === null) {
            return;
        }

        $updated = $competitorService->toggleFavorite($channel);
        $this->dispatch(
            'toast',
            message: $updated->is_favorite
                ? "Canal \"{$updated->title}\" adicionado aos favoritos."
                : "Canal \"{$updated->title}\" removido dos favoritos.",
        );
    }

    public function render(NicheDiscoveryService $discoveryService, YouTubeApiService $youTubeApiService): View
    {
        $this->hasApiKey = $youTubeApiService->hasApiKey();
        $activeRun = $this->activeRunId !== null ? $discoveryService->findRun($this->activeRunId) : null;

        $videos = $activeRun !== null
            ? $discoveryService->getFilteredVideos(
                discoveryRunId: $activeRun->id,
                maxChannelAgeMonths: $this->maxChannelAgeMonths,
                maxSubscribers: $this->maxSubscribers,
                outliersOnly: $this->outliersOnly,
                sortBy: $this->sortBy,
            )
            : collect();

        $investigateUrls = [];
        if ($activeRun !== null) {
            foreach ($videos as $video) {
                $topic = $discoveryService->extractTopicFromTitle($video->title);
                $params = $activeRun->market === 'BR'
                    ? ['qPt' => $topic]
                    : ['qPt' => $topic, 'qEn' => $topic];
                $investigateUrls[$video->id] = route('dashboard', $params);
            }
        }

        $presets = $discoveryService->getStylePresets();
        $activePreset = $activeRun !== null ? ($presets[$activeRun->style_key] ?? null) : null;

        return view('livewire.discovery.niche-discovery', [
            'presets' => $presets,
            'activeRun' => $activeRun,
            'activePreset' => $activePreset,
            'videos' => $videos,
            'investigateUrls' => $investigateUrls,
            'recentRuns' => $discoveryService->getRecentRuns(6),
        ]);
    }

    private function loadRunState(DiscoveryRun $run, bool $fromCache): void
    {
        $this->activeRunId = $run->id;
        $this->market = $run->market;
        $this->styleKey = $run->style_key;
        $this->periodDays = $run->period_days;
        $this->videoFormat = $run->video_format;
        $this->fromCache = $fromCache;
    }
}
