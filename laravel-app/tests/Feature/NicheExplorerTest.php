<?php

use App\Livewire\Niches\NicheExplorer;
use App\Models\Channel;
use App\Models\Niche;
use App\Models\VideoSnapshot;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('searches a niche, filters outliers locally without API calls, and saves niche', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    Http::fake([
        'api.mymemory.translated.net/*' => Http::response([
            'responseData' => ['translatedText' => 'manhwa recap'],
        ], 200),
        'www.googleapis.com/youtube/v3/search*regionCode=BR*' => Http::response([
            'items' => [['id' => ['videoId' => 'v_br_1']]],
        ], 200),
        'www.googleapis.com/youtube/v3/search*regionCode=US*' => Http::response([
            'items' => [['id' => ['videoId' => 'v_en_1']]],
        ], 200),
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'v_br_1',
                    'snippet' => [
                        'channelId' => 'UC_BR_X',
                        'channelTitle' => 'Canal BR',
                        'title' => 'Video BR Normal',
                        'publishedAt' => '2026-12-01T15:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/v_br_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '5000'],
                    'contentDetails' => ['duration' => 'PT10M00S'],
                ],
                [
                    'id' => 'v_en_1',
                    'snippet' => [
                        'channelId' => 'UC_EN_X',
                        'channelTitle' => 'Channel EN',
                        'title' => 'Viral Manhwa Outlier',
                        'publishedAt' => '2026-12-02T15:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/v_en_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '150000'],
                    'contentDetails' => ['duration' => 'PT15M00S'],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_BR_X',
                    'snippet' => ['title' => 'Canal BR', 'country' => 'BR'],
                    'statistics' => ['subscriberCount' => '10000', 'viewCount' => '100000', 'videoCount' => '20'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_BR_X']],
                ],
                [
                    'id' => 'UC_EN_X',
                    'snippet' => ['title' => 'Channel EN', 'country' => 'US'],
                    'statistics' => ['subscriberCount' => '10000', 'viewCount' => '500000', 'videoCount' => '30'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_EN_X']],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(NicheExplorer::class, ['nicheId' => null])
        ->set('queryPt', 'resumo de manhwa')
        ->call('search')
        ->assertDispatched('quota-updated')
        ->assertSet('queryEn', 'manhwa recap')
        ->assertSee('Viral Manhwa Outlier')
        ->assertSee('Video BR Normal')
        ->set('outliersOnly', true)
        ->assertSee('Viral Manhwa Outlier')
        ->assertDontSee('Video BR Normal')
        ->call('toggleSaveNiche');

    expect(Niche::where('query_pt', 'resumo de manhwa')->first()?->is_saved)->toBeTrue();
});

it('loads a pre-cached niche without making any HTTP requests', function (): void {
    Http::fake();

    $niche = Niche::factory()->create([
        'query_pt' => 'anime escuro',
        'query_en' => 'dark anime',
        'opportunity_score' => 82,
    ]);
    $channel = Channel::factory()->create(['title' => 'Dark Anime Lab']);
    VideoSnapshot::factory()->create([
        'niche_id' => $niche->id,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
        'market' => VideoSnapshot::MARKET_INTL,
        'title' => 'Cached Dark Anime Video',
        'views_to_subs_ratio' => 3.5,
        'is_outlier' => true,
    ]);

    Livewire::test(NicheExplorer::class, ['nicheId' => $niche->id])
        ->assertSee('Cached Dark Anime Video')
        ->assertSee('82');

    Http::assertNothingSent();
});

it('requires double-check confirmation when unsaving a saved niche from NicheExplorer', function (): void {
    $niche = Niche::factory()->create([
        'query_pt' => 'manhwa recap',
        'is_saved' => true,
    ]);

    Livewire::test(NicheExplorer::class, ['nicheId' => $niche->id])
        ->call('toggleSaveNiche')
        ->assertSet('confirmingUnsaveNiche', true)
        ->assertSee('Remover dos Nichos Salvos?')
        ->call('cancelUnsaveNiche')
        ->assertSet('confirmingUnsaveNiche', false);

    expect(Niche::find($niche->id))->not->toBeNull();

    Livewire::test(NicheExplorer::class, ['nicheId' => $niche->id])
        ->call('toggleSaveNiche')
        ->call('confirmUnsaveNiche')
        ->assertSet('confirmingUnsaveNiche', false)
        ->assertSet('activeNicheId', null)
        ->assertDispatched('toast');

    expect(Niche::find($niche->id))->toBeNull();
});

it('displays Canal Novo badge in NicheExplorer for channels created within 12 months', function (): void {
    Http::fake();

    $niche = Niche::factory()->create([
        'query_pt' => 'estoicismo',
        'query_en' => 'stoicism',
    ]);
    $newChannel = Channel::factory()->create([
        'title' => 'Stoic Fresh',
        'channel_published_at' => now('UTC')->subMonths(4),
    ]);
    $oldChannel = Channel::factory()->create([
        'title' => 'Stoic Legacy',
        'channel_published_at' => now('UTC')->subYears(3),
    ]);

    VideoSnapshot::factory()->create([
        'niche_id' => $niche->id,
        'channel_id' => $newChannel->id,
        'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
        'market' => VideoSnapshot::MARKET_INTL,
        'title' => 'Stoic New Video',
    ]);
    VideoSnapshot::factory()->create([
        'niche_id' => $niche->id,
        'channel_id' => $oldChannel->id,
        'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
        'market' => VideoSnapshot::MARKET_INTL,
        'title' => 'Stoic Old Video',
    ]);

    Livewire::test(NicheExplorer::class, ['nicheId' => $niche->id])
        ->assertSee('Stoic New Video')
        ->assertSee('Stoic Old Video')
        ->assertSee('Novo · 4m');

    Http::assertNothingSent();
});

it('pre-fills queryPt and queryEn from discovery Investigate Niche query params without calling external APIs', function (): void {
    Http::fake();

    $this->get(route('dashboard', ['qPt' => 'dark psychology', 'qEn' => 'dark psychology']))
        ->assertOk()
        ->assertSee('dark psychology');

    Livewire::test(NicheExplorer::class, [
        'nicheId' => null,
        'initialQueryPt' => 'estoicismo moderno',
        'initialQueryEn' => 'modern stoicism',
    ])
        ->assertSet('queryPt', 'estoicismo moderno')
        ->assertSet('queryEn', 'modern stoicism')
        ->assertSet('activeNicheId', null);

    Http::assertNothingSent();
});
