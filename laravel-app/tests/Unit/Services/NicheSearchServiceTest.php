<?php

use App\Models\VideoSnapshot;
use App\Services\Niches\NicheSearchService;
use Illuminate\Support\Facades\Http;

function fakeYouTubeNicheResponses(): void
{
    Http::fake([
        'api.mymemory.translated.net/*' => Http::response([
            'responseData' => ['translatedText' => 'manhwa recap'],
        ], 200),
        'www.googleapis.com/youtube/v3/search*regionCode=BR*' => Http::response([
            'items' => [
                ['id' => ['videoId' => 'br_long_1']],
                ['id' => ['videoId' => 'br_short_1']],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/search*regionCode=US*' => Http::response([
            'items' => [
                ['id' => ['videoId' => 'en_long_1']],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'br_long_1',
                    'snippet' => [
                        'channelId' => 'UC_BR_1',
                        'channelTitle' => 'Manhwa BR',
                        'title' => 'Resumo de Manhwa Ep 1',
                        'publishedAt' => '2026-12-05T18:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/br_long_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '10000', 'likeCount' => '500'],
                    'contentDetails' => ['duration' => 'PT12M00S'],
                ],
                [
                    'id' => 'br_short_1',
                    'snippet' => [
                        'channelId' => 'UC_BR_1',
                        'channelTitle' => 'Manhwa BR',
                        'title' => 'Short Manhwa',
                        'publishedAt' => '2026-12-06T18:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/br_short_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '90000', 'likeCount' => '5000'],
                    'contentDetails' => ['duration' => 'PT2M30S'],
                ],
                [
                    'id' => 'en_long_1',
                    'snippet' => [
                        'channelId' => 'UC_EN_1',
                        'channelTitle' => 'Manhwa EN',
                        'title' => 'Manhwa Recap Full',
                        'publishedAt' => '2026-12-04T20:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/en_long_1/hqdefault.jpg']],
                    ],
                    'statistics' => ['viewCount' => '100000', 'likeCount' => '4000'],
                    'contentDetails' => ['duration' => 'PT20M00S'],
                ],
            ],
        ], 200),
        'www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'id' => 'UC_BR_1',
                    'snippet' => ['title' => 'Manhwa BR', 'country' => 'BR', 'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/br.jpg']]],
                    'statistics' => ['subscriberCount' => '10000', 'viewCount' => '500000', 'videoCount' => '50'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_BR_1']],
                ],
                [
                    'id' => 'UC_EN_1',
                    'snippet' => ['title' => 'Manhwa EN', 'country' => 'US', 'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/en.jpg']]],
                    'statistics' => ['subscriberCount' => '20000', 'viewCount' => '2000000', 'videoCount' => '80'],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU_EN_1']],
                ],
            ],
        ], 200),
    ]);
}

it('fetches BR vs INTL niche results, excludes Shorts when format=long, and reuses SQLite cache', function (): void {
    config()->set('services.youtube.api_key', 'test-key');
    fakeYouTubeNicheResponses();

    $service = app(NicheSearchService::class);

    $first = $service->searchOrLoadCached('resumo de manhwa', null, 30, 'long');
    expect($first['from_cache'])->toBeFalse();
    expect($first['niche']->query_en)->toBe('manhwa recap');
    expect($first['niche']->br_video_count)->toBe(1);
    expect($first['niche']->intl_video_count)->toBe(1);
    expect($first['niche']->opportunity_score)->toBeGreaterThan(0);

    $videos = $service->getFilteredVideos($first['niche']->id);
    expect($videos)->toHaveCount(2);
    expect($videos->firstWhere('youtube_video_id', 'en_long_1')?->is_outlier)->toBeTrue();

    // Second identical search serves from cache without calling YouTube again
    $second = $service->searchOrLoadCached('resumo de manhwa', 'manhwa recap', 30, 'long');
    expect($second['from_cache'])->toBeTrue();
    expect($second['niche']->id)->toBe($first['niche']->id);

    // Manual refresh overwrites snapshots in-place (still 2 snapshots, not 4)
    $service->refreshNiche($first['niche']);
    expect(VideoSnapshot::where('niche_id', $first['niche']->id)->count())->toBe(2);
});
