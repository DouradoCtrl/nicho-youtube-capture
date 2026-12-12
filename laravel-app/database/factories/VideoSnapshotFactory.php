<?php

namespace Database\Factories;

use App\Models\Channel;
use App\Models\Niche;
use App\Models\VideoSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoSnapshot>
 */
class VideoSnapshotFactory extends Factory
{
    protected $model = VideoSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $views = fake()->numberBetween(1000, 300000);

        return [
            'youtube_video_id' => fake()->unique()->regexify('[A-Za-z0-9_-]{11}'),
            'niche_id' => Niche::factory(),
            'channel_id' => Channel::factory(),
            'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
            'market' => fake()->randomElement([VideoSnapshot::MARKET_BR, VideoSnapshot::MARKET_INTL]),
            'title' => fake()->sentence(6),
            'thumbnail_url' => 'https://i.ytimg.com/vi/example/hqdefault.jpg',
            'duration_seconds' => fake()->numberBetween(180, 1800),
            'is_short' => false,
            'view_count' => $views,
            'like_count' => (int) ($views * 0.05),
            'views_to_subs_ratio' => fake()->randomFloat(2, 0.2, 8.0),
            'is_outlier' => false,
            'published_at' => now('UTC')->subDays(fake()->numberBetween(1, 25)),
        ];
    }
}
