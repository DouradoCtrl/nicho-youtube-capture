<?php

namespace App\Models;

use Database\Factories\VideoSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoSnapshot extends Model
{
    /** @use HasFactory<VideoSnapshotFactory> */
    use HasFactory;

    public const SOURCE_NICHE_SEARCH = 'niche_search';

    public const SOURCE_COMPETITOR_XRAY = 'competitor_xray';

    public const SOURCE_DISCOVERY = 'discovery';

    public const MARKET_BR = 'BR';

    public const MARKET_INTL = 'INTL';

    /** @var list<string> */
    protected $fillable = [
        'youtube_video_id',
        'niche_id',
        'discovery_run_id',
        'channel_id',
        'source',
        'market',
        'title',
        'thumbnail_url',
        'duration_seconds',
        'is_short',
        'view_count',
        'like_count',
        'views_to_subs_ratio',
        'is_outlier',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'niche_id' => 'integer',
            'discovery_run_id' => 'integer',
            'channel_id' => 'integer',
            'duration_seconds' => 'integer',
            'is_short' => 'boolean',
            'view_count' => 'integer',
            'like_count' => 'integer',
            'views_to_subs_ratio' => 'float',
            'is_outlier' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Niche, $this>
     */
    public function niche(): BelongsTo
    {
        return $this->belongsTo(Niche::class);
    }

    /**
     * @return BelongsTo<DiscoveryRun, $this>
     */
    public function discoveryRun(): BelongsTo
    {
        return $this->belongsTo(DiscoveryRun::class);
    }

    /**
     * @return BelongsTo<Channel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }
}
