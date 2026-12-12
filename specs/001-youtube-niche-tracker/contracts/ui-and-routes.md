# UI Routes, Livewire Components & External API Contracts

**Feature**: `001-youtube-niche-tracker`

## 1. Web Routes & Thin HTTP Controllers

All MVP routes are local, auth-free (Constitution Principle IV), and render full-page views via thin controllers (`app/Http/Controllers/`) that host reactive Livewire 4 components (`app/Livewire/`).

| Method | URI | Route Name | Controller Action | Primary Livewire Component | Purpose |
|---|---|---|---|---|---|
| `GET` | `/` | `dashboard` | `DashboardController@index` | `App\Livewire\NicheExplorer` | Niche Search, BR vs. INTL comparison, Opportunity Score hero card, Outlier discovery |
| `GET` | `/niches` | `niches.index` | `NicheController@index` | `App\Livewire\SavedNiches` | Browse, open, annotate, refresh, or remove Saved Niches |
| `GET` | `/niches/{niche}` | `niches.show` | `NicheController@show` | `App\Livewire\NicheExplorer` | Open a specific cached/saved niche directly in the Explorer without consuming quota |
| `GET` | `/competitors` | `competitors.index` | `CompetitorController@index` | `App\Livewire\FavoriteCompetitors` | Browse, filter by niche, refresh, or unfavorite tracked competitor channels |
| `GET` | `/competitors/{channel}` | `competitors.show` | `CompetitorController@show` | `App\Livewire\CompetitorXray` | Competitor X-Ray: KPIs, weekly frequency, BRT day/hour posting charts, top videos |

---

## 2. Livewire Component Contracts

### `App\Livewire\NicheExplorer`
- **State**: `queryPt`, `queryEn`, `periodDays` (`7|30|90`, default `30`), `videoFormat` (`long|shorts|all`, default `long`), `marketFilter` (`all|BR|INTL`), `outliersOnly` (`bool`), `sortBy` (`ratio|views|recent`), `activeNicheId`, `errorMessage`, `warningMessage`.
- **Actions**:
  - `search()`: Translates `queryPt` if `queryEn` is empty (via `TranslationService`), delegates to `NicheSearchService::searchOrLoadCached()`, updates UI state and dispatches `quota-updated`.
  - `searchWithCustomEnglish()`: Re-runs/loads comparison using user-edited `queryEn` without re-translating.
  - `refreshNiche()`: Forces a fresh external fetch (overwrite in-place) for `activeNicheId`.
  - `toggleSaveNiche()`: Toggles `is_saved` on `activeNicheId` via `NicheSearchService`.
  - `toggleFavoriteChannel(int $channelId)`: Toggles `is_favorite` on a channel and optionally links it to `activeNicheId`.
  - `quickSearch(string $keyword)`: One-click starter search from empty state (`anime`, `mangá`, `manhwa`, `música`).

### `App\Livewire\CompetitorXray`
- **State**: `channelId`, `errorMessage`, `warningMessage`.
- **Actions**:
  - `mount(Channel $channel)`: Loads cached X-Ray data via `CompetitorAnalysisService::getOrFetchXray($channel, forceRefresh: false)`.
  - `refreshXray()`: Forces a fresh fetch via `CompetitorAnalysisService::getOrFetchXray($channel, forceRefresh: true)` and dispatches `quota-updated`.
  - `toggleFavorite()`: Toggles `is_favorite` on the channel.
  - `saveNotes(string $notes)`: Persists personal competitor notes.
- **Computed View Data**:
  - Channel KPIs (subscribers, total views, avg recent views, `weekly_upload_frequency`, `is_small_sample` flag when `< 5` videos).
  - `dayDistribution`: 7 items (`Seg`..`Dom`) computed in `America/Sao_Paulo`.
  - `hourDistribution`: 24 items (`00h`..`23h`) computed in `America/Sao_Paulo`, with peak hour(s) flagged for yellow accent highlighting.
  - `topVideos`: Ranked list of recent uploads with thumbnails, views, views/subs ratio, outlier badge, and BRT timestamp.

### `App\Livewire\SavedNiches`
- **Actions**: `deleteNiche(int $nicheId)`, `updateNotes(int $nicheId, string $notes)`, `refreshNiche(int $nicheId)`.

### `App\Livewire\FavoriteCompetitors`
- **Actions**: `unfavoriteChannel(int $channelId)`, `filterByNiche(?int $nicheId)`.

### `App\Livewire\QuotaMeter`
- **Listens**: `#[On('quota-updated')]`
- **Displays**: Discrete daily quota consumption (`units_used / daily_limit`, percentage bar) in the header/sidebar using `QuotaTrackingService::getTodayUsage()`.

---

## 3. External API Contracts

### YouTube Data API v3 (`App\Services\YouTubeApiService`)
- **Base URL**: `https://www.googleapis.com/youtube/v3`
- **Auth**: `key` query parameter from `config('services.youtube.api_key')` (backed by `.env` `YOUTUBE_API_KEY`).
- **Endpoints Used**:
  1. `GET /search` (`part=snippet`, `type=video`, `q`, `regionCode=BR|US`, `relevanceLanguage=pt|en`, `publishedAfter=<ISO8601>`, `maxResults=25`, `order=relevance`) — **100 units**.
  2. `GET /videos` (`part=snippet,statistics,contentDetails`, `id=<comma-separated up to 50 IDs>`) — **1 unit**.
  3. `GET /channels` (`part=snippet,statistics,contentDetails`, `id=<comma-separated up to 50 IDs>`) — **1 unit**.
  4. `GET /playlistItems` (`part=snippet,contentDetails`, `playlistId=<uploads_playlist_id>`, `maxResults=50`) — **1 unit**.
- **Error Handling**:
  - Missing API key → throws `YouTubeConfigurationException` (caught cleanly in Livewire, surfaces setup banner).
  - HTTP `403` with reason `quotaExceeded` / `dailyLimitExceeded` → throws `YouTubeQuotaExceededException` (surfaces clear quota alert while keeping all cached SQLite data interactive).
  - Timeout / 5xx → throws `YouTubeApiException` (surfaces non-blocking error banner).

### MyMemory Translation API (`App\Services\TranslationService`)
- **Endpoint**: `GET https://api.mymemory.translated.net/get?q={query}&langpair=pt|en`
- **Response Field**: `responseData.translatedText`
- **Fallback**: On timeout (5s) or non-200 response, returns `null` with a non-blocking warning so the user can still view BR results and type the English term manually.
