<?php

namespace App\Services\Discovery;

use App\Models\Channel;
use App\Models\DiscoveryRun;
use App\Models\VideoSnapshot;
use App\Repositories\ChannelRepository;
use App\Repositories\DiscoveryRunRepository;
use App\Repositories\VideoSnapshotRepository;
use App\Services\Niches\OpportunityScoringService;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class NicheDiscoveryService
{
    public const MAX_DISCOVERY_RESULTS = 50;

    /**
     * Curated viral content style presets for keyword-free mining.
     *
     * @var array<string, array{label: string, description: string, US: string, BR: string}>
     */
    public const STYLE_PRESETS = [
        'explainers' => [
            'label' => 'Explicações & Análises',
            'description' => 'Vídeos explicativos, ensaios e análises aprofundadas',
            'US' => 'explained OR "why nobody" OR "how actually works"',
            'BR' => 'explicado OR "a verdade sobre" OR "como funciona"',
        ],
        'recaps' => [
            'label' => 'Resumos & Recaps',
            'description' => 'Recaps de filmes, séries, animes, manhwas e histórias',
            'US' => 'recap OR "full story" OR "ending explained"',
            'BR' => 'resumo OR "história completa" OR "final explicado"',
        ],
        'stories' => [
            'label' => 'Histórias & Mistérios',
            'description' => 'Storytelling, casos reais, mistérios e narrativas dark',
            'US' => '"untold story" OR "dark truth" OR "mystery of"',
            'BR' => '"história real" OR mistério OR "lado sombrio"',
        ],
        'lists' => [
            'label' => 'Curiosidades & Listas',
            'description' => 'Top 10, fatos raros e detalhes escondidos',
            'US' => '"top 10" OR "facts about" OR "things you missed"',
            'BR' => 'curiosidades OR "top 10" OR "detalhes que você"',
        ],
        'documentaries' => [
            'label' => 'Documentários',
            'description' => 'Mini-documentários, ascensão e queda e deep dives',
            'US' => 'documentary OR "rise and fall" OR "deep dive"',
            'BR' => 'documentário OR "ascensão e queda" OR "a história de"',
        ],
        'guides' => [
            'label' => 'Guias & Tutoriais',
            'description' => 'Guias completos, passo a passo e aprendizados rápidos',
            'US' => '"complete guide" OR "beginner guide" OR "step by step"',
            'BR' => '"guia completo" OR "como fazer" OR "passo a passo"',
        ],
    ];

    public function __construct(
        private DiscoveryRunRepository $discoveryRunRepository,
        private ChannelRepository $channelRepository,
        private VideoSnapshotRepository $videoSnapshotRepository,
        private YouTubeApiService $youTubeApiService,
        private OpportunityScoringService $scoringService,
    ) {}

    /**
     * @return array<string, array{label: string, description: string, US: string, BR: string}>
     */
    public function getStylePresets(): array
    {
        return self::STYLE_PRESETS;
    }

    /**
     * @return array{run: DiscoveryRun, from_cache: bool}
     */
    public function discoverOrLoadCached(
        string $market = 'US',
        string $styleKey = 'explainers',
        int $periodDays = 14,
        string $videoFormat = 'long',
        bool $forceRefresh = false,
    ): array {
        $normalizedMarket = $market === 'BR' ? 'BR' : 'US';
        $normalizedStyle = array_key_exists($styleKey, self::STYLE_PRESETS) ? $styleKey : 'explainers';

        $existing = $this->discoveryRunRepository->findByParams(
            $normalizedMarket,
            $normalizedStyle,
            $periodDays,
            $videoFormat,
        );

        if ($existing !== null && ! $forceRefresh && $existing->last_refreshed_at !== null) {
            return [
                'run' => $existing,
                'from_cache' => true,
            ];
        }

        $run = $existing ?? $this->discoveryRunRepository->create([
            'market' => $normalizedMarket,
            'style_key' => $normalizedStyle,
            'period_days' => $periodDays,
            'video_format' => $videoFormat,
        ]);

        return [
            'run' => $this->fetchAndStoreSnapshot($run),
            'from_cache' => false,
        ];
    }

    public function refreshRun(DiscoveryRun $run): DiscoveryRun
    {
        return $this->fetchAndStoreSnapshot($run);
    }

    /**
     * @return Collection<int, VideoSnapshot>
     */
    public function getFilteredVideos(
        int $discoveryRunId,
        ?int $maxChannelAgeMonths = null,
        ?int $maxSubscribers = null,
        bool $outliersOnly = false,
        string $sortBy = 'ratio',
    ): Collection {
        return $this->videoSnapshotRepository->getForDiscoveryRun(
            discoveryRunId: $discoveryRunId,
            maxChannelAgeMonths: $maxChannelAgeMonths,
            maxSubscribers: $maxSubscribers,
            outliersOnly: $outliersOnly,
            sortBy: $sortBy,
        );
    }

    public function findRun(int $runId): ?DiscoveryRun
    {
        return $this->discoveryRunRepository->find($runId);
    }

    /**
     * @return Collection<int, DiscoveryRun>
     */
    public function getRecentRuns(int $limit = 6): Collection
    {
        return $this->discoveryRunRepository->getRecent($limit);
    }

    public function extractTopicFromTitle(string $title): string
    {
        $clean = preg_replace('/[\[\(\{][^\]\)\}]*[\]\)\}]/u', ' ', $title) ?? $title;
        $clean = preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $clean) ?? $clean;

        $boilerplate = [
            'the', 'and', 'for', 'with', 'from', 'that', 'this', 'what', 'when', 'how', 'why', 'into', 'about',
            'explained', 'recap', 'story', 'full', 'ending', 'official', 'video', 'new', 'top', 'best', 'every',
            'complete', 'guide', 'documentary', 'facts', 'things', 'missed', 'nobody', 'actually', 'works',
            'que', 'para', 'com', 'uma', 'dos', 'das', 'por', 'mais', 'como', 'sobre', 'explicado', 'resumo',
            'historia', 'história', 'completa', 'final', 'verdade', 'curiosidades', 'documentario', 'documentário',
            'guia', 'completo', 'passo', 'fazer', 'real', 'lado', 'sombrio', 'misterio', 'mistério', 'voce', 'você',
        ];

        $words = preg_split('/\s+/u', mb_strtolower(trim($clean))) ?: [];
        $selected = [];

        foreach ($words as $word) {
            if (mb_strlen($word) < 3 || is_numeric($word) || in_array($word, $boilerplate, true)) {
                continue;
            }
            if (! in_array($word, $selected, true)) {
                $selected[] = $word;
            }
            if (count($selected) >= 3) {
                break;
            }
        }

        if ($selected === []) {
            $fallbackWords = array_slice(array_filter($words, static fn (string $w): bool => mb_strlen($w) >= 2), 0, 3);

            return implode(' ', $fallbackWords);
        }

        return implode(' ', $selected);
    }

    private function fetchAndStoreSnapshot(DiscoveryRun $run): DiscoveryRun
    {
        $preset = self::STYLE_PRESETS[$run->style_key] ?? self::STYLE_PRESETS['explainers'];
        $query = $run->market === 'BR' ? $preset['BR'] : $preset['US'];
        $language = $run->market === 'BR' ? 'pt' : 'en';
        $publishedAfter = now('UTC')->subDays($run->period_days)->toIso8601String();
        $apiDurationHint = $run->video_format === 'shorts' ? 'short' : null;

        $videoIds = $this->youTubeApiService->searchVideoIds(
            query: $query,
            regionCode: $run->market,
            relevanceLanguage: $language,
            publishedAfterIso: $publishedAfter,
            maxResults: self::MAX_DISCOVERY_RESULTS,
            videoDuration: $apiDurationHint,
            order: 'viewCount',
        );

        $videosDetails = $this->youTubeApiService->getVideosDetails($videoIds);

        $channelIds = [];
        foreach ($videosDetails as $video) {
            if ($video['youtube_channel_id'] !== '') {
                $channelIds[] = $video['youtube_channel_id'];
            }
        }

        $channelsDetails = $this->youTubeApiService->getChannelsDetails($channelIds);

        /** @var array<string, Channel> $storedChannels */
        $storedChannels = [];
        foreach ($channelsDetails as $ytChannelId => $channelData) {
            $storedChannels[$ytChannelId] = $this->channelRepository->upsertByYouTubeId(
                $ytChannelId,
                [
                    'title' => $channelData['title'],
                    'custom_url' => $channelData['custom_url'],
                    'thumbnail_url' => $channelData['thumbnail_url'],
                    'country' => $channelData['country'],
                    'uploads_playlist_id' => $channelData['uploads_playlist_id'],
                    'subscriber_count' => $channelData['subscriber_count'],
                    'view_count' => $channelData['view_count'],
                    'video_count' => $channelData['video_count'],
                    'channel_published_at' => $channelData['channel_published_at'] !== null
                        ? Carbon::parse($channelData['channel_published_at'])->utc()
                        : null,
                ],
            );
        }

        $this->videoSnapshotRepository->deleteForDiscoveryRun($run->id);

        $videoCount = 0;
        $newChannelCount = 0;
        $outlierCount = 0;
        $topMultiplier = 0.0;
        $marketTag = $run->market === 'BR' ? VideoSnapshot::MARKET_BR : VideoSnapshot::MARKET_INTL;

        foreach ($videosDetails as $video) {
            if (! $this->matchesFormat($video['duration_seconds'], $video['is_short'], $run->video_format)) {
                continue;
            }

            $channel = $storedChannels[$video['youtube_channel_id']] ?? null;
            if ($channel === null) {
                $channel = $this->channelRepository->upsertByYouTubeId(
                    $video['youtube_channel_id'] !== '' ? $video['youtube_channel_id'] : 'unknown-'.$video['youtube_video_id'],
                    ['title' => $video['channel_title']],
                );
            }

            $ratio = $this->scoringService->calculateViewsToSubscribersRatio(
                $video['view_count'],
                $channel->subscriber_count,
            );
            $isOutlier = $this->scoringService->isOutlier($ratio);

            $this->videoSnapshotRepository->create([
                'youtube_video_id' => $video['youtube_video_id'],
                'niche_id' => null,
                'discovery_run_id' => $run->id,
                'channel_id' => $channel->id,
                'source' => VideoSnapshot::SOURCE_DISCOVERY,
                'market' => $marketTag,
                'title' => $video['title'],
                'thumbnail_url' => $video['thumbnail_url'],
                'duration_seconds' => $video['duration_seconds'],
                'is_short' => $video['is_short'],
                'view_count' => $video['view_count'],
                'like_count' => $video['like_count'],
                'views_to_subs_ratio' => $ratio,
                'is_outlier' => $isOutlier,
                'published_at' => Carbon::parse($video['published_at'])->utc(),
            ]);

            $videoCount++;
            if ($channel->isNewChannel()) {
                $newChannelCount++;
            }
            if ($isOutlier) {
                $outlierCount++;
            }
            if ($ratio !== null && $ratio > $topMultiplier) {
                $topMultiplier = $ratio;
            }
        }

        return $this->discoveryRunRepository->update($run, [
            'video_count' => $videoCount,
            'new_channel_count' => $newChannelCount,
            'outlier_count' => $outlierCount,
            'top_multiplier' => round($topMultiplier, 2),
            'last_refreshed_at' => now('UTC'),
        ]);
    }

    private function matchesFormat(int $durationSeconds, bool $isShort, string $videoFormat): bool
    {
        return match ($videoFormat) {
            'long' => $durationSeconds > YouTubeApiService::SHORT_MAX_DURATION_SECONDS,
            'shorts' => $isShort,
            default => true,
        };
    }
}
