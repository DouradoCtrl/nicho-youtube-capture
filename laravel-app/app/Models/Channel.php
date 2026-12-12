<?php

namespace App\Models;

use Database\Factories\ChannelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Channel extends Model
{
    /** @use HasFactory<ChannelFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'youtube_channel_id',
        'title',
        'custom_url',
        'thumbnail_url',
        'country',
        'uploads_playlist_id',
        'subscriber_count',
        'view_count',
        'video_count',
        'channel_published_at',
        'weekly_upload_frequency',
        'is_favorite',
        'notes',
        'last_xray_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subscriber_count' => 'integer',
            'view_count' => 'integer',
            'video_count' => 'integer',
            'channel_published_at' => 'datetime',
            'weekly_upload_frequency' => 'float',
            'is_favorite' => 'boolean',
            'last_xray_at' => 'datetime',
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
     * @return BelongsToMany<Niche, $this>
     */
    public function niches(): BelongsToMany
    {
        return $this->belongsToMany(Niche::class, 'niche_channels');
    }

    /**
     * @return HasMany<CompetitorRanking, $this>
     */
    public function rankings(): HasMany
    {
        return $this->hasMany(CompetitorRanking::class);
    }

    public function ageInMonths(): ?int
    {
        if ($this->channel_published_at === null) {
            return null;
        }

        return max(0, (int) floor(Carbon::parse($this->channel_published_at)->diffInMonths(now('UTC'))));
    }

    public function isNewChannel(int $maxMonths = 12): bool
    {
        $months = $this->ageInMonths();

        return $months !== null && $months <= $maxMonths;
    }
}
