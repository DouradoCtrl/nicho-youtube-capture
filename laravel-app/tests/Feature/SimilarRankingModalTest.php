<?php

use App\Livewire\Competitors\SimilarRankingModal;
use App\Models\Channel;
use App\Models\CompetitorRanking;
use App\Models\Niche;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('opens ranking modal with 0 calls, consults single market tab on demand, sorts locally, and saves rival', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    $niche = Niche::factory()->create(['query_pt' => 'simpsons recaps', 'query_en' => 'simpsons recaps', 'is_saved' => true]);
    $baseChannel = Channel::factory()->create([
        'youtube_channel_id' => 'UC_MODAL_BASE_00000001',
        'title' => 'Burns Recaps',
        'is_favorite' => true,
    ]);
    $niche->channels()->attach($baseChannel->id);

    Http::fake([
        'www.googleapis.com/youtube/v3/search*type=channel*' => Http::response([
            'items' => [['id' => ['channelId' => 'UC_MODAL_RIVAL_0000001']]],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_MODAL_BASE_00000001',
                    'snippet' => ['title' => 'Burns Recaps', 'country' => 'BR'],
                    'statistics' => ['subscriberCount' => '400000', 'viewCount' => '40000000', 'videoCount' => '200'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_M_BASE']],
                ],
                [
                    'id' => 'UC_MODAL_RIVAL_0000001',
                    'snippet' => ['title' => 'Simpsons Pro', 'country' => 'US'],
                    'statistics' => ['subscriberCount' => '500000', 'viewCount' => '150000000', 'videoCount' => '300'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_M_RIVAL']],
                ],
            ],
        ], 200),
    ]);

    // Opening modal makes 0 HTTP requests
    $component = Livewire::test(SimilarRankingModal::class)
        ->call('open', $baseChannel->id)
        ->assertSet('show', true)
        ->assertSet('query', 'simpsons recaps')
        ->assertSee('Ranking ainda não foi consultado');

    Http::assertNothingSent();

    // Consult single Global fetch: 2 HTTP calls (search + channels) populates Global, US, and BR locally
    $component
        ->call('consultMarket')
        ->assertDispatched('quota-updated')
        ->assertDispatched('ranking-updated')
        ->assertDispatched('toast')
        ->assertSee('Simpsons Pro')
        ->assertSee('Este canal')
        ->call('switchMarket', 'US')
        ->assertSee('Simpsons Pro')
        ->assertDontSee('Este canal')
        ->call('switchMarket', 'BR')
        ->assertSee('Este canal')
        ->assertDontSee('Simpsons Pro')
        ->call('switchMarket', 'GLOBAL')
        ->set('sortBy', 'subscribers')
        ->assertSee('Simpsons Pro');

    Http::assertSentCount(2);

    // Save rival from ranking modal
    $rivalEntry = CompetitorRanking::firstOrFail()
        ->entries()
        ->where('youtube_channel_id', 'UC_MODAL_RIVAL_0000001')
        ->firstOrFail();

    $component
        ->call('saveRankedChannel', $rivalEntry->id)
        ->assertDispatched('competitor-saved')
        ->assertDispatched('toast')
        ->assertSee('Já salvo');

    expect(Channel::where('youtube_channel_id', 'UC_MODAL_RIVAL_0000001')->first()?->is_favorite)->toBeTrue();
});

it('enriches a specific market tab (BR/US) by merging new channels into the existing Global snapshot', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    $baseChannel = Channel::factory()->create([
        'youtube_channel_id' => 'UC_ENRICH_BASE_0000001',
        'title' => 'Base US Channel',
        'country' => 'US',
        'is_favorite' => true,
    ]);

    $ranking = CompetitorRanking::factory()->create([
        'channel_id' => $baseChannel->id,
        'market' => CompetitorRanking::MARKET_GLOBAL,
        'query_used' => 'simpsons recaps',
    ]);

    $ranking->entries()->create([
        'youtube_channel_id' => $baseChannel->youtube_channel_id,
        'title' => $baseChannel->title,
        'country' => 'US',
        'avg_views_per_video' => 200000,
        'is_base_channel' => true,
    ]);

    Http::fake([
        'www.googleapis.com/youtube/v3/search*regionCode=BR*' => Http::response([
            'items' => [['id' => ['channelId' => 'UC_ENRICH_BR_000000001']]],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_ENRICH_BR_000000001',
                    'snippet' => ['title' => 'Simpsons Brasil', 'country' => 'BR'],
                    'statistics' => ['subscriberCount' => '80000', 'viewCount' => '16000000', 'videoCount' => '100'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_ENRICH_BR']],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(SimilarRankingModal::class)
        ->call('open', $baseChannel->id, 'BR')
        ->assertSee('Nenhum canal com país')
        ->call('enrichActiveMarket')
        ->assertDispatched('quota-updated')
        ->assertDispatched('ranking-updated')
        ->assertDispatched('toast')
        ->assertSee('Simpsons Brasil');

    expect($ranking->fresh()?->entries()->count())->toBe(2);
});
