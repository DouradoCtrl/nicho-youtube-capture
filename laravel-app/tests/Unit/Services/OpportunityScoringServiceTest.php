<?php

use App\Models\VideoSnapshot;
use App\Services\Niches\OpportunityScoringService;

it('calculates views to subscribers ratio safely and flags outliers at 2.0x', function (): void {
    $service = new OpportunityScoringService;

    expect($service->calculateViewsToSubscribersRatio(20000, 10000))->toBe(2.0);
    expect($service->calculateViewsToSubscribersRatio(5000, 10000))->toBe(0.5);
    expect($service->calculateViewsToSubscribersRatio(50000, 0))->toBeNull();
    expect($service->calculateViewsToSubscribersRatio(50000, null))->toBeNull();

    expect($service->isOutlier(2.0))->toBeTrue();
    expect($service->isOutlier(1.99))->toBeFalse();
    expect($service->isOutlier(null))->toBeFalse();
});

it('computes composite 60/40 opportunity score and handles empty BR market as 100% gap', function (): void {
    $service = new OpportunityScoringService;

    $videos = collect([
        new VideoSnapshot([
            'market' => VideoSnapshot::MARKET_INTL,
            'view_count' => 100000,
            'views_to_subs_ratio' => 4.0,
            'is_outlier' => true,
        ]),
        new VideoSnapshot([
            'market' => VideoSnapshot::MARKET_INTL,
            'view_count' => 80000,
            'views_to_subs_ratio' => 1.0,
            'is_outlier' => false,
        ]),
        new VideoSnapshot([
            'market' => VideoSnapshot::MARKET_INTL,
            'view_count' => 50000,
            'views_to_subs_ratio' => null,
            'is_outlier' => false,
        ]),
    ]);

    $summary = $service->computeNicheSummary($videos);

    // 1 of 2 scorable videos is outlier => 50% outlier_rate; 0 BR + positive INTL => 100% gap_score
    // Opportunity Score = round(50 * 0.6 + 100 * 0.4) = 70
    expect($summary['outlier_rate'])->toBe(50.0);
    expect($summary['market_gap_score'])->toBe(100);
    expect($summary['opportunity_score'])->toBe(70);
    expect($summary['avg_multiplier'])->toBe(2.5);
    expect($summary['br_video_count'])->toBe(0);
    expect($summary['intl_video_count'])->toBe(3);
});

it('returns zero market gap when international market has no results', function (): void {
    $service = new OpportunityScoringService;

    expect($service->calculateMarketGapScore(10, 0, 15000, 0))->toBe(0);
    expect($service->calculateMarketGapScore(10, 10, 10000, 30000))->toBe(100);
    expect($service->calculateMarketGapScore(10, 10, 10000, 15000))->toBe(50);
});
