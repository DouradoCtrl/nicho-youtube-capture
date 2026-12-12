<?php

namespace App\Models;

use Database\Factories\NicheFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Niche extends Model
{
    /** @use HasFactory<NicheFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'period_days' => 30,
        'video_format' => 'long',
        'is_saved' => false,
        'opportunity_score' => 0,
        'outlier_rate' => 0,
        'market_gap_score' => 0,
        'avg_multiplier' => 0,
        'br_video_count' => 0,
        'intl_video_count' => 0,
        'br_avg_views' => 0,
        'intl_avg_views' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [
        'query_pt',
        'query_en',
        'period_days',
        'video_format',
        'is_saved',
        'notes',
        'opportunity_score',
        'outlier_rate',
        'market_gap_score',
        'avg_multiplier',
        'br_video_count',
        'intl_video_count',
        'br_avg_views',
        'intl_avg_views',
        'last_refreshed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_days' => 'integer',
            'is_saved' => 'boolean',
            'opportunity_score' => 'integer',
            'outlier_rate' => 'float',
            'market_gap_score' => 'integer',
            'avg_multiplier' => 'float',
            'br_video_count' => 'integer',
            'intl_video_count' => 'integer',
            'br_avg_views' => 'integer',
            'intl_avg_views' => 'integer',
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

    /**
     * @return BelongsToMany<Channel, $this>
     */
    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class, 'niche_channels');
    }
}
