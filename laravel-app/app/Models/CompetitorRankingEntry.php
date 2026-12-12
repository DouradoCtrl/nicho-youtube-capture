<?php

namespace App\Models;

use Database\Factories\CompetitorRankingEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorRankingEntry extends Model
{
    /** @use HasFactory<CompetitorRankingEntryFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'competitor_ranking_id',
        'youtube_channel_id',
        'title',
        'custom_url',
        'thumbnail_url',
        'country',
        'uploads_playlist_id',
        'subscriber_count',
        'view_count',
        'video_count',
        'avg_views_per_video',
        'potential_ratio',
        'is_base_channel',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'competitor_ranking_id' => 'integer',
            'subscriber_count' => 'integer',
            'view_count' => 'integer',
            'video_count' => 'integer',
            'avg_views_per_video' => 'integer',
            'potential_ratio' => 'float',
            'is_base_channel' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CompetitorRanking, $this>
     */
    public function ranking(): BelongsTo
    {
        return $this->belongsTo(CompetitorRanking::class, 'competitor_ranking_id');
    }
}
