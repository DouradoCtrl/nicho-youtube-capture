<?php

namespace App\Models;

use Database\Factories\DiscoveryRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscoveryRun extends Model
{
    /** @use HasFactory<DiscoveryRunFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'period_days' => 14,
        'video_format' => 'long',
        'video_count' => 0,
        'new_channel_count' => 0,
        'outlier_count' => 0,
        'top_multiplier' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [
        'market',
        'style_key',
        'period_days',
        'video_format',
        'video_count',
        'new_channel_count',
        'outlier_count',
        'top_multiplier',
        'last_refreshed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_days' => 'integer',
            'video_count' => 'integer',
            'new_channel_count' => 'integer',
            'outlier_count' => 'integer',
            'top_multiplier' => 'float',
            'last_refreshed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<VideoSnapshot, $this>
     */
    public function videoSnapshots(): HasMany
    {
        return $this->hasMany(VideoSnapshot::class);
    }
}
