<?php

use App\Livewire\Competitors\FavoriteCompetitors;
use App\Models\Channel;
use App\Models\Niche;
use App\Models\VideoSnapshot;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('lists favorite competitors, filters by saved niche, and unfavorites a channel', function (): void {
    $niche = Niche::factory()->create(['query_pt' => 'manhwa', 'is_saved' => true]);
    $channelA = Channel::factory()->create(['title' => 'Manhwa King', 'is_favorite' => true]);
    $channelB = Channel::factory()->create(['title' => 'Music Hub', 'is_favorite' => true]);

    $niche->channels()->attach($channelA->id);

    Livewire::test(FavoriteCompetitors::class)
        ->assertSee('Manhwa King')
        ->assertSee('Music Hub')
        ->call('filterByNiche', $niche->id)
        ->assertSee('Manhwa King')
        ->assertDontSee('Music Hub')
        ->call('unfavoriteChannel', $channelA->id)
        ->assertDontSee('Manhwa King');

    expect($channelA->fresh()?->is_favorite)->toBeFalse();
});

it('searches a specific channel by handle, saves it with niche tag, and moves niches via edit modal with 0 API calls', function (): void {
    config()->set('services.youtube.api_key', 'test-key');

    $nicheAnime = Niche::factory()->create(['query_pt' => 'anime', 'is_saved' => true]);
    $nicheManhwa = Niche::factory()->create(['query_pt' => 'manhwa', 'is_saved' => true]);

    Http::fake([
        'www.googleapis.com/youtube/v3/channels*forHandle=*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_MANHWA_LAB_12345678',
                    'snippet' => [
                        'title' => 'Manhwa Lab',
                        'customUrl' => '@manhwalab',
                        'country' => 'US',
                        'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/manhwalab.jpg']],
                    ],
                    'statistics' => ['subscriberCount' => '45000', 'viewCount' => '3200000', 'videoCount' => '95'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_MANHWA_LAB']],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(FavoriteCompetitors::class)
        ->call('openSearchModal')
        ->set('searchQuery', 'manhwalab')
        ->call('searchChannels')
        ->assertDispatched('quota-updated')
        ->assertSee('Manhwa Lab')
        ->set('searchTargetNicheIds', [$nicheAnime->id])
        ->call('saveSearchedChannel', 'UC_MANHWA_LAB_12345678')
        ->assertDispatched('toast')
        ->assertSee('Já salvo');

    $saved = Channel::where('youtube_channel_id', 'UC_MANHWA_LAB_12345678')->firstOrFail();
    expect($saved->is_favorite)->toBeTrue();
    expect($saved->niches->pluck('id')->all())->toBe([$nicheAnime->id]);

    // Move from Anime to Manhwa via Edit Modal (0 extra HTTP calls)
    Livewire::test(FavoriteCompetitors::class)
        ->call('openEditModal', $saved->id)
        ->assertSet('editingChannelId', $saved->id)
        ->assertSet('editingNicheIds', [$nicheAnime->id])
        ->set('editingNicheIds', [$nicheManhwa->id])
        ->set('editingNotes', 'Referência gringa de manhwa')
        ->call('saveChannelConfiguration')
        ->assertSet('editingChannelId', null)
        ->call('filterByNiche', $nicheManhwa->id)
        ->assertSee('Manhwa Lab')
        ->call('filterByNiche', $nicheAnime->id)
        ->assertDontSee('Manhwa Lab');

    Http::assertSentCount(1);
    expect($saved->fresh()?->notes)->toBe('Referência gringa de manhwa');
});

it('clears search modal state on close/reopen and wipes X-Ray and niche tags when removing a competitor', function (): void {
    $niche = Niche::factory()->create(['query_pt' => 'manhwa', 'is_saved' => true]);
    $channel = Channel::factory()->create([
        'title' => 'Old Competitor',
        'is_favorite' => true,
        'last_xray_at' => now('UTC'),
        'weekly_upload_frequency' => 3.5,
        'notes' => 'Old note',
    ]);
    $niche->channels()->attach($channel->id);

    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_COMPETITOR_XRAY,
    ]);

    Livewire::test(FavoriteCompetitors::class)
        ->call('openSearchModal')
        ->set('searchQuery', 'burnsrecaps')
        ->set('hasSearched', true)
        ->call('closeSearchModal')
        ->assertSet('searchQuery', '')
        ->assertSet('searchResults', [])
        ->assertSet('hasSearched', false)
        ->call('requestRemoveFavorite', $channel->id)
        ->assertSet('confirmingRemoveChannelId', $channel->id)
        ->assertSee('Remover dos Favoritos?')
        ->call('cancelRemoveFavorite')
        ->assertSet('confirmingRemoveChannelId', null)
        ->call('requestRemoveFavorite', $channel->id)
        ->call('confirmRemoveFavorite')
        ->assertSet('confirmingRemoveChannelId', null)
        ->assertDispatched('toast');

    $fresh = $channel->fresh();
    expect($fresh?->is_favorite)->toBeFalse();
    expect($fresh?->last_xray_at)->toBeNull();
    expect($fresh?->weekly_upload_frequency)->toBeNull();
    expect($fresh?->notes)->toBeNull();
    expect($fresh?->niches()->count())->toBe(0);
    expect(VideoSnapshot::where('channel_id', $channel->id)->where('source', VideoSnapshot::SOURCE_COMPETITOR_XRAY)->count())->toBe(0);
});
