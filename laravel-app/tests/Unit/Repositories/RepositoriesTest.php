<?php

use App\Models\Channel;
use App\Models\CompetitorRanking;
use App\Models\DiscoveryRun;
use App\Models\Niche;
use App\Models\VideoSnapshot;
use App\Repositories\ChannelRepository;
use App\Repositories\CompetitorRankingRepository;
use App\Repositories\DailyQuotaUsageRepository;
use App\Repositories\DiscoveryRunRepository;
use App\Repositories\NicheRepository;
use App\Repositories\TranslationCacheRepository;
use App\Repositories\VideoSnapshotRepository;

it('performs CRUD operations via BaseRepository and NicheRepository', function (): void {
    $repo = app(NicheRepository::class);

    $created = $repo->create([
        'query_pt' => 'resumo de manhwa',
        'query_en' => 'manhwa recap',
        'period_days' => 30,
        'video_format' => 'long',
        'is_saved' => true,
        'opportunity_score' => 78,
    ]);

    expect($repo->find($created->id)?->id)->toBe($created->id);
    expect($repo->findOrFail($created->id)->query_pt)->toBe('resumo de manhwa');
    expect($repo->all())->toHaveCount(1);

    $found = $repo->findBySearchParams('  Resumo de Manhwa ', 'MANHWA RECAP', 30, 'long');
    expect($found?->id)->toBe($created->id);
    expect($repo->getSaved())->toHaveCount(1);

    $repo->update($created, ['notes' => 'Sub-nicho promissor']);
    expect($repo->find($created->id)?->notes)->toBe('Sub-nicho promissor');

    expect($repo->delete($created))->toBeTrue();
    expect($repo->find($created->id))->toBeNull();
});

it('upserts channels and filters favorites by niche in ChannelRepository', function (): void {
    $repo = app(ChannelRepository::class);
    $niche = Niche::factory()->create(['is_saved' => true]);

    $channel = $repo->upsertByYouTubeId('UC_TEST_123', [
        'title' => 'Manhwa Lab',
        'subscriber_count' => 15000,
        'is_favorite' => true,
    ]);

    $repo->attachToNiche($channel, $niche->id);

    expect($repo->findByYouTubeId('UC_TEST_123')?->title)->toBe('Manhwa Lab');
    expect($repo->getFavorites())->toHaveCount(1);
    expect($repo->getFavorites($niche->id))->toHaveCount(1);
    expect($repo->getFavorites(99999))->toHaveCount(0);
    expect($repo->getFavoriteYouTubeIds())->toBe(['UC_TEST_123']);

    $nicheB = Niche::factory()->create(['is_saved' => true]);
    $repo->syncNiches($channel, [$nicheB->id]);
    expect($repo->getFavorites($niche->id))->toHaveCount(0);
    expect($repo->getFavorites($nicheB->id))->toHaveCount(1);
});

it('filters, sorts, and deletes snapshots in VideoSnapshotRepository', function (): void {
    $repo = app(VideoSnapshotRepository::class);
    $niche = Niche::factory()->create();
    $channel = Channel::factory()->create();

    VideoSnapshot::factory()->create([
        'niche_id' => $niche->id,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
        'market' => VideoSnapshot::MARKET_BR,
        'view_count' => 10000,
        'views_to_subs_ratio' => 1.5,
        'is_outlier' => false,
    ]);

    VideoSnapshot::factory()->create([
        'niche_id' => $niche->id,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_NICHE_SEARCH,
        'market' => VideoSnapshot::MARKET_INTL,
        'view_count' => 80000,
        'views_to_subs_ratio' => 4.2,
        'is_outlier' => true,
    ]);

    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'channel_id' => $channel->id,
        'source' => VideoSnapshot::SOURCE_COMPETITOR_XRAY,
        'market' => VideoSnapshot::MARKET_INTL,
    ]);

    expect($repo->getForNiche($niche->id))->toHaveCount(2);
    expect($repo->getForNiche($niche->id, 'INTL', true, 'ratio'))->toHaveCount(1);
    expect($repo->getForNiche($niche->id, 'all', false, 'views')->first()?->view_count)->toBe(80000);
    expect($repo->getForCompetitorXray($channel->id))->toHaveCount(1);

    expect($repo->deleteForNiche($niche->id))->toBe(2);
    expect($repo->deleteForCompetitorXray($channel->id))->toBe(1);
});

it('stores and retrieves cached translations and daily quota records', function (): void {
    $translationRepo = app(TranslationCacheRepository::class);
    $quotaRepo = app(DailyQuotaUsageRepository::class);

    $translationRepo->storeTranslation('Resumo de Anime', 'Anime Recap');
    expect($translationRepo->findBySourceText('resumo de anime')?->translated_text)->toBe('anime recap');

    $usage = $quotaRepo->getOrCreateForDate('2026-12-12', 10000);
    expect($usage->units_used)->toBe(0);
    expect($usage->daily_limit)->toBe(10000);
});

it('persists, replaces entries, and clears competitor rankings in CompetitorRankingRepository', function (): void {
    $repo = app(CompetitorRankingRepository::class);
    $channel = Channel::factory()->create();

    $ranking = $repo->upsertForChannelAndMarket($channel->id, CompetitorRanking::MARKET_BR, 'simpsons recaps');
    $repo->replaceEntries($ranking, [
        [
            'youtube_channel_id' => $channel->youtube_channel_id,
            'title' => $channel->title,
            'avg_views_per_video' => 150000,
            'is_base_channel' => true,
        ],
    ]);

    expect($repo->findForChannelAndMarket($channel->id, 'BR')?->entries)->toHaveCount(1);
    expect($repo->getAllForChannel($channel->id))->toHaveCount(1);
    expect($repo->deleteForChannel($channel->id))->toBe(1);
    expect($repo->getAllForChannel($channel->id))->toHaveCount(0);
});

it('finds discovery runs, filters discovery snapshots by channel age and size, and detects new channels', function (): void {
    $runRepo = app(DiscoveryRunRepository::class);
    $snapshotRepo = app(VideoSnapshotRepository::class);

    $run = $runRepo->create([
        'market' => 'US',
        'style_key' => 'explainers',
        'period_days' => 14,
        'video_format' => 'long',
        'last_refreshed_at' => now('UTC'),
    ]);

    expect($runRepo->findByParams('US', 'explainers', 14, 'long')?->id)->toBe($run->id);
    expect($runRepo->getRecent(5))->toHaveCount(1);

    $newSmallChannel = Channel::factory()->create([
        'subscriber_count' => 8000,
        'channel_published_at' => now('UTC')->subMonths(4),
    ]);
    $oldBigChannel = Channel::factory()->create([
        'subscriber_count' => 250000,
        'channel_published_at' => now('UTC')->subYears(4),
    ]);
    $unknownAgeChannel = Channel::factory()->create([
        'subscriber_count' => null,
        'channel_published_at' => null,
    ]);

    expect($newSmallChannel->isNewChannel())->toBeTrue();
    expect($newSmallChannel->ageInMonths())->toBe(4);
    expect($oldBigChannel->isNewChannel())->toBeFalse();
    expect($unknownAgeChannel->isNewChannel())->toBeFalse();
    expect($unknownAgeChannel->ageInMonths())->toBeNull();

    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'discovery_run_id' => $run->id,
        'channel_id' => $newSmallChannel->id,
        'source' => VideoSnapshot::SOURCE_DISCOVERY,
        'market' => VideoSnapshot::MARKET_INTL,
        'view_count' => 120000,
        'views_to_subs_ratio' => 15.0,
        'is_outlier' => true,
    ]);
    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'discovery_run_id' => $run->id,
        'channel_id' => $oldBigChannel->id,
        'source' => VideoSnapshot::SOURCE_DISCOVERY,
        'market' => VideoSnapshot::MARKET_INTL,
        'view_count' => 300000,
        'views_to_subs_ratio' => 1.2,
        'is_outlier' => false,
    ]);
    VideoSnapshot::factory()->create([
        'niche_id' => null,
        'discovery_run_id' => $run->id,
        'channel_id' => $unknownAgeChannel->id,
        'source' => VideoSnapshot::SOURCE_DISCOVERY,
        'market' => VideoSnapshot::MARKET_INTL,
        'view_count' => 50000,
        'views_to_subs_ratio' => null,
        'is_outlier' => false,
    ]);

    expect($snapshotRepo->getForDiscoveryRun($run->id))->toHaveCount(3);
    expect($snapshotRepo->getForDiscoveryRun($run->id, maxChannelAgeMonths: 6))->toHaveCount(1);
    expect($snapshotRepo->getForDiscoveryRun($run->id, maxSubscribers: 10000))->toHaveCount(1);
    expect($snapshotRepo->getForDiscoveryRun($run->id, outliersOnly: true))->toHaveCount(1);
    expect($snapshotRepo->getForDiscoveryRun($run->id, sortBy: 'views')->first()?->view_count)->toBe(300000);
    expect($snapshotRepo->getForDiscoveryRun($run->id, sortBy: 'newest_channel')->first()?->channel_id)->toBe($newSmallChannel->id);

    expect($snapshotRepo->deleteForDiscoveryRun($run->id))->toBe(3);
    expect(DiscoveryRun::find($run->id))->not->toBeNull();
});
