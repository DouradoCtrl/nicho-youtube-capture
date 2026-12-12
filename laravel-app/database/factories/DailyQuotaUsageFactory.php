<?php

namespace Database\Factories;

use App\Models\DailyQuotaUsage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyQuotaUsage>
 */
class DailyQuotaUsageFactory extends Factory
{
    protected $model = DailyQuotaUsage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usage_date' => now('America/Sao_Paulo')->toDateString(),
            'units_used' => 0,
            'daily_limit' => 10000,
            'search_calls' => 0,
            'detail_calls' => 0,
        ];
    }
}
