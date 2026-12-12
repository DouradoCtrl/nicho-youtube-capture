<?php

namespace App\Repositories;

use App\Models\VideoSnapshot;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<VideoSnapshot>
 */
class VideoSnapshotRepository extends BaseRepository
{
    public function __construct(VideoSnapshot $model)
    {
        parent::__construct($model);
    }

    /**
     * @return Collection<int, VideoSnapshot>
     */
    public function getForNiche(
        int $nicheId,
        string $marketFilter = 'all',
        bool $outliersOnly = false,
        string $sortBy = 'ratio',
    ): Collection {
        $query = $this->newQuery()
            ->with('channel')
            ->where('niche_id', $nicheId)
            ->where('source', VideoSnapshot::SOURCE_NICHE_SEARCH);

        if (in_array($marketFilter, [VideoSnapshot::MARKET_BR, VideoSnapshot::MARKET_INTL], true)) {
            $query->where('market', $marketFilter);
        }

        if ($outliersOnly) {
            $query->where('is_outlier', true);
        }

        match ($sortBy) {
            'views' => $query->orderByDesc('view_count'),
            'recent' => $query->orderByDesc('published_at'),
            default => $query->orderByRaw('views_to_subs_ratio IS NULL ASC')->orderByDesc('views_to_subs_ratio')->orderByDesc('view_count'),
        };

        return $query->get();
    }

    /**
     * @return Collection<int, VideoSnapshot>
     */
    public function getForCompetitorXray(int $channelId): Collection
    {
        return $this->newQuery()
            ->where('channel_id', $channelId)
            ->where('source', VideoSnapshot::SOURCE_COMPETITOR_XRAY)
            ->orderByDesc('published_at')
            ->get();
    }

    public function deleteForNiche(int $nicheId): int
    {
        return (int) $this->newQuery()
            ->where('niche_id', $nicheId)
            ->where('source', VideoSnapshot::SOURCE_NICHE_SEARCH)
            ->delete();
    }

    public function deleteForCompetitorXray(int $channelId): int
    {
        return (int) $this->newQuery()
            ->where('channel_id', $channelId)
            ->where('source', VideoSnapshot::SOURCE_COMPETITOR_XRAY)
            ->delete();
    }

    /**
     * @return Collection<int, VideoSnapshot>
     */
    public function getForDiscoveryRun(
        int $discoveryRunId,
        ?int $maxChannelAgeMonths = null,
        ?int $maxSubscribers = null,
        bool $outliersOnly = false,
        string $sortBy = 'ratio',
    ): Collection {
        $query = $this->newQuery()
            ->with('channel')
            ->where('discovery_run_id', $discoveryRunId)
            ->where('source', VideoSnapshot::SOURCE_DISCOVERY);

        if ($outliersOnly) {
            $query->where('is_outlier', true);
        }

        if ($maxChannelAgeMonths !== null) {
            $cutoff = now('UTC')->subMonths($maxChannelAgeMonths);
            $query->whereHas('channel', fn ($builder) => $builder
                ->whereNotNull('channel_published_at')
                ->where('channel_published_at', '>=', $cutoff));
        }

        if ($maxSubscribers !== null) {
            $query->whereHas('channel', fn ($builder) => $builder
                ->whereNotNull('subscriber_count')
                ->where('subscriber_count', '<=', $maxSubscribers));
        }

        if ($sortBy === 'views') {
            $query->orderByDesc('view_count');
        } elseif ($sortBy === 'newest_channel') {
            $query->leftJoin('channels', 'video_snapshots.channel_id', '=', 'channels.id')
                ->select('video_snapshots.*')
                ->orderByRaw('channels.channel_published_at IS NULL ASC')
                ->orderByDesc('channels.channel_published_at')
                ->orderByDesc('video_snapshots.views_to_subs_ratio');
        } else {
            $query->orderByRaw('views_to_subs_ratio IS NULL ASC')
                ->orderByDesc('views_to_subs_ratio')
                ->orderByDesc('view_count');
        }

        return $query->get();
    }

    public function deleteForDiscoveryRun(int $discoveryRunId): int
    {
        return (int) $this->newQuery()
            ->where('discovery_run_id', $discoveryRunId)
            ->where('source', VideoSnapshot::SOURCE_DISCOVERY)
            ->delete();
    }
}
