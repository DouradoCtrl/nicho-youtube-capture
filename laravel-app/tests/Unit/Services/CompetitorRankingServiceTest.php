<?php

use App\Models\Channel;
use App\Models\CompetitorRanking;
use App\Models\Niche;
use App\Services\Competitors\CompetitorRankingService;
use App\Services\YouTube\QuotaTrackingService;
use Illuminate\Support\Facades\Http;

it('suggests topic query from associated niche or falls back to channel title', function (): void {
    $service = app(CompetitorRankingService::class);

    $niche = Niche::factory()->create([
        'query_pt' => 'resumo de simpsons',
        'query_en' => 'simpsons recaps',
        'is_saved' => true,
    ]);
    $channelWithNiche = Channel::factory()->create(['title' => 'Burns Recaps']);
    $niche->channels()->attach($channelWithNiche->id);

    expect($service->suggestQueryForChannel($channelWithNiche, CompetitorRanking::MARKET_BR))->toBe('resumo de simpsons');
    expect($service->suggestQueryForChannel($channelWithNiche, CompetitorRanking::MARKET_US))->toBe('simpsons recaps');

    $channelNoNiche = Channel::factory()->create(['title' => 'Anime Master']);
    expect($service->suggestQueryForChannel($channelNoNiche, CompetitorRanking::MARKET_GLOBAL))->toBe('Anime Master');
});

it('fetches on-demand market ranking, includes base channel, sorts locally, and calculates safe metrics', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    $niche = Niche::factory()->create(['query_pt' => 'simpsons recaps', 'query_en' => 'simpsons recaps', 'is_saved' => true]);
    $baseChannel = Channel::factory()->create([
        'youtube_channel_id' => 'UC_BASE_00000000000001',
        'title' => 'Burns Recaps',
        'is_favorite' => true,
    ]);
    $niche->channels()->attach($baseChannel->id);

    Http::fake([
        'www.googleapis.com/youtube/v3/search*type=channel*' => Http::response([
            'items' => [
                ['id' => ['channelId' => 'UC_RIVAL_BIG_000000001']],
                ['id' => ['channelId' => 'UC_RIVAL_SMALL_0000001']],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_BASE_00000000000001',
                    'snippet' => ['title' => 'Burns Recaps', 'customUrl' => '@burnsrecaps', 'country' => 'BR'],
                    'statistics' => ['subscriberCount' => '400000', 'viewCount' => '40000000', 'videoCount' => '200'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_BASE']],
                ],
                [
                    'id' => 'UC_RIVAL_BIG_000000001',
                    'snippet' => ['title' => 'Simpsons Giant', 'customUrl' => '@simpsonsgiant', 'country' => 'US'],
                    'statistics' => ['subscriberCount' => '1000000', 'viewCount' => '300000000', 'videoCount' => '500'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_BIG']],
                ],
                [
                    'id' => 'UC_RIVAL_SMALL_0000001',
                    'snippet' => ['title' => 'Rising Recap', 'customUrl' => '@risingrecap', 'country' => 'US'],
                    'statistics' => ['subscriberCount' => '10000', 'viewCount' => '5000000', 'videoCount' => '50'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_SMALL']],
                ],
            ],
        ], 200),
    ]);

    $service = app(CompetitorRankingService::class);
    $ranking = $service->fetchAndStoreRanking($baseChannel, CompetitorRanking::MARKET_GLOBAL, 'simpsons recaps');

    expect(app(QuotaTrackingService::class)->getTodayUsage()->units_used)->toBe(101);

    // Default sort by avg_views_per_video: Giant (600k) -> Base (200k) -> Rising (100k)
    $byAvg = $service->getSortedEntries($ranking, 'avg_views');
    expect($byAvg[0]['title'])->toBe('Simpsons Giant');
    expect($byAvg[1]['title'])->toBe('Burns Recaps');
    expect($byAvg[1]['is_base_channel'])->toBeTrue();
    expect($byAvg[1]['rank'])->toBe(2);

    // Sort by potential_ratio: Rising (10.0x) -> Giant (0.6x) -> Base (0.5x)
    $byPotential = $service->getSortedEntries($ranking, 'potential');
    expect($byPotential[0]['title'])->toBe('Rising Recap');

    // Summary reflects #2 of 3 in GLOBAL
    $summary = $service->getChannelRankSummary($baseChannel);
    expect($summary['has_any'])->toBeTrue();
    expect($summary['primary']['rank'])->toBe(2);
    expect($summary['primary']['total'])->toBe(3);

    // Save discovered channel inherits base channel's niches
    $savedRival = $service->saveRankedChannel($byAvg[0]['id'], $baseChannel);
    expect($savedRival?->is_favorite)->toBeTrue();
    expect($savedRival?->niches()->pluck('niches.id')->all())->toBe([$niche->id]);

    // Zero-safe helpers
    expect($service->calculateAvgViewsPerVideo(1000, 0))->toBe(0);
    expect($service->calculatePotentialRatio(1000, 0))->toBeNull();
    expect($service->calculatePotentialRatio(1000, null))->toBeNull();
});
