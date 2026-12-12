<?php

namespace App\Repositories;

use App\Models\DiscoveryRun;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<DiscoveryRun>
 */
class DiscoveryRunRepository extends BaseRepository
{
    public function __construct(DiscoveryRun $model)
    {
        parent::__construct($model);
    }

    public function findByParams(string $market, string $styleKey, int $periodDays, string $videoFormat): ?DiscoveryRun
    {
        return $this->firstWhere([
            'market' => $market,
            'style_key' => $styleKey,
            'period_days' => $periodDays,
            'video_format' => $videoFormat,
        ]);
    }

    /**
     * @return Collection<int, DiscoveryRun>
     */
    public function getRecent(int $limit = 6): Collection
    {
        return $this->newQuery()
            ->whereNotNull('last_refreshed_at')
            ->orderByDesc('last_refreshed_at')
            ->limit($limit)
            ->get();
    }
}
