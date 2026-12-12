# Phase 0 Research: YouTube Niche Tracker & Opportunity Analyzer

**Feature**: `001-youtube-niche-tracker` | **Date**: 2026-12-12

## 1. YouTube Data API v3 Quota-Optimal Strategy

- **Decision**: Use YouTube Data API v3 directly via Laravel's built-in `Http` client (`Illuminate\Support\Facades\Http`) with a dedicated `YouTubeApiService`, minimizing `search.list` calls and batching all detail lookups via `videos.list`, `channels.list`, and `playlistItems.list`.
- **Quota Cost Breakdown**:
  - `search.list` (1 call per market, `maxResults=25`): **100 units** each → **200 units** for a full BR + INTL niche search.
  - `videos.list` (`part=snippet,statistics,contentDetails`, batched up to 50 video IDs): **1 unit** per call → **1 unit** total for both markets combined (up to 50 IDs).
  - `channels.list` (`part=snippet,statistics,contentDetails`, batched up to 50 unique channel IDs): **1 unit** per call → **1 unit** total.
  - **Total per fresh Niche Search (BR + INTL)**: **~202 units** (allowing ~49 fresh niche searches/day within the free 10,000-unit daily quota, and unlimited cached views).
  - **Competitor X-Ray (`playlistItems.list` on `uploads` playlist + `videos.list`)**: `channels.list` (1 unit if not cached) + `playlistItems.list` (`maxResults=50`, 1 unit) + `videos.list` (1 unit) = **2–3 units total** per competitor!
- **Rationale**: Avoids spending 100 units on `search.list` when inspecting competitor uploads, captures video thumbnails (`snippet.thumbnails`), channel avatars (`snippet.thumbnails`), exact ISO 8601 video duration (`contentDetails.duration`), and subscriber counts in minimal batched calls, and is trivially mockable with `Http::fake()` in Pest tests.
- **Alternatives considered**:
  - Scraping YouTube HTML/yt-dlp: Fragile, breaks frequently, violates YouTube ToS, and complicates local setup.
  - Third-party PHP SDK (`google/apiclient`): Heavy dependency (~100MB+ of unused Google services) compared to 4 clean `Http::get()` calls in `YouTubeApiService`.

## 2. Video Format Classification (Long-form vs. Shorts)

- **Decision**: Parse ISO 8601 `contentDetails.duration` returned by `videos.list` into `duration_seconds` (`DateInterval`). Classify `duration_seconds <= 60` as `short` (`is_short = true`) and `duration_seconds > 60` as `long` (`is_short = false`). When searching with `video_format = 'long'`, request `videoDuration=medium` or `any` and filter exact duration locally (or fetch `maxResults=25` with `videoDuration=any` and apply exact `> 60s` / `<= 60s` classification so changing format filters locally or evaluating exact boundaries is accurate). To avoid missing >20min videos (which YouTube splits into `medium` 4–20m and `long` >20m), query `search.list` without restricting to `medium` alone, then filter/tag accurately using exact `duration_seconds` from `videos.list`.
- **Rationale**: YouTube's `videoDuration` parameter defines `short` as `< 4 minutes` (not ≤ 60s) and `long` as `> 20 minutes`, which does not match actual YouTube Shorts (≤ 60s). Exact `contentDetails.duration` parsing guarantees 100% accurate Shorts vs. Long-form classification.
- **Alternatives considered**:
  - Relying solely on YouTube's `videoDuration=short` parameter: Inaccurate because it includes 1–4 minute standard videos.

## 3. Automatic PT-BR → EN Translation Strategy

- **Decision**: Use the free **MyMemory Translation API** (`https://api.mymemory.translated.net/get?q={query}&langpair=pt|en`) via Laravel `Http::timeout(5)->get()`, cached permanently in the `translation_caches` SQLite table. If the HTTP call fails, times out, or returns an invalid payload, degrade gracefully by returning the original query or `null` and allowing the user to type/edit the English query directly in the UI.
- **Rationale**: Zero extra Composer dependencies, no API key required for light personal usage (~5,000 chars/day), clean JSON response, easily faked via `Http::fake()` in tests, and cached in SQLite so repeated terms never hit the external endpoint again.
- **Alternatives considered**:
  - `stichoza/google-translate-php` (unofficial scraping endpoint): Risk of rate-limit/429 blocks and extra package dependency.
  - DeepL / OpenAI / Gemini API: Requires an extra paid/configured API key for the user in MVP.

## 4. Opportunity Score (0–100%) Calculation

- **Decision**: Compute a deterministic, transparent **Opportunity Score (0–100%)** in `OpportunityScoringService`:
  - **Outlier Threshold**: A video is an outlier when `subscribers > 0` and `(views / subscribers) >= 2.0`.
  - **Outlier Rate Component (60% weight)**: `outlier_rate = (outlier_count / scorable_video_count) * 100` (0–100).
  - **International-vs-Brazil Demand Gap Component (40% weight)**:
    - Compare average views of International videos (`intl_avg_views`) vs. Brazil videos (`br_avg_views`) and result availability:
    - If `intl_count == 0`: `gap_score = 0`.
    - Else if `br_count == 0` and `intl_avg_views > 0`: `gap_score = 100` (strong untapped adaptation opportunity).
    - Else: `ratio = intl_avg_views / max(br_avg_views, 1)`. Normalize `gap_score = min(100, round((ratio / 3.0) * 100))` (so an international market averaging ≥ 3x Brazil's views scores 100%, 1.5x scores 50%, etc.).
  - **Final Opportunity Score**: `round((outlier_rate * 0.60) + (gap_score * 0.40))`, clamped to `0..100`.
- **Rationale**: Directly reflects the user's strategy (high outlier velocity + strong foreign demand with lower local saturation), is completely deterministic, easy to explain as sub-metrics in the black hero card, and 100% unit-testable.
- **Alternatives considered**:
  - Opaque ML/AI scoring: Unpredictable, requires external LLM calls, and harder to test deterministically.

## 5. Posting Schedule & Timezone Normalization

- **Decision**: Store all YouTube `publishedAt` timestamps as UTC (`timestamp` / ISO-8601 UTC in SQLite). In `CompetitorAnalysisService`, convert each video's `published_at` using `Carbon::parse($ts, 'UTC')->setTimezone('America/Sao_Paulo')` to aggregate:
  - **Day-of-week distribution**: 7 buckets (`Mon`..`Sun` / `Seg`..`Dom`) with video counts and percentage share.
  - **Hour-of-day distribution**: 24 buckets (`00h`..`23h`) with video counts, highlighting peak posting hours.
  - **Estimated weekly upload frequency**: `video_count / max(1, days_span / 7)` across the analyzed recent uploads (flagged as "small sample" when `< 5` videos).
- **Rationale**: Guarantees exact Brasília time (`America/Sao_Paulo`) conversion regardless of channel origin country and handles edge cases like channels with < 5 uploads cleanly.

## 6. Architectural Layering & Test Coverage Strategy

- **Decision**: Implement inside the existing `laravel-app/` (Laravel 13.17, PHP 8.3+, Livewire 4.4, Tailwind CSS 4, Pest 5.4, Larastan 3.9, Pint 1.27) strictly following Constitution Principle I & VI:
  - Thin HTTP Controllers (`app/Http/Controllers/`) for page routing/entry points and Livewire Components (`app/Livewire/`) for reactive dashboard interactions.
  - Services (`app/Services/`) for all domain logic (`YouTubeApiService`, `TranslationService`, `NicheSearchService`, `OpportunityScoringService`, `CompetitorAnalysisService`, `QuotaTrackingService`).
  - Concrete Repositories (`app/Repositories/*Repository.php`) extending `app/Repositories/BaseRepository.php` — **no `Contracts/` directory or interfaces**.
  - Eloquent Models (`app/Models/`) for schema, casts, and relationships only.
  - Pest 5 test suite running against SQLite `:memory:` with `Http::fake()` and `>= 80%` line coverage target on `app/Services/` and `app/Repositories/`.
- **Rationale**: Full compliance with Constitution v1.1.0, leveraging the pre-installed Laravel 13 + Livewire 4 + Pest 5 + Larastan + Pint toolchain in `laravel-app/`.

## 7. Dashboard UI & Minimalist Data Visualizations

- **Decision**: Build a dedicated, auth-free minimalist executive layout (`resources/views/layouts/niche-dashboard.blade.php`) inspired directly by `design/image.png`:
  - Off-white canvas (`#F4F4F4` / `bg-neutral-100`), narrow icon-only left rail (`w-16`), crisp white rounded bento cards (`bg-white rounded-2xl`), solid-black hero Opportunity Score card (`bg-neutral-950 text-white`) with a yellow/gold segmented bar indicator (`#FACC15` / `bg-yellow-400`), and oversized light/regular KPI numerals.
  - Render the minimalist segmented velocity bar, posting-hour bar chart, and radial/arc BR-vs-INTL proportion chart using pure Blade + Tailwind + lightweight inline SVG (zero heavy external JS charting libraries).
- **Rationale**: Matches `design/image.png` pixel-closely, loads instantaneously, works seamlessly with Livewire 4 DOM morphing without JS chart re-initialization bugs, and keeps asset bundle size minimal.
