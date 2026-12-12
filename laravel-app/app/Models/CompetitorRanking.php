<?php

namespace App\Models;

use Database\Factories\CompetitorRankingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitorRanking extends Model
{
    /** @use HasFactory<CompetitorRankingFactory> */
    use HasFactory;

    public const MARKET_GLOBAL = 'GLOBAL';

    public const MARKET_US = 'US';

    public const MARKET_BR = 'BR';

    /** @var list<string> */
    protected $fillable = [
        'channel_id',
        'market',
        'query_used',
        'last_refreshed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel_id' => 'integer',
            'last_refreshed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Channel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    /**
     * @return HasMany<CompetitorRankingEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(CompetitorRankingEntry::class);
    }
}
