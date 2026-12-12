<?php

use App\Models\Channel;
use App\Models\Niche;
use App\Models\VideoSnapshot;
use App\Services\Competitors\CompetitorAnalysisService;
use Illuminate\Support\Facades\Http;

it('fetches competitor uploads, converts UTC timestamps to America/Sao_Paulo BRT, and caches X-Ray', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    $channel = Channel::factory()->create([
        'youtube_channel_id' => 'UC_XRAY_1',
        'uploads_playlist_id' => 'UU_XRAY_1',
        'subscriber_count' => 10000,
        'last_xray_at' => null,
    ]);

    Http::fake([
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_XRAY_1',
                    'snippet' => ['title' => 'Anime Master', 'country' => 'US', 'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/am.jpg']]],
                    'statistics' => ['subscriberCount' => '10000', 'viewCount' => '500000', 'videoCount' => '30'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_XRAY_1']],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
            'items' => [
                ['contentDetails' => ['videoId' => 'xvid_1']],
                ['contentDetails' => ['videoId' => 'xvid_2']],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'xvid_1',
                    'snippet' => [
                        'channelId' => 'UC_XRAY_1',
                        'channelTitle' => 'Anime Master',
                        'title' => 'Best Anime Arc',
                        // 2026-12-07 21:00:00 UTC => Monday 18:00 BRT
                        'publishedAt' => '2026-12-07T21:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/xvid_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '40000'],
                    'contentDetails' => ['duration' => 'PT14M00S'],
                ],
                [
                    'id' => 'xvid_2',
                    'snippet' => [
                        'channelId' => 'UC_XRAY_1',
                        'channelTitle' => 'Anime Master',
                        'title' => 'Another Arc',
                        // 2026-12-14 21:00:00 UTC => Monday 18:00 BRT
                        'publishedAt' => '2026-12-14T21:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/xvid_2/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '20000'],
                    'contentDetails' => ['duration' => 'PT11M00S'],
                ],
            ],
        ], 200),
    ]);

    $service = app(CompetitorAnalysisService::class);
    $first = $service->getOrFetchXray($channel);

    expect($first['from_cache'])->toBeFalse();
    expect($first['peak_day'])->toBe('Seg');
    expect($first['peak_hour'])->toBe('18h');
    expect($first['is_small_sample'])->toBeTrue();
    expect($first['avg_recent_views'])->toBe(30000);
    expect($first['top_videos']->first()?->youtube_video_id)->toBe('xvid_1');

    // Second call uses cache (no new HTTP requests)
    $second = $service->getOrFetchXray($first['channel']);
    expect($second['from_cache'])->toBeTrue();
    Http::assertSentCount(3);

    // Manual refresh overwrites in-place
    $service->getOrFetchXray($first['channel'], forceRefresh: true);
    expect(VideoSnapshot::where('channel_id', $channel->id)->where('source', VideoSnapshot::SOURCE_COMPETITOR_XRAY)->count())->toBe(2);
});

it('resolves channels smartly by handle with or without @, YouTube URL, and falls back to text search', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'www.googleapis.com/youtube/v3/channels*forHandle=%40einerd*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_EINERD_012345678901',
                    'snippet' => ['title' => 'Ei Nerd', 'customUrl' => '@einerd', 'country' => 'BR'],
                    'statistics' => ['subscriberCount' => '14000000', 'viewCount' => '5000000000', 'videoCount' => '4500'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_EINERD']],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*forHandle=%40unknownhandle*' => Http::response(['items' => []], 200),
        'www.googleapis.com/youtube/v3/search*type=channel*' => Http::response([
            'items' => [['id' => ['channelId' => 'UC_FALLBACK_0123456789']]],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*id=UC_FALLBACK_0123456789*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_FALLBACK_0123456789',
                    'snippet' => ['title' => 'Fallback Channel', 'country' => 'US'],
                    'statistics' => ['subscriberCount' => '50000', 'viewCount' => '900000', 'videoCount' => '120'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_FALLBACK']],
                ],
            ],
        ], 200),
    ]);

    $service = app(CompetitorAnalysisService::class);

    // 1. Handle without @ hits 1-unit forHandle first
    $bySpaceless = $service->searchChannels('einerd');
    expect($bySpaceless)->toHaveCount(1);
    expect($bySpaceless[0]['title'])->toBe('Ei Nerd');

    // 2. Full YouTube URL with trailing /videos extracts @handle cleanly
    $byUrl = $service->searchChannels('https://www.youtube.com/@einerd/videos');
    expect($byUrl)->toHaveCount(1);
    expect($byUrl[0]['youtube_channel_id'])->toBe('UC_EINERD_012345678901');

    // 3. Spaceless handle not found falls back to text search
    $byFallback = $service->searchChannels('unknownhandle');
    expect($byFallback)->toHaveCount(1);
    expect($byFallback[0]['title'])->toBe('Fallback Channel');
});

it('saves a searched channel and syncs niche tags locally', function (): void {
    $nicheAnime = Niche::factory()->create(['query_pt' => 'anime', 'is_saved' => true]);
    $nicheManhwa = Niche::factory()->create(['query_pt' => 'manhwa', 'is_saved' => true]);

    $service = app(CompetitorAnalysisService::class);
    $saved = $service->saveSearchedChannel([
        'youtube_channel_id' => 'UC_NEW_COMPETITOR_0001',
        'title' => 'Manhwa Lab',
        'custom_url' => '@manhwalab',
        'subscriber_count' => 25000,
        'video_count' => 80,
    ], [$nicheAnime->id]);

    expect($saved->is_favorite)->toBeTrue();
    expect($saved->niches->pluck('id')->all())->toBe([$nicheAnime->id]);

    // Move from Anime to Manhwa
    $moved = $service->syncChannelNiches($saved, [$nicheManhwa->id], 'Posta 3x por semana');
    expect($moved->niches->pluck('id')->all())->toBe([$nicheManhwa->id]);
    expect($moved->notes)->toBe('Posta 3x por semana');
});
