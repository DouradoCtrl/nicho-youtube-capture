<?php

namespace App\Services\Niches;

use App\Models\VideoSnapshot;
use Illuminate\Support\Collection;

class OpportunityScoringService
{
    public const OUTLIER_THRESHOLD = 2.0;

    public const OUTLIER_WEIGHT = 0.60;

    public const MARKET_GAP_WEIGHT = 0.40;

    public function calculateViewsToSubscribersRatio(int $views, ?int $subscribers): ?float
    {
        if ($subscribers === null || $subscribers <= 0) {
            return null;
        }

        return round($views / $subscribers, 2);
    }

    public function isOutlier(?float $viewsToSubsRatio): bool
    {
        return $viewsToSubsRatio !== null && $viewsToSubsRatio >= self::OUTLIER_THRESHOLD;
    }

    /**
     * @param  Collection<int, VideoSnapshot>  $videos
     * @return array{
     *     opportunity_score: int,
     *     outlier_rate: float,
     *     market_gap_score: int,
     *     avg_multiplier: float,
     *     br_video_count: int,
     *     intl_video_count: int,
     *     br_avg_views: int,
     *     intl_avg_views: int
     * }
     */
    public function computeNicheSummary(Collection $videos): array
    {
        $brVideos = $videos->where('market', VideoSnapshot::MARKET_BR);
        $intlVideos = $videos->where('market', VideoSnapshot::MARKET_INTL);

        $brCount = $brVideos->count();
        $intlCount = $intlVideos->count();

        $brAvgViews = $brCount > 0 ? (int) round((float) $brVideos->avg('view_count')) : 0;
        $intlAvgViews = $intlCount > 0 ? (int) round((float) $intlVideos->avg('view_count')) : 0;

        $scorable = $videos->filter(fn (VideoSnapshot $v): bool => $v->views_to_subs_ratio !== null);
        $scorableCount = $scorable->count();

        $outlierCount = $scorable->filter(fn (VideoSnapshot $v): bool => $v->is_outlier)->count();
        $outlierRate = $scorableCount > 0 ? round(($outlierCount / $scorableCount) * 100, 2) : 0.0;
        $avgMultiplier = $scorableCount > 0 ? round((float) $scorable->avg('views_to_subs_ratio'), 2) : 0.0;

        $marketGapScore = $this->calculateMarketGapScore($brCount, $intlCount, $brAvgViews, $intlAvgViews);
        $opportunityScore = (int) min(
            100,
            max(0, round(($outlierRate * self::OUTLIER_WEIGHT) + ($marketGapScore * self::MARKET_GAP_WEIGHT)))
        );

        return [
            'opportunity_score' => $opportunityScore,
            'outlier_rate' => $outlierRate,
            'market_gap_score' => $marketGapScore,
            'avg_multiplier' => $avgMultiplier,
            'br_video_count' => $brCount,
            'intl_video_count' => $intlCount,
            'br_avg_views' => $brAvgViews,
            'intl_avg_views' => $intlAvgViews,
        ];
    }

    public function calculateMarketGapScore(int $brCount, int $intlCount, int $brAvgViews, int $intlAvgViews): int
    {
        if ($intlCount === 0 || $intlAvgViews <= 0) {
            return 0;
        }

        if ($brCount === 0) {
            return 100;
        }

        $ratio = $intlAvgViews / max($brAvgViews, 1);

        return (int) min(100, max(0, round(($ratio / 3.0) * 100)));
    }
}
