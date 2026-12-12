<?php

namespace App\Services\Competitors;

use App\Models\Channel;
use App\Models\VideoSnapshot;
use App\Repositories\ChannelRepository;
use App\Repositories\CompetitorRankingRepository;
use App\Repositories\VideoSnapshotRepository;
use App\Services\Niches\OpportunityScoringService;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class CompetitorAnalysisService
{
    public const TARGET_TIMEZONE = 'America/Sao_Paulo';

    public const MAX_XRAY_VIDEOS = 50;

    public const SMALL_SAMPLE_THRESHOLD = 5;

    public function __construct(
        private ChannelRepository $channelRepository,
        private VideoSnapshotRepository $videoSnapshotRepository,
        private CompetitorRankingRepository $rankingRepository,
        private YouTubeApiService $youTubeApiService,
        private OpportunityScoringService $scoringService,
    ) {}

    /**
     * @return array{
     *     channel: Channel,
     *     from_cache: bool,
     *     videos: Collection<int, VideoSnapshot>,
     *     top_videos: \Illuminate\Support\Collection<int, VideoSnapshot>,
     *     day_distribution: list<array{day: string, label: string, count: int, percentage: float}>,
     *     hour_distribution: list<array{hour: int, label: string, count: int, is_peak: bool}>,
     *     avg_recent_views: int,
     *     weekly_upload_frequency: float,
     *     is_small_sample: bool,
     *     peak_day: string|null,
     *     peak_hour: string|null
     * }
     */
    public function getOrFetchXray(Channel $channel, bool $forceRefresh = false): array
    {
        $fromCache = true;

        if ($forceRefresh || $channel->last_xray_at === null) {
            $channel = $this->fetchAndStoreXray($channel);
            $fromCache = false;
        }

        $videos = $this->videoSnapshotRepository->getForCompetitorXray($channel->id);

        return [
            'channel' => $channel,
            'from_cache' => $fromCache,
            ...$this->buildAnalytics($channel, $videos),
        ];
    }

    /**
     * @return array{
     *     videos: Collection<int, VideoSnapshot>,
     *     top_videos: \Illuminate\Support\Collection<int, VideoSnapshot>,
     *     day_distribution: list<array{day: string, label: string, count: int, percentage: float}>,
     *     hour_distribution: list<array{hour: int, label: string, count: int, is_peak: bool}>,
     *     avg_recent_views: int,
     *     weekly_upload_frequency: float,
     *     is_small_sample: bool,
     *     peak_day: string|null,
     *     peak_hour: string|null
     * }
     */
    public function getCachedAnalytics(Channel $channel): array
    {
        $videos = $this->videoSnapshotRepository->getForCompetitorXray($channel->id);

        return $this->buildAnalytics($channel, $videos);
    }

    public function toggleFavorite(Channel $channel, ?int $nicheId = null): Channel
    {
        $updated = $this->channelRepository->update($channel, [
            'is_favorite' => ! $channel->is_favorite,
        ]);

        if ($updated->is_favorite && $nicheId !== null) {
            $this->channelRepository->attachToNiche($updated, $nicheId);
        }

        return $updated;
    }

    public function updateNotes(Channel $channel, ?string $notes): Channel
    {
        return $this->channelRepository->update($channel, [
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);
    }

    /**
     * @return Collection<int, Channel>
     */
    public function getFavorites(?int $nicheId = null): Collection
    {
        return $this->channelRepository->getFavorites($nicheId);
    }

    public function findChannel(int $channelId): ?Channel
    {
        return $this->channelRepository->find($channelId);
    }

    /**
     * Smart channel search supporting @handle, handle without @, YouTube URL, UC... ID, or free text.
     *
     * @return list<array{
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url: string|null,
     *     thumbnail_url: string|null,
     *     country: string|null,
     *     uploads_playlist_id: string|null,
     *     subscriber_count: int|null,
     *     view_count: int,
     *     video_count: int,
     *     channel_published_at: string|null,
     *     already_saved: bool
     * }>
     */
    public function searchChannels(string $rawInput): array
    {
        $input = trim($rawInput);
        if ($input === '') {
            return [];
        }

        $favoriteIds = $this->channelRepository->getFavoriteYouTubeIds();
        $found = [];

        $parsed = $this->parseChannelInput($input);

        if ($parsed['type'] === 'channel_id') {
            $details = $this->youTubeApiService->getChannelsDetails([$parsed['value']]);
            $found = array_values($details);
        } elseif ($parsed['type'] === 'handle') {
            $channel = $this->youTubeApiService->getChannelByHandle($parsed['value']);
            if ($channel !== null) {
                $found = [$channel];
            }
        } elseif ($parsed['type'] === 'handle_or_query') {
            $channel = $this->youTubeApiService->getChannelByHandle($parsed['value']);
            if ($channel !== null) {
                $found = [$channel];
            } else {
                $channelIds = $this->youTubeApiService->searchChannelIds($parsed['value']);
                $found = array_values($this->youTubeApiService->getChannelsDetails($channelIds));
            }
        } else {
            $channelIds = $this->youTubeApiService->searchChannelIds($parsed['value']);
            $found = array_values($this->youTubeApiService->getChannelsDetails($channelIds));
        }

        return array_map(
            static fn (array $item): array => [
                ...$item,
                'already_saved' => in_array($item['youtube_channel_id'], $favoriteIds, true),
            ],
            $found,
        );
    }

    /**
     * @param  array{
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url?: string|null,
     *     thumbnail_url?: string|null,
     *     country?: string|null,
     *     uploads_playlist_id?: string|null,
     *     subscriber_count?: int|null,
     *     view_count?: int,
     *     video_count?: int,
     *     channel_published_at?: string|null
     * }  $channelData
     * @param  list<int>  $nicheIds
     */
    public function saveSearchedChannel(array $channelData, array $nicheIds = []): Channel
    {
        $channel = $this->channelRepository->upsertByYouTubeId(
            $channelData['youtube_channel_id'],
            [
                'title' => $channelData['title'],
                'custom_url' => $channelData['custom_url'] ?? null,
                'thumbnail_url' => $channelData['thumbnail_url'] ?? null,
                'country' => $channelData['country'] ?? null,
                'uploads_playlist_id' => $channelData['uploads_playlist_id'] ?? null,
                'subscriber_count' => $channelData['subscriber_count'] ?? null,
                'view_count' => $channelData['view_count'] ?? 0,
                'video_count' => $channelData['video_count'] ?? 0,
                'channel_published_at' => isset($channelData['channel_published_at']) && $channelData['channel_published_at'] !== ''
                    ? Carbon::parse($channelData['channel_published_at'])->utc()
                    : null,
                'is_favorite' => true,
            ],
        );

        $this->channelRepository->syncNiches($channel, $nicheIds);

        return $channel->load('niches');
    }

    public function removeFromFavorites(Channel $channel): Channel
    {
        $this->channelRepository->syncNiches($channel, []);
        $this->videoSnapshotRepository->deleteForCompetitorXray($channel->id);
        $this->rankingRepository->deleteForChannel($channel->id);

        return $this->channelRepository->update($channel, [
            'is_favorite' => false,
            'last_xray_at' => null,
            'weekly_upload_frequency' => null,
            'notes' => null,
        ]);
    }

    /**
     * @param  list<int>  $nicheIds
     */
    public function syncChannelNiches(Channel $channel, array $nicheIds, ?string $notes = null): Channel
    {
        $this->channelRepository->syncNiches($channel, $nicheIds);

        $updated = $this->channelRepository->update($channel, [
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);

        return $updated->load('niches');
    }

    /**
     * @return array{type: 'channel_id'|'handle'|'handle_or_query'|'query', value: string}
     */
    private function parseChannelInput(string $input): array
    {
        if (preg_match('~youtube\.com/channel/(UC[A-Za-z0-9_-]{22})~i', $input, $matches) === 1) {
            return ['type' => 'channel_id', 'value' => $matches[1]];
        }

        if (preg_match('~youtube\.com/@([A-Za-z0-9._-]+)~i', $input, $matches) === 1) {
            return ['type' => 'handle', 'value' => '@'.$matches[1]];
        }

        if (preg_match('/^UC[A-Za-z0-9_-]{22}$/', $input) === 1) {
            return ['type' => 'channel_id', 'value' => $input];
        }

        if (str_starts_with($input, '@')) {
            return ['type' => 'handle', 'value' => $input];
        }

        if (preg_match('/^[A-Za-z0-9._-]{3,30}$/', $input) === 1) {
            return ['type' => 'handle_or_query', 'value' => $input];
        }

        return ['type' => 'query', 'value' => $input];
    }

    /**
     * @param  Collection<int, VideoSnapshot>  $videos
     * @return array{
     *     videos: Collection<int, VideoSnapshot>,
     *     top_videos: \Illuminate\Support\Collection<int, VideoSnapshot>,
     *     day_distribution: list<array{day: string, label: string, count: int, percentage: float}>,
     *     hour_distribution: list<array{hour: int, label: string, count: int, is_peak: bool}>,
     *     avg_recent_views: int,
     *     weekly_upload_frequency: float,
     *     is_small_sample: bool,
     *     peak_day: string|null,
     *     peak_hour: string|null
     * }
     */
    public function buildAnalytics(Channel $channel, Collection $videos): array
    {
        $dayLabels = [
            1 => ['day' => 'Mon', 'label' => 'Seg'],
            2 => ['day' => 'Tue', 'label' => 'Ter'],
            3 => ['day' => 'Wed', 'label' => 'Qua'],
            4 => ['day' => 'Thu', 'label' => 'Qui'],
            5 => ['day' => 'Fri', 'label' => 'Sex'],
            6 => ['day' => 'Sat', 'label' => 'Sáb'],
            7 => ['day' => 'Sun', 'label' => 'Dom'],
        ];

        $dayCounts = array_fill(1, 7, 0);
        $hourCounts = array_fill(0, 24, 0);

        foreach ($videos as $video) {
            $brt = Carbon::parse($video->published_at)->setTimezone(self::TARGET_TIMEZONE);
            $dayCounts[$brt->dayOfWeekIso]++;
            $hourCounts[$brt->hour]++;
        }

        $totalVideos = $videos->count();
        $dayDistribution = [];
        $maxDayCount = max($dayCounts);
        $peakDay = null;

        foreach ($dayLabels as $isoDay => $meta) {
            $count = $dayCounts[$isoDay];
            if ($maxDayCount > 0 && $count === $maxDayCount && $peakDay === null) {
                $peakDay = $meta['label'];
            }

            $dayDistribution[] = [
                'day' => $meta['day'],
                'label' => $meta['label'],
                'count' => $count,
                'percentage' => $totalVideos > 0 ? round(($count / $totalVideos) * 100, 1) : 0.0,
            ];
        }

        $maxHourCount = max($hourCounts);
        $hourDistribution = [];
        $peakHour = null;

        foreach ($hourCounts as $hour => $count) {
            $isPeak = $maxHourCount > 0 && $count === $maxHourCount;
            $label = sprintf('%02dh', $hour);

            if ($isPeak && $peakHour === null) {
                $peakHour = $label;
            }

            $hourDistribution[] = [
                'hour' => $hour,
                'label' => $label,
                'count' => $count,
                'is_peak' => $isPeak,
            ];
        }

        $frequency = $this->calculateWeeklyUploadFrequency($videos);
        $avgRecentViews = $totalVideos > 0 ? (int) round((float) $videos->avg('view_count')) : 0;
        $topVideos = $videos->sortByDesc('view_count')->values()->take(12);

        return [
            'videos' => $videos,
            'top_videos' => $topVideos,
            'day_distribution' => $dayDistribution,
            'hour_distribution' => $hourDistribution,
            'avg_recent_views' => $avgRecentViews,
            'weekly_upload_frequency' => $frequency,
            'is_small_sample' => $totalVideos < self::SMALL_SAMPLE_THRESHOLD,
            'peak_day' => $peakDay,
            'peak_hour' => $peakHour,
        ];
    }

    /**
     * @param  Collection<int, VideoSnapshot>  $videos
     */
    public function calculateWeeklyUploadFrequency(Collection $videos): float
    {
        $count = $videos->count();
        if ($count === 0) {
            return 0.0;
        }

        if ($count === 1) {
            return 1.0;
        }

        $newest = Carbon::parse($videos->max('published_at'));
        $oldest = Carbon::parse($videos->min('published_at'));
        $daysSpan = max(7, (float) $oldest->diffInDays($newest));

        return round($count / ($daysSpan / 7.0), 2);
    }

    private function fetchAndStoreXray(Channel $channel): Channel
    {
        $channelDetailsMap = $this->youTubeApiService->getChannelsDetails([$channel->youtube_channel_id]);
        $details = $channelDetailsMap[$channel->youtube_channel_id] ?? null;

        if ($details !== null) {
            $channel = $this->channelRepository->update($channel, [
                'title' => $details['title'],
                'custom_url' => $details['custom_url'],
                'thumbnail_url' => $details['thumbnail_url'],
                'country' => $details['country'],
                'uploads_playlist_id' => $details['uploads_playlist_id'],
                'subscriber_count' => $details['subscriber_count'],
                'view_count' => $details['view_count'],
                'video_count' => $details['video_count'],
                'channel_published_at' => $details['channel_published_at'] !== null
                    ? Carbon::parse($details['channel_published_at'])->utc()
                    : $channel->channel_published_at,
            ]);
        }

        $uploadsPlaylistId = $channel->uploads_playlist_id;
        $this->videoSnapshotRepository->deleteForCompetitorXray($channel->id);

        if ($uploadsPlaylistId !== null && $uploadsPlaylistId !== '') {
            $videoIds = $this->youTubeApiService->getUploadsPlaylistVideoIds(
                $uploadsPlaylistId,
                self::MAX_XRAY_VIDEOS,
            );

            $videosDetails = $this->youTubeApiService->getVideosDetails($videoIds);

            foreach ($videosDetails as $video) {
                $ratio = $this->scoringService->calculateViewsToSubscribersRatio(
                    $video['view_count'],
                    $channel->subscriber_count,
                );

                $this->videoSnapshotRepository->create([
                    'youtube_video_id' => $video['youtube_video_id'],
                    'niche_id' => null,
                    'channel_id' => $channel->id,
                    'source' => VideoSnapshot::SOURCE_COMPETITOR_XRAY,
                    'market' => $channel->country === 'BR' ? VideoSnapshot::MARKET_BR : VideoSnapshot::MARKET_INTL,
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
            }
        }

        $videos = $this->videoSnapshotRepository->getForCompetitorXray($channel->id);
        $frequency = $this->calculateWeeklyUploadFrequency($videos);

        return $this->channelRepository->update($channel, [
            'weekly_upload_frequency' => $frequency,
            'last_xray_at' => now('UTC'),
        ]);
    }
}
