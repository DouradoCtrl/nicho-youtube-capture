<?php

namespace Database\Factories;

use App\Models\Channel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Channel>
 */
class ChannelFactory extends Factory
{
    protected $model = Channel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $channelId = 'UC'.fake()->unique()->regexify('[A-Za-z0-9_-]{22}');

        return [
            'youtube_channel_id' => $channelId,
            'title' => fake()->company().' Channel',
            'custom_url' => '@'.fake()->unique()->userName(),
            'thumbnail_url' => 'https://yt3.ggpht.com/example-avatar.jpg',
            'country' => fake()->randomElement(['BR', 'US']),
            'uploads_playlist_id' => 'UU'.substr($channelId, 2),
            'subscriber_count' => fake()->numberBetween(500, 250000),
            'view_count' => fake()->numberBetween(10000, 5000000),
            'video_count' => fake()->numberBetween(10, 400),
            'weekly_upload_frequency' => fake()->randomFloat(2, 0.5, 7.0),
            'is_favorite' => false,
            'notes' => null,
            'last_xray_at' => null,
        ];
    }
}
