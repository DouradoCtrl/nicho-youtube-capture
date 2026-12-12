<?php

namespace App\Services\Niches;

use App\Models\Channel;
use App\Models\Niche;
use App\Models\VideoSnapshot;
use App\Repositories\ChannelRepository;
use App\Repositories\NicheRepository;
use App\Repositories\VideoSnapshotRepository;
use App\Services\Shared\TranslationService;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class NicheSearchService
{
    public const MAX_RESULTS_PER_MARKET = 25;

    public function __construct(
        private NicheRepository $nicheRepository,
        private ChannelRepository $channelRepository,
        private VideoSnapshotRepository $videoSnapshotRepository,
        private YouTubeApiService $youTubeApiService,
        private TranslationService $translationService,
        private OpportunityScoringService $scoringService,
    ) {}

    /**
     * @return array{niche: Niche, from_cache: bool, translation_failed: bool}
     */
    public function searchOrLoadCached(
        string $queryPt,
        ?string $queryEn = null,
        int $periodDays = 30,
        string $videoFormat = 'long',
        bool $forceRefresh = false,
    ): array {
        $normalizedPt = mb_strtolower(trim($queryPt));
        $translationFailed = false;

        $normalizedEn = $queryEn !== null && trim($queryEn) !== ''
            ? mb_strtolower(trim($queryEn))
            : null;

        if ($normalizedEn === null) {
            $translated = $this->translationService->translatePtToEn($normalizedPt);
            if ($translated !== null) {
                $normalizedEn = $translated;
            } else {
                $translationFailed = true;
            }
        }

        $existing = $this->nicheRepository->findBySearchParams(
            $normalizedPt,
            $normalizedEn,
            $periodDays,
            $videoFormat,
        );

        if ($existing !== null && ! $forceRefresh && $existing->last_refreshed_at !== null) {
            return [
                'niche' => $existing,
                'from_cache' => true,
                'translation_failed' => $translationFailed,
            ];
        }

        $niche = $existing ?? $this->nicheRepository->create([
            'query_pt' => $normalizedPt,
            'query_en' => $normalizedEn,
            'period_days' => $periodDays,
            'video_format' => $videoFormat,
        ]);

        $refreshed = $this->fetchAndStoreSnapshot($niche);

        return [
            'niche' => $refreshed,
            'from_cache' => false,
            'translation_failed' => $translationFailed,
        ];
    }

    public function refreshNiche(Niche $niche): Niche
    {
        return $this->fetchAndStoreSnapshot($niche);
    }

    /**
     * @return Collection<int, VideoSnapshot>
     */
    public function getFilteredVideos(
        int $nicheId,
        string $marketFilter = 'all',
        bool $outliersOnly = false,
        string $sortBy = 'ratio',
    ): Collection {
        return $this->videoSnapshotRepository->getForNiche($nicheId, $marketFilter, $outliersOnly, $sortBy);
    }

    public function toggleSaveNiche(Niche $niche): Niche
    {
        return $this->nicheRepository->update($niche, [
            'is_saved' => ! $niche->is_saved,
        ]);
    }

    public function updateNotes(Niche $niche, ?string $notes): Niche
    {
        return $this->nicheRepository->update($niche, [
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);
    }

    public function deleteNiche(Niche $niche): bool
    {
        return $this->nicheRepository->delete($niche);
    }

    /**
     * @return Collection<int, Niche>
     */
    public function getSavedNiches(): Collection
    {
        return $this->nicheRepository->getSaved();
    }

    /**
     * @return Collection<int, Niche>
     */
    public function getRecentNiches(int $limit = 6): Collection
    {
        return $this->nicheRepository->getRecent($limit);
    }

    public function findNiche(int $nicheId): ?Niche
    {
        return $this->nicheRepository->find($nicheId);
    }

    private function fetchAndStoreSnapshot(Niche $niche): Niche
    {
        $publishedAfter = now('UTC')->subDays($niche->period_days)->toIso8601String();
        $apiDurationHint = $this->mapFormatToApiDurationHint($niche->video_format);

        $brIds = $this->youTubeApiService->searchVideoIds(
            query: $niche->query_pt,
            regionCode: 'BR',
            relevanceLanguage: 'pt',
            publishedAfterIso: $publishedAfter,
            maxResults: self::MAX_RESULTS_PER_MARKET,
            videoDuration: $apiDurationHint,
        );

        $intlIds = [];
        if ($niche->query_en !== null && $niche->query_en !== '') {
            $intlIds = $this->youTubeApiService->searchVideoIds(
                query: $niche->query_en,
                regionCode: 'US',
                relevanceLanguage: 'en',
                publishedAfterIso: $publishedAfter,
                maxResults: self::MAX_RESULTS_PER_MARKET,
                videoDuration: $apiDurationHint,
            );
        }

        $allVideoIds = array_values(array_unique([...$brIds, ...$intlIds]));
        $videosDetails = $this->youTubeApiService->getVideosDetails($allVideoIds);

        $videosById = [];
        $channelIds = [];
        foreach ($videosDetails as $video) {
            $videosById[$video['youtube_video_id']] = $video;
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

        $this->videoSnapshotRepository->deleteForNiche($niche->id);

        $createdSnapshots = collect();
        $marketBuckets = [
            VideoSnapshot::MARKET_BR => $brIds,
            VideoSnapshot::MARKET_INTL => $intlIds,
        ];

        foreach ($marketBuckets as $market => $ids) {
            foreach ($ids as $videoId) {
                $video = $videosById[$videoId] ?? null;
                if ($video === null) {
                    continue;
                }

                if (! $this->matchesFormat($video['duration_seconds'], $video['is_short'], $niche->video_format)) {
                    continue;
                }

                $channel = $storedChannels[$video['youtube_channel_id']] ?? null;
                if ($channel === null) {
                    $channel = $this->channelRepository->upsertByYouTubeId(
                        $video['youtube_channel_id'] !== '' ? $video['youtube_channel_id'] : 'unknown-'.$videoId,
                        ['title' => $video['channel_title']],
                    );
                }

                $ratio = $this->scoringService->calculateViewsToSubscribersRatio(
                    $video['view_count'],
                    $channel->subscriber_count,
                );

                $snapshot = $this->videoSnapshotRepository->create([
                    'youtube_video_id' => $video['youtube_video_id'],
                    'niche_id' => $niche->id,
                    'channel_id' => $channel->id,
                    'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
                    'market' => $market,
                    'title' => $video['title'],
                    'thumbnail_url' => $video['thumbnail_url'],
                    'duration_seconds' => $video['duration_seconds'],
                    'is_short' => $video['is_short'],
                    'view_count' => $video['view_count'],
                    'like_count' => $video['like_count'],
                    'views_to_subs_ratio' => $ratio,
                    'is_outlier' => $this->scoringService->isOutlier($ratio),
                    'published_at' => Carbon::parse($video['published_at'])->utc(),
                ]);

                $createdSnapshots->push($snapshot);
            }
        }

        $summary = $this->scoringService->computeNicheSummary($createdSnapshots);

        return $this->nicheRepository->update($niche, [
            ...$summary,
            'last_refreshed_at' => now('UTC'),
        ]);
    }

    private function mapFormatToApiDurationHint(string $videoFormat): ?string
    {
        return $videoFormat === 'shorts' ? 'short' : null;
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
