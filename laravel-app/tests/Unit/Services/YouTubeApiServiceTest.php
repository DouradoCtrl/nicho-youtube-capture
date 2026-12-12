<?php

use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Services\YouTube\QuotaTrackingService;
use App\Services\YouTube\YouTubeApiService;
use Illuminate\Support\Facades\Http;

it('parses ISO 8601 durations accurately for Shorts vs Long-form classification', function (): void {
    expect(YouTubeApiService::parseIso8601Duration('PT59S'))->toBe(59);
    expect(YouTubeApiService::parseIso8601Duration('PT1M'))->toBe(60);
    expect(YouTubeApiService::parseIso8601Duration('PT1M1S'))->toBe(61);
    expect(YouTubeApiService::parseIso8601Duration('PT12M34S'))->toBe(754);
    expect(YouTubeApiService::parseIso8601Duration('PT1H2M3S'))->toBe(3723);
    expect(YouTubeApiService::parseIso8601Duration('invalid'))->toBe(0);
});

it('throws configuration exception when YOUTUBE_API_KEY is missing', function (): void {
    config()->set('services.youtube.api_key', '');

    $service = app(YouTubeApiService::class);

    expect(fn () => $service->searchVideoIds('manhwa', 'BR', 'pt', now('UTC')->subDays(30)->toIso8601String()))
        ->toThrow(YouTubeConfigurationException::class);
});

it('throws quota exceeded exception on 403 quotaExceeded response', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'www.googleapis.com/youtube/v3/search*' => Http::response([
            'error' => [
                'message' => 'The request cannot be completed because you have exceeded your quota.',
                'errors' => [['reason' => 'quotaExceeded']],
            ],
        ], 403),
    ]);

    $service = app(YouTubeApiService::class);

    expect(fn () => $service->searchVideoIds('manhwa', 'BR', 'pt', now('UTC')->subDays(30)->toIso8601String()))
        ->toThrow(YouTubeQuotaExceededException::class);
});

it('fetches batched videos, channels, and uploads playlist items while recording quota', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'vid_long_1',
                    'snippet' => [
                        'channelId' => 'UC_CH_1',
                        'channelTitle' => 'Anime Recap EN',
                        'title' => 'Top 10 Manhwa',
                        'publishedAt' => '2026-12-01T15:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/vid_long_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '50000', 'likeCount' => '2500'],
                    'contentDetails' => ['duration' => 'PT10M15S'],
                ],
                [
                    'id' => 'vid_short_1',
                    'snippet' => [
                        'channelId' => 'UC_CH_1',
                        'channelTitle' => 'Anime Recap EN',
                        'title' => 'Quick Short',
                        'publishedAt' => '2026-12-02T15:00:00Z',
                        'thumbnails' => ['medium' => ['url' => 'https://i.ytimg.com/vi/vid_short_1/mqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '120000'],
                    'contentDetails' => ['duration' => 'PT45S'],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_CH_1',
                    'snippet' => [
                        'title' => 'Anime Recap EN',
                        'customUrl' => '@animerecapen',
                        'country' => 'US',
                        'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/avatar.jpg']],
                    ],
                    'statistics' => [
                        'subscriberCount' => '10000',
                        'viewCount' => '900000',
                        'videoCount' => '42',
                    ],
                    'contentDetails' => [
                        'relatedPlaylists' => ['uploads' => 'UU_CH_1'],
                    ],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
            'items' => [
                ['contentDetails' => ['videoId' => 'vid_long_1']],
            ],
        ], 200),
    ]);

    $service = app(YouTubeApiService::class);
    $videos = $service->getVideosDetails(['vid_long_1', 'vid_short_1']);
    $channels = $service->getChannelsDetails(['UC_CH_1']);
    $uploads = $service->getUploadsPlaylistVideoIds('UU_CH_1');

    expect($videos)->toHaveCount(2);
    expect($videos[0]['is_short'])->toBeFalse();
    expect($videos[1]['is_short'])->toBeTrue();
    expect($channels['UC_CH_1']['uploads_playlist_id'])->toBe('UU_CH_1');
    expect($channels['UC_CH_1']['thumbnail_url'])->toBe('https://yt3.ggpht.com/avatar.jpg');
    expect($uploads)->toBe(['vid_long_1']);
    expect(app(QuotaTrackingService::class)->getTodayUsage()->units_used)->toBe(3);
});

it('fetches channel by handle (1 unit) and searches channel IDs (100 units)', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'www.googleapis.com/youtube/v3/channels*forHandle=*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_HANDLE_1',
                    'snippet' => [
                        'title' => 'Ei Nerd',
                        'customUrl' => '@einerd',
                        'country' => 'BR',
                        'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/einerd.jpg']],
                    ],
                    'statistics' => ['subscriberCount' => '14000000', 'viewCount' => '5000000000', 'videoCount' => '4500'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_HANDLE_1']],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/search*type=channel*' => Http::response([
            'items' => [
                ['id' => ['channelId' => 'UC_SEARCH_1']],
                ['id' => ['channelId' => 'UC_SEARCH_2']],
            ],
        ], 200),
    ]);

    $service = app(YouTubeApiService::class);
    $channel = $service->getChannelByHandle('einerd');
    $ids = $service->searchChannelIds('Manhwa Recap');

    expect($channel)->not->toBeNull();
    expect($channel['youtube_channel_id'])->toBe('UC_HANDLE_1');
    expect($channel['custom_url'])->toBe('@einerd');
    expect($ids)->toBe(['UC_SEARCH_1', 'UC_SEARCH_2']);
    expect(app(QuotaTrackingService::class)->getTodayUsage()->units_used)->toBe(101);
});

it('extracts channel_published_at from channel snippet and forwards order parameter in searchVideoIds', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'www.googleapis.com/youtube/v3/search*order=viewCount*' => Http::response([
            'items' => [['id' => ['videoId' => 'vid_disc_1']]],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_NEW_CH',
                    'snippet' => [
                        'title' => 'Fresh Explainer',
                        'publishedAt' => '2026-08-15T12:00:00Z',
                        'country' => 'US',
                    ],
                    'statistics' => ['subscriberCount' => '5000', 'viewCount' => '180000', 'videoCount' => '8'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_NEW_CH']],
                ],
                [
                    'id' => 'UC_NO_DATE',
                    'snippet' => [
                        'title' => 'Mystery Date Channel',
                    ],
                    'statistics' => ['subscriberCount' => '9000', 'viewCount' => '90000', 'videoCount' => '10'],
                ],
            ],
        ], 200),
    ]);

    $service = app(YouTubeApiService::class);
    $ids = $service->searchVideoIds(
        query: 'explained',
        regionCode: 'US',
        relevanceLanguage: 'en',
        publishedAfterIso: now('UTC')->subDays(14)->toIso8601String(),
        maxResults: 50,
        order: 'viewCount',
    );
    $channels = $service->getChannelsDetails(['UC_NEW_CH', 'UC_NO_DATE']);

    expect($ids)->toBe(['vid_disc_1']);
    expect($channels['UC_NEW_CH']['channel_published_at'])->toBe('2026-08-15T12:00:00Z');
    expect($channels['UC_NO_DATE']['channel_published_at'])->toBeNull();
});
