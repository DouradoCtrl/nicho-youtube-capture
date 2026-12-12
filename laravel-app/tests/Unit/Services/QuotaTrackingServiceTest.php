<?php

use App\Services\YouTube\QuotaTrackingService;

it('tracks search and detail quota units and computes usage percentage', function (): void {
    config()->set('services.youtube.daily_quota_limit', 10000);

    $service = app(QuotaTrackingService::class);

    expect($service->getTodayUsage()->units_used)->toBe(0);

    $service->recordSearchCall();
    $service->recordSearchCall();
    $service->recordDetailCall();
    $service->recordDetailCall();

    $usage = $service->getTodayUsage();
    expect($usage->units_used)->toBe(202);
    expect($usage->search_calls)->toBe(2);
    expect($usage->detail_calls)->toBe(2);
    expect($service->getUsagePercentage())->toBe(2.0);
});
