<?php

namespace App\Services\Competitors;

use App\Models\Channel;
use App\Models\CompetitorRanking;
use App\Models\CompetitorRankingEntry;
use App\Repositories\ChannelRepository;
use App\Repositories\CompetitorRankingRepository;
use App\Repositories\VideoSnapshotRepository;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Support\Carbon;

class CompetitorRankingService
{
    public const MAX_SIMILAR_RESULTS = 25;

    /** @var list<string> */
    public const MARKETS = [
        CompetitorRanking::MARKET_GLOBAL,
        CompetitorRanking::MARKET_US,
        CompetitorRanking::MARKET_BR,
    ];

    public function __construct(
        private CompetitorRankingRepository $rankingRepository,
        private ChannelRepository $channelRepository,
        private VideoSnapshotRepository $videoSnapshotRepository,
        private YouTubeApiService $youTubeApiService,
    ) {}

    public function suggestQueryForChannel(Channel $channel, string $market = CompetitorRanking::MARKET_GLOBAL): string
    {
        $channel->loadMissing('niches');
        $primaryNiche = $channel->niches->first();

        if ($primaryNiche !== null) {
            if ($market === CompetitorRanking::MARKET_BR) {
                return $primaryNiche->query_pt;
            }

            if ($primaryNiche->query_en !== null && trim($primaryNiche->query_en) !== '') {
                return $primaryNiche->query_en;
            }

            return $primaryNiche->query_pt;
        }

        $videos = $this->videoSnapshotRepository->getForCompetitorXray($channel->id);
        if ($videos->isNotEmpty()) {
            /** @var list<string> $titles */
            $titles = $videos->pluck('title')
                ->map(static fn (mixed $title): string => (string) $title)
                ->values()
                ->all();
            $keywords = $this->extractKeywordsFromTitles($titles);
            if ($keywords !== '') {
                return $keywords;
            }
        }

        return $channel->title;
    }

    public function getCachedRanking(int $channelId, string $market = CompetitorRanking::MARKET_GLOBAL): ?CompetitorRanking
    {
        return $this->rankingRepository->findForChannelAndMarket($channelId, CompetitorRanking::MARKET_GLOBAL);
    }

    public function fetchAndStoreRanking(Channel $channel, string $market = CompetitorRanking::MARKET_GLOBAL, string $query = ''): CompetitorRanking
    {
        $cleanQuery = trim($query) !== '' ? trim($query) : $this->suggestQueryForChannel($channel, CompetitorRanking::MARKET_GLOBAL);

        $discoveredIds = $this->youTubeApiService->searchSimilarChannelIds(
            query: $cleanQuery,
            regionCode: null,
            relevanceLanguage: null,
            maxResults: self::MAX_SIMILAR_RESULTS,
        );

        $allIds = array_values(array_unique([$channel->youtube_channel_id, ...$discoveredIds]));
        $detailsMap = $this->youTubeApiService->getChannelsDetails($allIds);

        $entriesPayload = [];

        foreach ($allIds as $ytChannelId) {
            $isBase = $ytChannelId === $channel->youtube_channel_id;
            $details = $detailsMap[$ytChannelId] ?? null;

            if ($details === null && $isBase) {
                $details = [
                    'youtube_channel_id' => $channel->youtube_channel_id,
                    'title' => $channel->title,
                    'custom_url' => $channel->custom_url,
                    'thumbnail_url' => $channel->thumbnail_url,
                    'country' => $channel->country,
                    'uploads_playlist_id' => $channel->uploads_playlist_id,
                    'subscriber_count' => $channel->subscriber_count,
                    'view_count' => $channel->view_count,
                    'video_count' => $channel->video_count,
                ];
            }

            if ($details === null) {
                continue;
            }

            $avgViews = $this->calculateAvgViewsPerVideo($details['view_count'], $details['video_count']);
            $potential = $this->calculatePotentialRatio($avgViews, $details['subscriber_count']);

            $entriesPayload[] = [
                'youtube_channel_id' => $details['youtube_channel_id'],
                'title' => $details['title'],
                'custom_url' => $details['custom_url'],
                'thumbnail_url' => $details['thumbnail_url'],
                'country' => $details['country'],
                'uploads_playlist_id' => $details['uploads_playlist_id'],
                'subscriber_count' => $details['subscriber_count'],
                'view_count' => $details['view_count'],
                'video_count' => $details['video_count'],
                'avg_views_per_video' => $avgViews,
                'potential_ratio' => $potential,
                'is_base_channel' => $isBase,
            ];
        }

        $ranking = $this->rankingRepository->upsertForChannelAndMarket($channel->id, CompetitorRanking::MARKET_GLOBAL, $cleanQuery);

        return $this->rankingRepository->replaceEntries($ranking, $entriesPayload);
    }

    public function enrichMarket(Channel $channel, string $market, string $query = ''): CompetitorRanking
    {
        $targetMarket = in_array($market, [CompetitorRanking::MARKET_US, CompetitorRanking::MARKET_BR], true)
            ? $market
            : CompetitorRanking::MARKET_GLOBAL;

        $existing = $this->getCachedRanking($channel->id);
        $cleanQuery = trim($query) !== ''
            ? trim($query)
            : ($existing !== null ? $existing->query_used : $this->suggestQueryForChannel($channel, $targetMarket));

        [$regionCode, $language] = match ($targetMarket) {
            CompetitorRanking::MARKET_BR => ['BR', 'pt'],
            CompetitorRanking::MARKET_US => ['US', 'en'],
            default => [null, null],
        };

        $discoveredIds = $this->youTubeApiService->searchSimilarChannelIds(
            query: $cleanQuery,
            regionCode: $regionCode,
            relevanceLanguage: $language,
            maxResults: self::MAX_SIMILAR_RESULTS,
        );

        $detailsMap = $this->youTubeApiService->getChannelsDetails($discoveredIds);
        $entriesPayload = [];

        foreach ($discoveredIds as $ytChannelId) {
            $details = $detailsMap[$ytChannelId] ?? null;
            if ($details === null) {
                continue;
            }

            $avgViews = $this->calculateAvgViewsPerVideo($details['view_count'], $details['video_count']);
            $potential = $this->calculatePotentialRatio($avgViews, $details['subscriber_count']);

            $entriesPayload[] = [
                'youtube_channel_id' => $details['youtube_channel_id'],
                'title' => $details['title'],
                'custom_url' => $details['custom_url'],
                'thumbnail_url' => $details['thumbnail_url'],
                'country' => $details['country'] ?? ($targetMarket !== CompetitorRanking::MARKET_GLOBAL ? $targetMarket : null),
                'uploads_playlist_id' => $details['uploads_playlist_id'],
                'subscriber_count' => $details['subscriber_count'],
                'view_count' => $details['view_count'],
                'video_count' => $details['video_count'],
                'avg_views_per_video' => $avgViews,
                'potential_ratio' => $potential,
                'is_base_channel' => $ytChannelId === $channel->youtube_channel_id,
            ];
        }

        $ranking = $this->rankingRepository->upsertForChannelAndMarket(
            $channel->id,
            CompetitorRanking::MARKET_GLOBAL,
            $existing !== null ? $existing->query_used : $cleanQuery,
        );

        return $this->rankingRepository->mergeEntries($ranking, $entriesPayload);
    }

    /**
     * @return list<array{
     *     id: int,
     *     rank: int,
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url: string|null,
     *     thumbnail_url: string|null,
     *     country: string|null,
     *     subscriber_count: int|null,
     *     view_count: int,
     *     video_count: int,
     *     avg_views_per_video: int,
     *     potential_ratio: float|null,
     *     is_base_channel: bool,
     *     already_saved: bool
     * }>
     */
    public function getSortedEntries(
        CompetitorRanking $ranking,
        string $sortBy = 'avg_views',
        string $marketFilter = CompetitorRanking::MARKET_GLOBAL,
    ): array {
        $ranking->loadMissing('entries');
        $favoriteIds = $this->channelRepository->getFavoriteYouTubeIds();

        $filtered = $ranking->entries->filter(function (CompetitorRankingEntry $entry) use ($marketFilter): bool {
            if ($marketFilter === CompetitorRanking::MARKET_GLOBAL) {
                return true;
            }

            return strtoupper((string) ($entry->country ?? '')) === $marketFilter;
        });

        $sorted = $filtered->sort(function (CompetitorRankingEntry $a, CompetitorRankingEntry $b) use ($sortBy): int {
            return match ($sortBy) {
                'subscribers' => ($b->subscriber_count ?? -1) <=> ($a->subscriber_count ?? -1),
                'potential' => ($b->potential_ratio ?? -1.0) <=> ($a->potential_ratio ?? -1.0),
                default => $b->avg_views_per_video <=> $a->avg_views_per_video,
            };
        })->values();

        $result = [];
        foreach ($sorted as $index => $entry) {
            $result[] = [
                'id' => $entry->id,
                'rank' => $index + 1,
                'youtube_channel_id' => $entry->youtube_channel_id,
                'title' => $entry->title,
                'custom_url' => $entry->custom_url,
                'thumbnail_url' => $entry->thumbnail_url,
                'country' => $entry->country,
                'subscriber_count' => $entry->subscriber_count,
                'view_count' => $entry->view_count,
                'video_count' => $entry->video_count,
                'avg_views_per_video' => $entry->avg_views_per_video,
                'potential_ratio' => $entry->potential_ratio,
                'is_base_channel' => $entry->is_base_channel,
                'already_saved' => in_array($entry->youtube_channel_id, $favoriteIds, true),
            ];
        }

        return $result;
    }

    /**
     * @return array{
     *     has_any: bool,
     *     primary: array{market: string, rank: int, total: int, query_used: string, last_refreshed_at: string}|null,
     *     markets: array<string, array{market: string, rank: int|null, total: int, query_used: string, last_refreshed_at: string}>
     * }
     */
    public function getChannelRankSummary(Channel $channel, string $sortBy = 'avg_views'): array
    {
        $ranking = $this->rankingRepository->findForChannelAndMarket($channel->id, CompetitorRanking::MARKET_GLOBAL)
            ?? $this->rankingRepository->getAllForChannel($channel->id)->first();

        if ($ranking === null) {
            return [
                'has_any' => false,
                'primary' => null,
                'markets' => [],
            ];
        }

        $refreshedLabel = Carbon::parse($ranking->last_refreshed_at)
            ->setTimezone('America/Sao_Paulo')
            ->format('d/m H:i');

        $markets = [];
        foreach (self::MARKETS as $marketKey) {
            $sorted = $this->getSortedEntries($ranking, $sortBy, $marketKey);
            $total = count($sorted);
            $baseRank = null;

            foreach ($sorted as $row) {
                if ($row['is_base_channel']) {
                    $baseRank = $row['rank'];
                    break;
                }
            }

            $markets[$marketKey] = [
                'market' => $marketKey,
                'rank' => $baseRank,
                'total' => $total,
                'query_used' => $ranking->query_used,
                'last_refreshed_at' => $refreshedLabel,
            ];
        }

        $global = $markets[CompetitorRanking::MARKET_GLOBAL];
        $primary = $global['total'] > 0
            ? [
                'market' => CompetitorRanking::MARKET_GLOBAL,
                'rank' => $global['rank'] ?? $global['total'],
                'total' => $global['total'],
                'query_used' => $ranking->query_used,
                'last_refreshed_at' => $refreshedLabel,
            ]
            : null;

        return [
            'has_any' => $primary !== null,
            'primary' => $primary,
            'markets' => $markets,
        ];
    }

    public function saveRankedChannel(int $entryId, Channel $baseChannel): ?Channel
    {
        $entry = $this->rankingRepository->findEntry($entryId);
        if ($entry === null) {
            return null;
        }

        $channel = $this->channelRepository->upsertByYouTubeId(
            $entry->youtube_channel_id,
            [
                'title' => $entry->title,
                'custom_url' => $entry->custom_url,
                'thumbnail_url' => $entry->thumbnail_url,
                'country' => $entry->country,
                'uploads_playlist_id' => $entry->uploads_playlist_id,
                'subscriber_count' => $entry->subscriber_count,
                'view_count' => $entry->view_count,
                'video_count' => $entry->video_count,
                'is_favorite' => true,
            ],
        );

        $baseChannel->loadMissing('niches');
        /** @var list<int> $nicheIds */
        $nicheIds = $baseChannel->niches->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        if ($nicheIds !== []) {
            $this->channelRepository->syncNiches($channel, $nicheIds);
        }

        return $channel;
    }

    public function ensureLocalChannelForXray(int $entryId): ?Channel
    {
        $entry = $this->rankingRepository->findEntry($entryId);
        if ($entry === null) {
            return null;
        }

        return $this->channelRepository->upsertByYouTubeId(
            $entry->youtube_channel_id,
            [
                'title' => $entry->title,
                'custom_url' => $entry->custom_url,
                'thumbnail_url' => $entry->thumbnail_url,
                'country' => $entry->country,
                'uploads_playlist_id' => $entry->uploads_playlist_id,
                'subscriber_count' => $entry->subscriber_count,
                'view_count' => $entry->view_count,
                'video_count' => $entry->video_count,
            ],
        );
    }

    public function calculateAvgViewsPerVideo(int $viewCount, int $videoCount): int
    {
        if ($videoCount <= 0) {
            return 0;
        }

        return (int) round($viewCount / $videoCount);
    }

    public function calculatePotentialRatio(int $avgViewsPerVideo, ?int $subscriberCount): ?float
    {
        if ($subscriberCount === null || $subscriberCount <= 0) {
            return null;
        }

        return round($avgViewsPerVideo / $subscriberCount, 2);
    }

    /**
     * @param  list<string>  $titles
     */
    private function extractKeywordsFromTitles(array $titles): string
    {
        $stopwords = [
            'the', 'and', 'for', 'with', 'from', 'that', 'this', 'what', 'when', 'how', 'why',
            'que', 'para', 'com', 'uma', 'dos', 'das', 'por', 'mais', 'como', 'sobre', 'episodio', 'parte',
        ];

        $counts = [];
        foreach ($titles as $title) {
            $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($title)) ?: [];
            foreach ($words as $word) {
                if (mb_strlen($word) < 3 || in_array($word, $stopwords, true) || is_numeric($word)) {
                    continue;
                }
                $counts[$word] = ($counts[$word] ?? 0) + 1;
            }
        }

        if ($counts === []) {
            return '';
        }

        arsort($counts);

        return implode(' ', array_slice(array_keys($counts), 0, 2));
    }
}
