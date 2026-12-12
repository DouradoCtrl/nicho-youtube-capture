<?php

use App\Livewire\Competitors\CompetitorXray;
use App\Models\Channel;
use App\Models\CompetitorRanking;
use App\Models\CompetitorRankingEntry;
use App\Models\VideoSnapshot;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('renders cached competitor X-Ray with BRT schedule and saves notes without API calls', function (): void {
    Http::fake();

    $channel = Channel::factory()->create([
        'title' => 'Shonen Insights',
        'subscriber_count' => 25000,
        'weekly_upload_frequency' => 2.5,
        'last_xray_at' => now('UTC'),
    ]);

    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_COMPETITOR_XRAY,
        'title' => 'Top Shonen Video',
        'view_count' => 95000,
        'published_at' => '2026-12-07 21:00:00',
    ]);

    Livewire::test(CompetitorXray::class, ['channel' => $channel])
        ->assertSee('Shonen Insights')
        ->assertSee('Top Shonen Video')
        ->assertSee('18h')
        ->set('notes', 'Posta toda segunda às 18h')
        ->call('saveNotes')
        ->call('toggleFavorite');

    Http::assertNothingSent();
    expect($channel->fresh()?->is_favorite)->toBeTrue();
    expect($channel->fresh()?->notes)->toBe('Posta toda segunda às 18h');
});

it('shows empty Consultar Ranking state with 0 calls and renders Posição no Ranking highlight when cached', function (): void {
    Http::fake();

    $channel = Channel::factory()->create([
        'youtube_channel_id' => 'UC_XRAY_RANK_000000001',
        'title' => 'Burns Recaps',
        'last_xray_at' => now('UTC'),
    ]);

    // No ranking yet: shows Consultar Ranking and makes 0 HTTP calls
    Livewire::test(CompetitorXray::class, ['channel' => $channel])
        ->assertSee('Posição no Ranking')
        ->assertSee('Consultar Ranking');

    // Seed stored ranking in SQLite: base channel is #2 of 2 in BR
    $ranking = CompetitorRanking::factory()->create([
        'channel_id' => $channel->id,
        'market' => CompetitorRanking::MARKET_BR,
        'query_used' => 'simpsons recaps',
    ]);

    CompetitorRankingEntry::factory()->create([
        'competitor_ranking_id' => $ranking->id,
        'youtube_channel_id' => 'UC_TOP_ONE_00000000001',
        'title' => 'Top One',
        'avg_views_per_video' => 500000,
        'is_base_channel' => false,
    ]);

    CompetitorRankingEntry::factory()->create([
        'competitor_ranking_id' => $ranking->id,
        'youtube_channel_id' => $channel->youtube_channel_id,
        'title' => $channel->title,
        'avg_views_per_video' => 200000,
        'is_base_channel' => true,
    ]);

    Livewire::test(CompetitorXray::class, ['channel' => $channel])
        ->assertSee('#2')
        ->assertSee('de 2')
        ->assertSee('Ver ranking completo');

    Http::assertNothingSent();
});

it('requires double-check confirmation when unfavoriting from X-Ray and clears local data on confirm', function (): void {
    $channel = Channel::factory()->create([
        'title' => 'Burns Recaps',
        'is_favorite' => true,
        'last_xray_at' => now('UTC'),
        'notes' => 'Nota do canal',
    ]);

    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_COMPETITOR_XRAY,
    ]);

    CompetitorRanking::factory()->create([
        'channel_id' => $channel->id,
        'market' => CompetitorRanking::MARKET_GLOBAL,
    ]);

    Livewire::test(CompetitorXray::class, ['channel' => $channel])
        ->call('toggleFavorite')
        ->assertSet('confirmingRemove', true)
        ->assertSee('Remover dos Favoritos?')
        ->call('cancelRemoveFavorite')
        ->assertSet('confirmingRemove', false);

    expect($channel->fresh()?->is_favorite)->toBeTrue();

    Livewire::test(CompetitorXray::class, ['channel' => $channel])
        ->call('toggleFavorite')
        ->call('confirmRemoveFavorite')
        ->assertDispatched('toast')
        ->assertRedirect(route('competitors.index'));

    $fresh = $channel->fresh();
    expect($fresh?->is_favorite)->toBeFalse();
    expect($fresh?->last_xray_at)->toBeNull();
    expect($fresh?->notes)->toBeNull();
    expect(VideoSnapshot::where('channel_id', $channel->id)->where('source', VideoSnapshot::SOURCE_COMPETITOR_XRAY)->count())->toBe(0);
    expect(CompetitorRanking::where('channel_id', $channel->id)->count())->toBe(0);
});
