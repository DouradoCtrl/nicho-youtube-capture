<?php

namespace App\Services\YouTube;

use App\Models\DailyQuotaUsage;
use App\Repositories\DailyQuotaUsageRepository;

class QuotaTrackingService
{
    public const COST_SEARCH_LIST = 100;

    public const COST_DETAIL_LIST = 1;

    public function __construct(private DailyQuotaUsageRepository $quotaRepository) {}

    public function getTodayUsage(): DailyQuotaUsage
    {
        $today = now('America/Sao_Paulo')->toDateString();
        $limit = (int) config('services.youtube.daily_quota_limit', 10000);

        return $this->quotaRepository->getOrCreateForDate($today, $limit);
    }

    public function recordSearchCall(): DailyQuotaUsage
    {
        $usage = $this->getTodayUsage();

        return $this->quotaRepository->update($usage, [
            'units_used' => $usage->units_used + self::COST_SEARCH_LIST,
            'search_calls' => $usage->search_calls + 1,
        ]);
    }

    public function recordDetailCall(): DailyQuotaUsage
    {
        $usage = $this->getTodayUsage();

        return $this->quotaRepository->update($usage, [
            'units_used' => $usage->units_used + self::COST_DETAIL_LIST,
            'detail_calls' => $usage->detail_calls + 1,
        ]);
    }

    public function getUsagePercentage(): float
    {
        $usage = $this->getTodayUsage();

        if ($usage->daily_limit <= 0) {
            return 0.0;
        }

        return min(100.0, round(($usage->units_used / $usage->daily_limit) * 100, 1));
    }
}
