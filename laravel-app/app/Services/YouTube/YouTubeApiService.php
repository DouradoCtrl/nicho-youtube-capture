<?php

namespace App\Services\YouTube;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use DateInterval;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class YouTubeApiService
{
    private const BASE_URL = 'https://www.googleapis.com/youtube/v3';

    public const SHORT_MAX_DURATION_SECONDS = 180;

    public function __construct(private QuotaTrackingService $quotaTrackingService) {}

    public function hasApiKey(): bool
    {
        $key = config('services.youtube.api_key');

        return is_string($key) && trim($key) !== '';
    }

    /**
     * @return list<string>
     */
    public function searchVideoIds(
        string $query,
        string $regionCode,
        string $relevanceLanguage,
        string $publishedAfterIso,
        int $maxResults = 25,
        ?string $videoDuration = null,
        string $order = 'relevance',
    ): array {
        $params = [
            'part' => 'snippet',
            'type' => 'video',
            'q' => $query,
            'regionCode' => $regionCode,
            'relevanceLanguage' => $relevanceLanguage,
            'publishedAfter' => $publishedAfterIso,
            'maxResults' => min(50, max(1, $maxResults)),
            'order' => in_array($order, ['relevance', 'viewCount', 'date'], true) ? $order : 'relevance',
        ];

        if ($videoDuration !== null && in_array($videoDuration, ['short', 'medium', 'long'], true)) {
            $params['videoDuration'] = $videoDuration;
        }

        $payload = $this->request('/search', $params, isSearch: true);

        $items = $payload['items'] ?? [];
        if (! is_array($items)) {
            return [];
        }

        $videoIds = [];
        foreach ($items as $item) {
            $videoId = $item['id']['videoId'] ?? null;
            if (is_string($videoId) && $videoId !== '') {
                $videoIds[] = $videoId;
            }
        }

        return array_values(array_unique($videoIds));
    }

    /**
     * @param  list<string>  $videoIds
     * @return list<array{
     *     youtube_video_id: string,
     *     youtube_channel_id: string,
     *     channel_title: string,
     *     title: string,
     *     thumbnail_url: string|null,
     *     duration_seconds: int,
     *     is_short: bool,
     *     view_count: int,
     *     like_count: int,
     *     published_at: string
     * }>
     */
    public function getVideosDetails(array $videoIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter($videoIds)));
        if ($uniqueIds === []) {
            return [];
        }

        $results = [];

        foreach (array_chunk($uniqueIds, 50) as $chunk) {
            $payload = $this->request('/videos', [
                'part' => 'snippet,statistics,contentDetails',
                'id' => implode(',', $chunk),
            ], isSearch: false);

            $items = $payload['items'] ?? [];
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                $id = $item['id'] ?? null;
                $snippet = $item['snippet'] ?? [];
                $statistics = $item['statistics'] ?? [];
                $contentDetails = $item['contentDetails'] ?? [];

                if (! is_string($id) || ! is_array($snippet)) {
                    continue;
                }

                $durationSeconds = self::parseIso8601Duration(
                    is_string($contentDetails['duration'] ?? null) ? $contentDetails['duration'] : ''
                );

                $results[] = [
                    'youtube_video_id' => $id,
                    'youtube_channel_id' => (string) ($snippet['channelId'] ?? ''),
                    'channel_title' => (string) ($snippet['channelTitle'] ?? 'Unknown Channel'),
                    'title' => (string) ($snippet['title'] ?? 'Untitled Video'),
                    'thumbnail_url' => $this->extractThumbnailUrl($snippet['thumbnails'] ?? null),
                    'duration_seconds' => $durationSeconds,
                    'is_short' => $durationSeconds > 0 && $durationSeconds <= self::SHORT_MAX_DURATION_SECONDS,
                    'view_count' => (int) ($statistics['viewCount'] ?? 0),
                    'like_count' => (int) ($statistics['likeCount'] ?? 0),
                    'published_at' => (string) ($snippet['publishedAt'] ?? now('UTC')->toIso8601String()),
                ];
            }
        }

        return $results;
    }

    /**
     * @param  list<string>  $channelIds
     * @return array<string, array{
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url: string|null,
     *     thumbnail_url: string|null,
     *     country: string|null,
     *     uploads_playlist_id: string|null,
     *     subscriber_count: int|null,
     *     view_count: int,
     *     video_count: int,
     *     channel_published_at: string|null
     * }>
     */
    public function getChannelsDetails(array $channelIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter($channelIds)));
        if ($uniqueIds === []) {
            return [];
        }

        $channels = [];

        foreach (array_chunk($uniqueIds, 50) as $chunk) {
            $payload = $this->request('/channels', [
                'part' => 'snippet,statistics,contentDetails',
                'id' => implode(',', $chunk),
            ], isSearch: false);

            $items = $payload['items'] ?? [];
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                $id = $item['id'] ?? null;
                $snippet = $item['snippet'] ?? [];
                $statistics = $item['statistics'] ?? [];
                $contentDetails = $item['contentDetails'] ?? [];

                if (! is_string($id) || ! is_array($snippet)) {
                    continue;
                }

                $hiddenSubscribers = (bool) ($statistics['hiddenSubscriberCount'] ?? false);
                $subscriberCount = $hiddenSubscribers || ! isset($statistics['subscriberCount'])
                    ? null
                    : (int) $statistics['subscriberCount'];

                $uploadsPlaylistId = $contentDetails['relatedPlaylists']['uploads'] ?? null;

                $channels[$id] = [
                    'youtube_channel_id' => $id,
                    'title' => (string) ($snippet['title'] ?? 'Unknown Channel'),
                    'custom_url' => is_string($snippet['customUrl'] ?? null) ? $snippet['customUrl'] : null,
                    'thumbnail_url' => $this->extractThumbnailUrl($snippet['thumbnails'] ?? null),
                    'country' => is_string($snippet['country'] ?? null) ? $snippet['country'] : null,
                    'uploads_playlist_id' => is_string($uploadsPlaylistId) ? $uploadsPlaylistId : null,
                    'subscriber_count' => $subscriberCount,
                    'view_count' => (int) ($statistics['viewCount'] ?? 0),
                    'video_count' => (int) ($statistics['videoCount'] ?? 0),
                    'channel_published_at' => is_string($snippet['publishedAt'] ?? null) ? $snippet['publishedAt'] : null,
                ];
            }
        }

        return $channels;
    }

    /**
     * @return list<string>
     */
    public function getUploadsPlaylistVideoIds(string $uploadsPlaylistId, int $maxResults = 50): array
    {
        $payload = $this->request('/playlistItems', [
            'part' => 'contentDetails',
            'playlistId' => $uploadsPlaylistId,
            'maxResults' => min(50, max(1, $maxResults)),
        ], isSearch: false);

        $items = $payload['items'] ?? [];
        if (! is_array($items)) {
            return [];
        }

        $videoIds = [];
        foreach ($items as $item) {
            $videoId = $item['contentDetails']['videoId'] ?? null;
            if (is_string($videoId) && $videoId !== '') {
                $videoIds[] = $videoId;
            }
        }

        return array_values(array_unique($videoIds));
    }

    /**
     * @return array{
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url: string|null,
     *     thumbnail_url: string|null,
     *     country: string|null,
     *     uploads_playlist_id: string|null,
     *     subscriber_count: int|null,
     *     view_count: int,
     *     video_count: int,
     *     channel_published_at: string|null
     * }|null
     */
    public function getChannelByHandle(string $handle): ?array
    {
        $normalized = '@'.ltrim(trim($handle), '@');
        if ($normalized === '@') {
            return null;
        }

        $payload = $this->request('/channels', [
            'part' => 'snippet,statistics,contentDetails',
            'forHandle' => $normalized,
        ], isSearch: false);

        $items = $payload['items'] ?? [];
        if (! is_array($items) || $items === []) {
            return null;
        }

        $item = $items[0];
        if (! is_array($item)) {
            return null;
        }

        return $this->mapChannelItem($item);
    }

    /**
     * @return list<string>
     */
    public function searchChannelIds(string $query, int $maxResults = 6): array
    {
        return $this->searchSimilarChannelIds($query, null, null, $maxResults);
    }

    /**
     * @return list<string>
     */
    public function searchSimilarChannelIds(
        string $query,
        ?string $regionCode = null,
        ?string $relevanceLanguage = null,
        int $maxResults = 15,
    ): array {
        $params = [
            'part' => 'snippet',
            'type' => 'channel',
            'q' => trim($query),
            'maxResults' => min(25, max(1, $maxResults)),
        ];

        if ($regionCode !== null && $regionCode !== '') {
            $params['regionCode'] = $regionCode;
        }

        if ($relevanceLanguage !== null && $relevanceLanguage !== '') {
            $params['relevanceLanguage'] = $relevanceLanguage;
        }

        $payload = $this->request('/search', $params, isSearch: true);

        $items = $payload['items'] ?? [];
        if (! is_array($items)) {
            return [];
        }

        $channelIds = [];
        foreach ($items as $item) {
            $channelId = $item['id']['channelId'] ?? null;
            if (is_string($channelId) && $channelId !== '') {
                $channelIds[] = $channelId;
            }
        }

        return array_values(array_unique($channelIds));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url: string|null,
     *     thumbnail_url: string|null,
     *     country: string|null,
     *     uploads_playlist_id: string|null,
     *     subscriber_count: int|null,
     *     view_count: int,
     *     video_count: int,
     *     channel_published_at: string|null
     * }|null
     */
    private function mapChannelItem(array $item): ?array
    {
        $id = $item['id'] ?? null;
        $snippet = $item['snippet'] ?? [];
        $statistics = $item['statistics'] ?? [];
        $contentDetails = $item['contentDetails'] ?? [];

        if (! is_string($id) || ! is_array($snippet)) {
            return null;
        }

        $hiddenSubscribers = (bool) ($statistics['hiddenSubscriberCount'] ?? false);
        $subscriberCount = $hiddenSubscribers || ! isset($statistics['subscriberCount'])
            ? null
            : (int) $statistics['subscriberCount'];

        $uploadsPlaylistId = $contentDetails['relatedPlaylists']['uploads'] ?? null;

        return [
            'youtube_channel_id' => $id,
            'title' => (string) ($snippet['title'] ?? 'Unknown Channel'),
            'custom_url' => is_string($snippet['customUrl'] ?? null) ? $snippet['customUrl'] : null,
            'thumbnail_url' => $this->extractThumbnailUrl($snippet['thumbnails'] ?? null),
            'country' => is_string($snippet['country'] ?? null) ? $snippet['country'] : null,
            'uploads_playlist_id' => is_string($uploadsPlaylistId) ? $uploadsPlaylistId : null,
            'subscriber_count' => $subscriberCount,
            'view_count' => (int) ($statistics['viewCount'] ?? 0),
            'video_count' => (int) ($statistics['videoCount'] ?? 0),
            'channel_published_at' => is_string($snippet['publishedAt'] ?? null) ? $snippet['publishedAt'] : null,
        ];
    }

    public static function parseIso8601Duration(string $isoDuration): int
    {
        if ($isoDuration === '' || ! str_starts_with($isoDuration, 'P')) {
            return 0;
        }

        try {
            $interval = new DateInterval($isoDuration);

            return ($interval->d * 86400)
                + ($interval->h * 3600)
                + ($interval->i * 60)
                + $interval->s;
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @param  array<string, int|string>  $params
     * @return array<string, mixed>
     */
    private function request(string $endpoint, array $params, bool $isSearch): array
    {
        if (! $this->hasApiKey()) {
            throw new YouTubeConfigurationException(
                'Chave YOUTUBE_API_KEY não configurada no arquivo .env.'
            );
        }

        $apiKey = (string) config('services.youtube.api_key');

        try {
            $response = Http::timeout(15)->get(self::BASE_URL.$endpoint, [
                ...$params,
                'key' => $apiKey,
            ]);
        } catch (ConnectionException $exception) {
            throw new YouTubeApiException(
                'Não foi possível conectar à API do YouTube: '.$exception->getMessage(),
                previous: $exception,
            );
        }

        if ($response->failed()) {
            $this->handleErrorResponse($response);
        }

        if ($isSearch) {
            $this->quotaTrackingService->recordSearchCall();
        } else {
            $this->quotaTrackingService->recordDetailCall();
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }

    private function handleErrorResponse(Response $response): never
    {
        $body = $response->json();
        $reason = is_array($body) ? ($body['error']['errors'][0]['reason'] ?? '') : '';
        $message = is_array($body) ? ($body['error']['message'] ?? 'Erro ao consultar a API do YouTube.') : 'Erro ao consultar a API do YouTube.';

        if ($response->status() === 403 && in_array($reason, ['quotaExceeded', 'dailyLimitExceeded'], true)) {
            throw new YouTubeQuotaExceededException(
                'Cota diária da YouTube Data API v3 esgotada. Seus dados salvos em cache continuam disponíveis.'
            );
        }

        if ($response->status() === 400 && $reason === 'keyInvalid') {
            throw new YouTubeConfigurationException(
                'A chave YOUTUBE_API_KEY informada no .env é inválida.'
            );
        }

        throw new YouTubeApiException((string) $message, $response->status());
    }

    private function extractThumbnailUrl(mixed $thumbnails): ?string
    {
        if (! is_array($thumbnails)) {
            return null;
        }

        foreach (['high', 'medium', 'default'] as $size) {
            $url = $thumbnails[$size]['url'] ?? null;
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return null;
    }
}
