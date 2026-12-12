<?php

namespace App\Repositories;

use App\Models\Channel;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Channel>
 */
class ChannelRepository extends BaseRepository
{
    public function __construct(Channel $model)
    {
        parent::__construct($model);
    }

    public function findByYouTubeId(string $youtubeChannelId): ?Channel
    {
        return $this->firstWhere(['youtube_channel_id' => $youtubeChannelId]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByYouTubeId(string $youtubeChannelId, array $attributes): Channel
    {
        return $this->updateOrCreate(
            ['youtube_channel_id' => $youtubeChannelId],
            $attributes,
        );
    }

    /**
     * @return Collection<int, Channel>
     */
    public function getFavorites(?int $nicheId = null): Collection
    {
        $query = $this->newQuery()
            ->where('is_favorite', true)
            ->with('niches')
            ->orderByDesc('subscriber_count');

        if ($nicheId !== null) {
            $query->whereHas('niches', fn ($builder) => $builder->where('niches.id', $nicheId));
        }

        return $query->get();
    }

    public function attachToNiche(Channel $channel, int $nicheId): void
    {
        $channel->niches()->syncWithoutDetaching([$nicheId]);
    }

    /**
     * @param  list<int>  $nicheIds
     */
    public function syncNiches(Channel $channel, array $nicheIds): void
    {
        $channel->niches()->sync($nicheIds);
    }

    /**
     * @return list<string>
     */
    public function getFavoriteYouTubeIds(): array
    {
        /** @var list<string> $ids */
        $ids = $this->newQuery()
            ->where('is_favorite', true)
            ->pluck('youtube_channel_id')
            ->values()
            ->all();

        return $ids;
    }
}
