# Phase 0 Research: Competitor Similar Channels & Market Ranking

**Feature**: `004-competitor-similar-ranking` | **Date**: 2026-12-12

## 1. Quota-Optimal Similar Channel Discovery (`GLOBAL`, `US`, `BR`)

- **Decision**: Use `YouTubeApiService::searchSimilarChannelIds(query, regionCode, relevanceLanguage, maxResults: 15)` (`GET /search?part=snippet&type=channel`) costing **100 units**, followed by a single batched `getChannelsDetails()` call (**1 unit**) containing all discovered channel IDs **plus** the base channel's `youtube_channel_id`.
- **Total cost per on-demand market tab**: **101 units** (only when the user explicitly clicks **Consultar** or **↻ Atualizar** on that specific tab).
- **Market Parameters**:
  - `GLOBAL`: `regionCode = null`, `relevanceLanguage = null`
  - `US`: `regionCode = 'US'`, `relevanceLanguage = 'en'`
  - `BR`: `regionCode = 'BR'`, `relevanceLanguage = 'pt'`
- **Rationale**: Searching `type=channel` returns up to 15 unique competing channels directly without deduplicating videos, and including the base channel in the same batched `channels.list` call costs **0 extra units** while guaranteeing fresh metrics for accurate `#1..#N` ranking.

## 2. Automatic Topic Query Suggestion

- **Decision**: In `CompetitorRankingService::suggestQueryForChannel(Channel $channel, string $market)`:
  1. If the channel has associated saved niches, pick the first saved niche: use `query_pt` for `BR`, and `query_en ?? query_pt` for `US`/`GLOBAL` (calling `TranslationService` only if `query_en` is missing for `US`/`GLOBAL`, or if only an English term exists for `BR`).
  2. Otherwise, if the channel has cached X-Ray videos, extract the top 2–3 recurring non-stopword terms from recent video titles.
  3. Otherwise, fall back to the channel's `title`.
- **Rationale**: Reuses the creator's own niche classification first (highest signal), falls back gracefully for uncategorized channels, and remains 100% editable in the modal.

## 3. Shared Modal Livewire Architecture

- **Decision**: Create a single reusable Livewire component `App\Livewire\Competitors\SimilarRankingModal` mounted on both `/competitors` and `/competitors/{channel}`, triggered via Livewire event `#[On('open-similar-ranking')]`.
- **Rationale**: Eliminates code duplication between `FavoriteCompetitors` and `CompetitorXray`, keeps both parent components thin, and broadcasts `ranking-updated` + `quota-updated` + `toast` automatically so the X-Ray **Posição no Ranking** card updates live whenever a tab is consulted or refreshed.

## 4. Ranking Metrics & Zero-Safe Formulas

- **Média de Views / Vídeo** (`avg_views_per_video`): `video_count > 0 ? (int) round($viewCount / $videoCount) : 0`.
- **Potencial** (`potential_ratio`): `subscriber_count !== null && subscriber_count > 0 ? round($avgViewsPerVideo / $subscriberCount, 2) : null` (displayed as `N/A` when null).
- **Rank Position Bar (`<x-ui.rank-position-bar>`)**: Computes relative position `0..100%` where `#1` sits at the right end (`No. 1`) and `#N` sits at the left (`No. N`), styled directly after the Lendora *Your Rank* indicator (`#FFE171` accent marker on a subtle track).
