<?php

namespace Database\Factories;

use App\Models\DiscoveryRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscoveryRun>
 */
class DiscoveryRunFactory extends Factory
{
    protected $model = DiscoveryRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'market' => 'US',
            'style_key' => 'explainers',
            'period_days' => 14,
            'video_format' => 'long',
            'video_count' => 10,
            'new_channel_count' => 3,
            'outlier_count' => 5,
            'top_multiplier' => 8.5,
            'last_refreshed_at' => now('UTC'),
        ];
    }
}
