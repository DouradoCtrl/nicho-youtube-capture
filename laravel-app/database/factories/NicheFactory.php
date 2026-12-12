<?php

namespace Database\Factories;

use App\Models\Niche;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Niche>
 */
class NicheFactory extends Factory
{
    protected $model = Niche::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'query_pt' => fake()->unique()->words(2, true),
            'query_en' => fake()->words(2, true),
            'period_days' => 30,
            'video_format' => 'long',
            'is_saved' => false,
            'notes' => null,
            'opportunity_score' => fake()->numberBetween(10, 95),
            'outlier_rate' => fake()->randomFloat(2, 0, 100),
            'market_gap_score' => fake()->numberBetween(0, 100),
            'avg_multiplier' => fake()->randomFloat(2, 0.2, 12.0),
            'br_video_count' => fake()->numberBetween(1, 25),
            'intl_video_count' => fake()->numberBetween(1, 25),
            'br_avg_views' => fake()->numberBetween(1000, 50000),
            'intl_avg_views' => fake()->numberBetween(5000, 250000),
            'last_refreshed_at' => now('UTC'),
        ];
    }
}
