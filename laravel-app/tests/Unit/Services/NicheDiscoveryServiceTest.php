<?php

use App\Models\DiscoveryRun;
use App\Services\Discovery\NicheDiscoveryService;
use App\Services\YouTube\QuotaTrackingService;
use Illuminate\Support\Facades\Http;

it('exposes six curated viral style presets for US and BR markets', function (): void {
    $presets = app(NicheDiscoveryService::class)->getStylePresets();

    expect($presets)->toHaveKeys(['explainers', 'recaps', 'stories', 'lists', 'documentaries', 'guides']);
    foreach ($presets as $preset) {
        expect($preset['label'])->not->toBeEmpty();
        expect($preset['US'])->not->toBeEmpty();
        expect($preset['BR'])->not->toBeEmpty();
    }
});

it('runs a 102-unit discovery sweep, enforces 3-minute format cutoff, caches in SQLite, and refreshes in-place', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    $newDateIso = now('UTC')->subMonths(3)->toIso8601String();
    $oldDateIso = now('UTC')->subYears(3)->toIso8601String();

    Http::fake([
        'www.googleapis.com/youtube/v3/search*' => Http::response([
            'items' => [
                ['id' => ['videoId' => 'v_long_new']],
                ['id' => ['videoId' => 'v_long_old']],
                ['id' => ['videoId' => 'v_short_3m']],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'v_long_new',
                    'snippet' => [
                        'channelId' => 'UC_FRESH_1',
                        'channelTitle' => 'Fresh Signal',
                        'title' => 'Stoic Productivity Explained Simply',
                        'publishedAt' => now('UTC')->subDays(3)->toIso8601String(),
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/v_long_new/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '180000', 'likeCount' => '9000'],
                    'contentDetails' => ['duration' => 'PT12M10S'],
                ],
                [
                    'id' => 'v_long_old',
                    'snippet' => [
                        'channelId' => 'UC_LEGACY_1',
                        'channelTitle' => 'Mega Channel',
                        'title' => 'History of Coffee Explained',
                        'publishedAt' => now('UTC')->subDays(4)->toIso8601String(),
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/v_long_old/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '250000', 'likeCount' => '12000'],
                    'contentDetails' => ['duration' => 'PT18M00S'],
                ],
                [
                    'id' => 'v_short_3m',
                    'snippet' => [
                        'channelId' => 'UC_FRESH_1',
                        'channelTitle' => 'Fresh Signal',
                        'title' => 'Quick 3 Minute Short',
                        'publishedAt' => now('UTC')->subDays(1)->toIso8601String(),
                    ],
                    'statistics' => ['viewCount' => '95000'],
                    'contentDetails' => ['duration' => 'PT3M00S'],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_FRESH_1',
                    'snippet' => [
                        'title' => 'Fresh Signal',
                        'country' => 'US',
                        'publishedAt' => $newDateIso,
                        'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/fresh.jpg']],
                    ],
                    'statistics' => ['subscriberCount' => '12000', 'viewCount' => '500000', 'videoCount' => '11'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_FRESH_1']],
                ],
                [
                    'id' => 'UC_LEGACY_1',
                    'snippet' => [
                        'title' => 'Mega Channel',
                        'country' => 'US',
                        'publishedAt' => $oldDateIso,
                    ],
                    'statistics' => ['subscriberCount' => '500000', 'viewCount' => '80000000', 'videoCount' => '400'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_LEGACY_1']],
                ],
            ],
        ], 200),
    ]);

    $service = app(NicheDiscoveryService::class);
    $first = $service->discoverOrLoadCached('US', 'explainers', 14, 'long');

    expect($first['from_cache'])->toBeFalse();
    expect($first['run']->video_count)->toBe(2); // 3-minute short excluded by long format
    expect($first['run']->new_channel_count)->toBe(1);
    expect($first['run']->outlier_count)->toBe(1);
    expect($first['run']->top_multiplier)->toBe(15.0);
    expect(app(QuotaTrackingService::class)->getTodayUsage()->units_used)->toBe(102);

    // Local filtering checks
    expect($service->getFilteredVideos($first['run']->id, maxChannelAgeMonths: 6))->toHaveCount(1);
    expect($service->getFilteredVideos($first['run']->id, maxSubscribers: 50000))->toHaveCount(1);
    expect($service->getFilteredVideos($first['run']->id, outliersOnly: true))->toHaveCount(1);
    expect($service->getFilteredVideos($first['run']->id, sortBy: 'views')->first()?->youtube_video_id)->toBe('v_long_old');
    expect($service->getFilteredVideos($first['run']->id, sortBy: 'newest_channel')->first()?->youtube_video_id)->toBe('v_long_new');

    // Second call hits SQLite cache with 0 extra HTTP requests
    Http::assertSentCount(3);
    $cached = $service->discoverOrLoadCached('US', 'explainers', 14, 'long');
    expect($cached['from_cache'])->toBeTrue();
    expect($cached['run']->id)->toBe($first['run']->id);
    Http::assertSentCount(3);

    // Manual refresh overwrites snapshots in-place without duplicating DiscoveryRun
    $refreshed = $service->refreshRun($first['run']);
    expect($refreshed->id)->toBe($first['run']->id);
    expect(DiscoveryRun::count())->toBe(1);
    expect($service->getFilteredVideos($refreshed->id))->toHaveCount(2);
    expect(app(QuotaTrackingService::class)->getTodayUsage()->units_used)->toBe(204);
});

it('extracts clean topic terms from English and Portuguese video titles', function (): void {
    $service = app(NicheDiscoveryService::class);

    expect($service->extractTopicFromTitle('[4K] Dark Psychology Tricks Explained (2026)'))->toBe('dark psychology tricks');
    expect($service->extractTopicFromTitle('A Verdade Sobre Estoicismo Moderno Explicado'))->toBe('estoicismo moderno');
});
