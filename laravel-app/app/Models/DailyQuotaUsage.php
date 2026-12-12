<?php

namespace App\Models;

use Database\Factories\DailyQuotaUsageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyQuotaUsage extends Model
{
    /** @use HasFactory<DailyQuotaUsageFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'units_used' => 0,
        'daily_limit' => 10000,
        'search_calls' => 0,
        'detail_calls' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [
        'usage_date',
        'units_used',
        'daily_limit',
        'search_calls',
        'detail_calls',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'units_used' => 'integer',
            'daily_limit' => 'integer',
            'search_calls' => 'integer',
            'detail_calls' => 'integer',
        ];
    }
}
