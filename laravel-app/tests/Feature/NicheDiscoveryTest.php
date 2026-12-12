<?php

use App\Livewire\Discovery\NicheDiscovery;
use App\Models\Channel;
use App\Models\DiscoveryRun;
use App\Models\VideoSnapshot;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('runs keyword-free discovery, renders Canal Novo badge and Investigate URL, and reuses SQLite cache', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'www.googleapis.com/youtube/v3/search*' => Http::response([
            'items' => [
                ['id' => ['videoId' => 'v_disc_new']],
                ['id' => ['videoId' => 'v_disc_old']],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'v_disc_new',
                    'snippet' => [
                        'channelId' => 'UC_DISC_NEW',
                        'channelTitle' => 'Tiny Breakout',
                        'title' => 'Ancient Rome Economy Explained',
                        'publishedAt' => now('UTC')->subDays(2)->toIso8601String(),
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/v_disc_new/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '90000'],
                    'contentDetails' => ['duration' => 'PT14M20S'],
                ],
                [
                    'id' => 'v_disc_old',
                    'snippet' => [
                        'channelId' => 'UC_DISC_OLD',
                        'channelTitle' => 'Veteran Studio',
                        'title' => 'Classic Cinema Explained',
                        'publishedAt' => now('UTC')->subDays(5)->toIso8601String(),
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/v_disc_old/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '120000'],
                    'contentDetails' => ['duration' => 'PT22M00S'],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_DISC_NEW',
                    'snippet' => [
                        'title' => 'Tiny Breakout',
                        'country' => 'US',
                        'publishedAt' => now('UTC')->subMonths(4)->toIso8601String(),
                    ],
                    'statistics' => ['subscriberCount' => '6000', 'viewCount' => '210000', 'videoCount' => '7'],
                ],
                [
                    'id' => 'UC_DISC_OLD',
                    'snippet' => [
                        'title' => 'Veteran Studio',
                        'country' => 'US',
                        'publishedAt' => now('UTC')->subYears(5)->toIso8601String(),
                    ],
                    'statistics' => ['subscriberCount' => '400000', 'viewCount' => '50000000', 'videoCount' => '350'],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(NicheDiscovery::class)
        ->set('market', 'US')
        ->set('styleKey', 'explainers')
        ->set('periodDays', 14)
        ->set('videoFormat', 'long')
        ->call('discover')
        ->assertDispatched('quota-updated')
        ->assertDispatched('toast')
        ->assertSet('fromCache', false)
        ->assertSee('Ancient Rome Economy Explained')
        ->assertSee('Classic Cinema Explained')
        ->assertSee('Novo · 4m')
        ->assertSee('Investigar Nicho →')
        ->assertSeeHtml('qPt=ancient%20rome%20economy');

    Http::assertSentCount(3);

    // Re-running same combination hits SQLite cache with 0 extra HTTP requests
    Livewire::test(NicheDiscovery::class)
        ->set('market', 'US')
        ->set('styleKey', 'explainers')
        ->set('periodDays', 14)
        ->set('videoFormat', 'long')
        ->call('discover')
        ->assertSet('fromCache', true)
        ->assertSee('Ancient Rome Economy Explained')
        ->call('refreshDiscovery')
        ->assertSet('fromCache', false)
        ->assertDispatched('quota-updated')
        ->assertDispatched('toast');

    Http::assertSentCount(6);
});

it('applies zero-quota local age, size, outlier filters, resets filters, and favorites channels with toast', function (): void {
    Http::fake();

    $run = DiscoveryRun::factory()->create([
        'market' => 'US',
        'style_key' => 'stories',
        'period_days' => 14,
        'video_format' => 'long',
        'video_count' => 2,
        'new_channel_count' => 1,
        'outlier_count' => 1,
        'top_multiplier' => 12.0,
    ]);

    $newChannel = Channel::factory()->create([
        'title' => 'New Mystery Lab',
        'subscriber_count' => 5000,
        'channel_published_at' => now('UTC')->subMonths(5),
        'is_favorite' => false,
    ]);
    $oldChannel = Channel::factory()->create([
        'title' => 'Established Docs',
        'subscriber_count' => 300000,
        'channel_published_at' => now('UTC')->subYears(4),
    ]);

    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'discovery_run_id' => $run->id,
        'channel_id' => $newChannel->id,
        'source' => VideoSnapshot::SOURCE_DISCOVERY,
        'market' => VideoSnapshot::MARKET_INTL,
        'title' => 'Breakout New Channel Story',
        'view_count' => 60000,
        'views_to_subs_ratio' => 12.0,
        'is_outlier' => true,
    ]);
    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'discovery_run_id' => $run->id,
        'channel_id' => $oldChannel->id,
        'source' => VideoSnapshot::SOURCE_DISCOVERY,
        'market' => VideoSnapshot::MARKET_INTL,
        'title' => 'Old Mega Channel Story',
        'view_count' => 250000,
        'views_to_subs_ratio' => 0.83,
        'is_outlier' => false,
    ]);

    Livewire::test(NicheDiscovery::class)
        ->assertSee('Breakout New Channel Story')
        ->assertSee('Old Mega Channel Story')
        ->assertSee('Novo · 5m')
        ->set('maxChannelAgeMonths', 6)
        ->assertSee('Breakout New Channel Story')
        ->assertDontSee('Old Mega Channel Story')
        ->set('maxSubscribers', 10000)
        ->set('outliersOnly', true)
        ->assertSee('Breakout New Channel Story')
        ->call('resetLocalFilters')
        ->assertSet('maxChannelAgeMonths', null)
        ->assertSet('maxSubscribers', null)
        ->assertSet('outliersOnly', false)
        ->assertSee('Old Mega Channel Story')
        ->call('toggleFavoriteChannel', $newChannel->id)
        ->assertDispatched('toast');

    expect($newChannel->fresh()?->is_favorite)->toBeTrue();
    Http::assertNothingSent();
});
