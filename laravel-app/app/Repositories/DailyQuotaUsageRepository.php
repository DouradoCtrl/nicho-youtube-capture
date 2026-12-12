<?php

namespace App\Repositories;

use App\Models\DailyQuotaUsage;

/**
 * @extends BaseRepository<DailyQuotaUsage>
 */
class DailyQuotaUsageRepository extends BaseRepository
{
    public function __construct(DailyQuotaUsage $model)
    {
        parent::__construct($model);
    }

    public function getOrCreateForDate(string $usageDate, int $dailyLimit = 10000): DailyQuotaUsage
    {
        return $this->updateOrCreate(
            ['usage_date' => $usageDate],
            ['daily_limit' => $dailyLimit],
        );
    }
}
