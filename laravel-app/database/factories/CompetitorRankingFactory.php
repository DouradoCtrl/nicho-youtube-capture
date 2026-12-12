<?php

namespace Database\Factories;

use App\Models\Channel;
use App\Models\CompetitorRanking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompetitorRanking>
 */
class CompetitorRankingFactory extends Factory
{
    protected $model = CompetitorRanking::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel_id' => Channel::factory(),
            'market' => CompetitorRanking::MARKET_GLOBAL,
            'query_used' => fake()->words(2, true),
            'last_refreshed_at' => now('UTC'),
        ];
    }
}
