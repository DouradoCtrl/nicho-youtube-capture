<?php

namespace App\Repositories;

use App\Models\CompetitorRanking;
use App\Models\CompetitorRankingEntry;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<CompetitorRanking>
 */
class CompetitorRankingRepository extends BaseRepository
{
    public function __construct(CompetitorRanking $model)
    {
        parent::__construct($model);
    }

    public function findForChannelAndMarket(int $channelId, string $market): ?CompetitorRanking
    {
        return $this->newQuery()
            ->with('entries')
            ->where('channel_id', $channelId)
            ->where('market', $market)
            ->first();
    }

    /**
     * @return Collection<int, CompetitorRanking>
     */
    public function getAllForChannel(int $channelId): Collection
    {
        return $this->newQuery()
            ->with('entries')
            ->where('channel_id', $channelId)
            ->get();
    }

    public function upsertForChannelAndMarket(int $channelId, string $market, string $queryUsed): CompetitorRanking
    {
        return $this->updateOrCreate(
            [
                'channel_id' => $channelId,
                'market' => $market,
            ],
            [
                'query_used' => $queryUsed,
                'last_refreshed_at' => now('UTC'),
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    public function replaceEntries(CompetitorRanking $ranking, array $entries): CompetitorRanking
    {
        $ranking->entries()->delete();

        if ($entries !== []) {
            $ranking->entries()->createMany($entries);
        }

        return $ranking->load('entries');
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    public function mergeEntries(CompetitorRanking $ranking, array $entries): CompetitorRanking
    {
        foreach ($entries as $entry) {
            $ranking->entries()->updateOrCreate(
                ['youtube_channel_id' => $entry['youtube_channel_id']],
                $entry,
            );
        }

        return $ranking->load('entries');
    }

    public function findEntry(int $entryId): ?CompetitorRankingEntry
    {
        return CompetitorRankingEntry::query()->find($entryId);
    }

    public function deleteForChannel(int $channelId): int
    {
        return (int) $this->newQuery()
            ->where('channel_id', $channelId)
            ->delete();
    }
}
