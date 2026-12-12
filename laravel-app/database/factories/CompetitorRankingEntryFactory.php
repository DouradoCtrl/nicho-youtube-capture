<?php

namespace Database\Factories;

use App\Models\CompetitorRanking;
use App\Models\CompetitorRankingEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompetitorRankingEntry>
 */
class CompetitorRankingEntryFactory extends Factory
{
    protected $model = CompetitorRankingEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subs = fake()->numberBetween(5000, 500000);
        $avgViews = fake()->numberBetween(5000, 300000);
        $videos = fake()->numberBetween(20, 400);

        return [
            'competitor_ranking_id' => CompetitorRanking::factory(),
            'youtube_channel_id' => 'UC'.fake()->unique()->regexify('[A-Za-z0-9_-]{22}'),
            'title' => fake()->company().' TV',
            'custom_url' => '@'.fake()->unique()->userName(),
            'thumbnail_url' => 'https://yt3.ggpht.com/example.jpg',
            'country' => fake()->randomElement(['BR', 'US']),
            'uploads_playlist_id' => 'UU'.fake()->regexify('[A-Za-z0-9_-]{22}'),
            'subscriber_count' => $subs,
            'view_count' => $avgViews * $videos,
            'video_count' => $videos,
            'avg_views_per_video' => $avgViews,
            'potential_ratio' => round($avgViews / $subs, 2),
            'is_base_channel' => false,
        ];
    }
}
