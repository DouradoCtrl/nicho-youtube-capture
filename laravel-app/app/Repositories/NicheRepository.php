<?php

namespace App\Repositories;

use App\Models\Niche;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Niche>
 */
class NicheRepository extends BaseRepository
{
    public function __construct(Niche $model)
    {
        parent::__construct($model);
    }

    public function findBySearchParams(string $queryPt, ?string $queryEn, int $periodDays, string $videoFormat): ?Niche
    {
        $query = $this->newQuery()
            ->where('query_pt', mb_strtolower(trim($queryPt)))
            ->where('period_days', $periodDays)
            ->where('video_format', $videoFormat);

        if ($queryEn === null || trim($queryEn) === '') {
            $query->whereNull('query_en');
        } else {
            $query->where('query_en', mb_strtolower(trim($queryEn)));
        }

        return $query->first();
    }

    /**
     * @return Collection<int, Niche>
     */
    public function getSaved(): Collection
    {
        return $this->newQuery()
            ->where('is_saved', true)
            ->withCount('channels')
            ->orderByDesc('opportunity_score')
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, Niche>
     */
    public function getRecent(int $limit = 6): Collection
    {
        return $this->newQuery()
            ->orderByDesc('last_refreshed_at')
            ->limit($limit)
            ->get();
    }
}
