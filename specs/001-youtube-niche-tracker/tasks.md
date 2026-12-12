# Tasks: YouTube Niche Tracker & Opportunity Analyzer

**Input**: Design documents from `/specs/001-youtube-niche-tracker/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/ui-and-routes.md`, `quickstart.md`

**Tests**: MANDATORY per Constitution Principle VI (Automated Test Coverage — Pest 5 on `:memory:` SQLite with `Http::fake()`, targeting ≥ 80% line coverage on `app/Services/` and `app/Repositories/`).

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each increment inside `laravel-app/`.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Maps task to user story (`[US1]`, `[US2]`, `[US3]`, `[US4]`, `[US5]`)
- All paths are relative to the repository root (`laravel-app/...`)

---

## Phase 1: Setup (Shared Configuration)

**Purpose**: Configure YouTube API credentials, custom exception hierarchy, and Pest test environment in `laravel-app/`.

- [X] T001 Configure `services.youtube` (`api_key`, `daily_quota_limit`) in `laravel-app/config/services.php` and add `YOUTUBE_API_KEY` and `YOUTUBE_DAILY_QUOTA_LIMIT=10000` entries to `laravel-app/.env.example` and `laravel-app/.env`
- [X] T002 [P] Create custom YouTube exception classes in `laravel-app/app/Exceptions/YouTubeApiException.php`, `laravel-app/app/Exceptions/YouTubeConfigurationException.php`, and `laravel-app/app/Exceptions/YouTubeQuotaExceededException.php`
- [X] T003 [P] Verify SQLite `:memory:` test database and `RefreshDatabase` setup in `laravel-app/phpunit.xml` and `laravel-app/tests/Pest.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Create the SQLite schema, Eloquent models/factories, `BaseRepository` and concrete repositories (no `Contracts/`), core YouTube/quota services, and their unit tests.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

### Database Migrations

- [X] T004 [P] Create `niches` table migration with composite unique index `(query_pt, query_en, period_days, video_format)` in `laravel-app/database/migrations/2026_12_12_000001_create_niches_table.php`
- [X] T005 [P] Create `channels` table migration in `laravel-app/database/migrations/2026_12_12_000002_create_channels_table.php`
- [X] T006 [P] Create `video_snapshots` table migration with composite indexes `(niche_id, market, is_outlier)` and `(channel_id, source, published_at)` in `laravel-app/database/migrations/2026_12_12_000003_create_video_snapshots_table.php`
- [X] T007 [P] Create `niche_channels` pivot table migration in `laravel-app/database/migrations/2026_12_12_000004_create_niche_channels_table.php`
- [X] T008 [P] Create `translation_caches` table migration in `laravel-app/database/migrations/2026_12_12_000005_create_translation_caches_table.php`
- [X] T009 [P] Create `daily_quota_usages` table migration in `laravel-app/database/migrations/2026_12_12_000006_create_daily_quota_usages_table.php`

### Eloquent Models & Factories

- [X] T010 [P] Create `Niche` model with casts and relationships in `laravel-app/app/Models/Niche.php` and factory in `laravel-app/database/factories/NicheFactory.php`
- [X] T011 [P] Create `Channel` model with casts and relationships in `laravel-app/app/Models/Channel.php` and factory in `laravel-app/database/factories/ChannelFactory.php`
- [X] T012 [P] Create `VideoSnapshot` model with UTC `published_at` cast and relationships in `laravel-app/app/Models/VideoSnapshot.php` and factory in `laravel-app/database/factories/VideoSnapshotFactory.php`
- [X] T013 [P] Create `TranslationCache` model in `laravel-app/app/Models/TranslationCache.php` and factory in `laravel-app/database/factories/TranslationCacheFactory.php`
- [X] T014 [P] Create `DailyQuotaUsage` model in `laravel-app/app/Models/DailyQuotaUsage.php` and factory in `laravel-app/database/factories/DailyQuotaUsageFactory.php`

### Repositories (`BaseRepository` + Concrete Repositories, No Contracts)

- [X] T015 Create abstract `BaseRepository` with shared CRUD/query helpers (`find`, `findOrFail`, `all`, `create`, `update`, `delete`, `firstWhere`, `updateOrCreate`) in `laravel-app/app/Repositories/BaseRepository.php`
- [X] T016 [P] Create concrete `NicheRepository` extending `BaseRepository` in `laravel-app/app/Repositories/NicheRepository.php`
- [X] T017 [P] Create concrete `ChannelRepository` extending `BaseRepository` in `laravel-app/app/Repositories/ChannelRepository.php`
- [X] T018 [P] Create concrete `VideoSnapshotRepository` extending `BaseRepository` in `laravel-app/app/Repositories/VideoSnapshotRepository.php`
- [X] T019 [P] Create concrete `TranslationCacheRepository` extending `BaseRepository` in `laravel-app/app/Repositories/TranslationCacheRepository.php`
- [X] T020 [P] Create concrete `DailyQuotaUsageRepository` extending `BaseRepository` in `laravel-app/app/Repositories/DailyQuotaUsageRepository.php`

### Core Infrastructure Services

- [X] T021 Implement `QuotaTrackingService` (record search/detail units, get today's usage in `America/Sao_Paulo`) in `laravel-app/app/Services/QuotaTrackingService.php`
- [X] T022 Implement `YouTubeApiService` (`searchVideos`, `getVideosDetails` with ISO 8601 duration parser, `getChannelsDetails`, `getPlaylistItems`, quota recording & exception handling) in `laravel-app/app/Services/YouTubeApiService.php`

### Foundational Automated Tests (Constitution VI)

- [X] T023 [P] Write unit tests for `BaseRepository` and concrete repositories against `:memory:` SQLite in `laravel-app/tests/Unit/Repositories/BaseRepositoryTest.php`, `laravel-app/tests/Unit/Repositories/NicheRepositoryTest.php`, `laravel-app/tests/Unit/Repositories/ChannelRepositoryTest.php`, `laravel-app/tests/Unit/Repositories/VideoSnapshotRepositoryTest.php`, `laravel-app/tests/Unit/Repositories/TranslationCacheRepositoryTest.php`, and `laravel-app/tests/Unit/Repositories/DailyQuotaUsageRepositoryTest.php`
- [X] T024 [P] Write unit tests for `QuotaTrackingService` in `laravel-app/tests/Unit/Services/QuotaTrackingServiceTest.php`
- [X] T025 [P] Write unit tests for `YouTubeApiService` using `Http::fake()` (batched video/channel lookups, ISO 8601 duration parsing, missing key, 403 quotaExceeded, 5xx errors) in `laravel-app/tests/Unit/Services/YouTubeApiServiceTest.php`

**Checkpoint**: Run `php artisan migrate` and `php artisan test` in `laravel-app/` — all foundational migrations, repositories, and core services pass.

---

## Phase 3: User Story 1 - Niche Search & Brazil vs. International Comparison (Priority: P1) 🎯 MVP

**Goal**: Allow the creator to search a Portuguese niche keyword with period (`7|30|90` days) and format filter (`long` > 60s default, `shorts` ≤ 60s, `all`), auto-translate PT-BR → EN with editable override, compare BR vs. INTL videos with thumbnails/avatars, cache aggressively in SQLite, support overwrite-in-place manual refresh, and show the live daily quota meter.

**Independent Test**: Enter "resumo de manhwa" on `/`, verify auto-translated editable EN term, side-by-side BR and INTL results with thumbnails and channel avatars, zero extra API calls when re-opening/filtering cached results, custom EN query override, manual Refresh overwrite, and QuotaMeter increment.

### Tests for User Story 1 (Mandatory per Constitution VI)

- [X] T026 [P] [US1] Write unit tests for `TranslationService` (MyMemory `Http::fake()`, SQLite cache hit, timeout/failure graceful fallback) in `laravel-app/tests/Unit/Services/TranslationServiceTest.php`
- [X] T027 [P] [US1] Write unit tests for `NicheSearchService` (fresh BR+INTL search, format filtering `long`/`shorts`/`all`, cache hit without API calls, manual refresh overwrite in-place, custom EN override, empty market handling) in `laravel-app/tests/Unit/Services/NicheSearchServiceTest.php`
- [X] T028 [P] [US1] Write Livewire feature tests for `NicheExplorer` and `QuotaMeter` in `laravel-app/tests/Feature/NicheExplorerTest.php` and `laravel-app/tests/Feature/QuotaMeterTest.php`

### Implementation for User Story 1

- [X] T029 [P] [US1] Implement `TranslationService` (MyMemory HTTP API + `TranslationCacheRepository` + graceful fallback) in `laravel-app/app/Services/TranslationService.php`
- [X] T030 [US1] Implement `NicheSearchService` (orchestrating `YouTubeApiService`, `TranslationService`, `NicheRepository`, `ChannelRepository`, `VideoSnapshotRepository`, format classification, cache reuse, and overwrite-in-place refresh) in `laravel-app/app/Services/NicheSearchService.php`
- [X] T031 [P] [US1] Create base minimalist dashboard layout shell (`layouts/niche-dashboard.blade.php`) with icon-only left sidebar and top bar slot in `laravel-app/resources/views/layouts/niche-dashboard.blade.php`
- [X] T032 [P] [US1] Implement `QuotaMeter` Livewire component in `laravel-app/app/Livewire/QuotaMeter.php` and view in `laravel-app/resources/views/livewire/quota-meter.blade.php`
- [X] T033 [US1] Implement `NicheExplorer` Livewire component (search, editable EN query, period & format filters, BR/INTL market filter, manual refresh, graceful error/warning banners, `quota-updated` event) in `laravel-app/app/Livewire/NicheExplorer.php` and view in `laravel-app/resources/views/livewire/niche-explorer.blade.php`
- [X] T034 [US1] Create thin `DashboardController` in `laravel-app/app/Http/Controllers/DashboardController.php`, page view in `laravel-app/resources/views/pages/dashboard.blade.php`, and wire auth-free `/` route in `laravel-app/routes/web.php`

**Checkpoint**: User Story 1 is independently functional and testable (`php artisan test` green).

---

## Phase 4: User Story 2 - Opportunity & Outlier Discovery (Priority: P2)

**Goal**: Compute views-to-subscribers ratios (handling 0/hidden subscribers safely as `N/A`), flag outliers (`>= 2.0x`), calculate the composite **Opportunity Score (0–100%)** (60% outlier rate + 40% International-vs-Brazil demand gap), display it on the signature black hero card with yellow accent bar, and enable zero-quota local filtering/sorting by outliers.

**Independent Test**: On any completed niche search, verify accurate ratio badges, `N/A` safety for 0/hidden subscribers, "Outliers only" toggle and sorting (`ratio`, `views`, `recent`) with 0 API calls, and accurate Opportunity Score + sub-metrics on the black hero card.

### Tests for User Story 2 (Mandatory per Constitution VI)

- [X] T035 [P] [US2] Write unit tests for `OpportunityScoringService` (ratio calculation, zero/hidden subscriber `N/A` safety, `>= 2.0x` outlier threshold, 60/40 Opportunity Score formula including zero-BR gap = 100% and zero-INTL gap = 0%) in `laravel-app/tests/Unit/Services/OpportunityScoringServiceTest.php`
- [X] T036 [P] [US2] Add Livewire feature tests for outlier filtering, local sorting (`ratio`/`views`/`recent`), and Opportunity Score hero card display in `laravel-app/tests/Feature/NicheExplorerTest.php`

### Implementation for User Story 2

- [X] T037 [US2] Implement `OpportunityScoringService` in `laravel-app/app/Services/OpportunityScoringService.php`
- [X] T038 [US2] Integrate `OpportunityScoringService` into `NicheSearchService` to persist per-video ratios/outlier flags and niche-level `opportunity_score`, `outlier_rate`, `market_gap_score`, and `avg_multiplier` in `laravel-app/app/Services/NicheSearchService.php`
- [X] T039 [US2] Add solid-black Opportunity Score hero card (with yellow segmented velocity bar and Outlier Rate + Market Gap sub-metrics), Outlier badges, "Outliers only" toggle, and local sort controls to `laravel-app/app/Livewire/NicheExplorer.php` and `laravel-app/resources/views/livewire/niche-explorer.blade.php`

**Checkpoint**: User Stories 1 and 2 work together seamlessly and pass all Pest tests.

---

## Phase 5: User Story 3 - Competitor X-Ray & Posting Schedule Analysis (Priority: P3)

**Goal**: Inspect any competitor channel via 1-unit `playlistItems.list` + 1-unit `videos.list`, cache results locally, convert UTC timestamps to Brasília time (`America/Sao_Paulo`), compute weekly upload frequency (with small-sample notice when `< 5` videos), and visualize day-of-week and 24-hour posting distributions plus top-performing videos.

**Independent Test**: Open `/competitors/{channel}` from any search result, verify KPIs, weekly frequency, BRT day/hour posting charts with peak hour highlighted, top videos with thumbnails, zero external calls on reload, and overwrite-in-place manual Refresh.

### Tests for User Story 3 (Mandatory per Constitution VI)

- [X] T040 [P] [US3] Write unit tests for `CompetitorAnalysisService` (UTC → `America/Sao_Paulo` day-of-week & hour-of-day bucketing, weekly upload frequency, `< 5` small-sample flag, cached load with 0 API calls, overwrite-in-place Refresh) in `laravel-app/tests/Unit/Services/CompetitorAnalysisServiceTest.php`
- [X] T041 [P] [US3] Write Livewire feature tests for `CompetitorXray` (initial fetch, cached reload, manual refresh, favorite toggle, notes save, graceful quota/API error) in `laravel-app/tests/Feature/CompetitorXrayTest.php`

### Implementation for User Story 3

- [X] T042 [US3] Implement `CompetitorAnalysisService` (`getOrFetchXray`, BRT day/hour distribution builder, weekly upload frequency calculator, top videos ranking) in `laravel-app/app/Services/CompetitorAnalysisService.php`
- [X] T043 [US3] Implement `CompetitorXray` Livewire component in `laravel-app/app/Livewire/CompetitorXray.php` and view with minimalist inline SVG day-of-week and 24h BRT posting charts in `laravel-app/resources/views/livewire/competitor-xray.blade.php`
- [X] T044 [US3] Create thin `CompetitorController` (`show` action) in `laravel-app/app/Http/Controllers/CompetitorController.php`, page view in `laravel-app/resources/views/pages/competitors/show.blade.php`, and register `/competitors/{channel}` route in `laravel-app/routes/web.php`

**Checkpoint**: User Story 3 is independently functional and verified with accurate BRT timezone tests.

---

## Phase 6: User Story 4 - Saved Niches & Favorite Competitors Workspace (Priority: P4)

**Goal**: Enable saving/removing niches and favoriting/linking competitor channels into a persistent local workspace (`/niches`, `/niches/{niche}`, `/competitors`) so all saved research loads instantaneously from SQLite without consuming API quota.

**Independent Test**: Save a niche and favorite two competitors, visit `/niches` and `/competitors`, add notes, filter competitors by saved niche, reopen a saved niche at `/niches/{niche}` with 0 API calls, and delete/unfavorite an item.

### Tests for User Story 4 (Mandatory per Constitution VI)

- [X] T045 [P] [US4] Write feature tests for `SavedNiches`, `FavoriteCompetitors`, and all auth-free dashboard routes in `laravel-app/tests/Feature/SavedNichesTest.php`, `laravel-app/tests/Feature/FavoriteCompetitorsTest.php`, and `laravel-app/tests/Feature/DashboardRoutesTest.php`

### Implementation for User Story 4

- [X] T046 [P] [US4] Implement `SavedNiches` Livewire component (list, open, update notes, refresh, delete) in `laravel-app/app/Livewire/SavedNiches.php` and view in `laravel-app/resources/views/livewire/saved-niches.blade.php`
- [X] T047 [P] [US4] Implement `FavoriteCompetitors` Livewire component (list, filter by saved niche, unfavorite, link to X-Ray) in `laravel-app/app/Livewire/FavoriteCompetitors.php` and view in `laravel-app/resources/views/livewire/favorite-competitors.blade.php`
- [X] T048 [US4] Create thin `NicheController` (`index`, `show`) in `laravel-app/app/Http/Controllers/NicheController.php`, add `index` action to `laravel-app/app/Http/Controllers/CompetitorController.php`, create page views in `laravel-app/resources/views/pages/niches/index.blade.php` and `laravel-app/resources/views/pages/competitors/index.blade.php`, and register `/niches`, `/niches/{niche}`, and `/competitors` routes in `laravel-app/routes/web.php`
- [X] T049 [US4] Wire "Save Niche" and "Favorite Competitor" actions (with `niche_channels` association) in `laravel-app/app/Livewire/NicheExplorer.php` and `laravel-app/app/Livewire/CompetitorXray.php`

**Checkpoint**: Full workspace persistence works end-to-end with zero redundant API calls.

---

## Phase 7: User Story 5 - Minimalist Executive Dashboard Experience (Priority: P5)

**Goal**: Ensure every screen faithfully embodies the visual hierarchy, palette, bento composition, minimalist SVG charts, and empty/error states inspired by `design/image.png`.

**Independent Test**: Render all primary routes (`/`, `/niches`, `/competitors`, `/competitors/{channel}`) in empty, populated, and missing-key/quota-exceeded states; verify quick-start niche pills (`anime`, `mangá`, `manhwa`, `música`), icon-only left rail, crisp white bento cards, solid-black Opportunity Score card with yellow accents, and minimalist BR-vs-INTL arc visualization.

### Tests for User Story 5 (Mandatory per Constitution VI)

- [X] T050 [P] [US5] Add feature tests verifying first-run empty state with quick-start niche buttons (`anime`, `mangá`, `manhwa`, `música`), missing `YOUTUBE_API_KEY` setup alert, and quota-exhausted cached browsing in `laravel-app/tests/Feature/NicheExplorerTest.php` and `laravel-app/tests/Feature/DashboardRoutesTest.php`

### Implementation for User Story 5

- [X] T051 [US5] Polish `laravel-app/resources/views/layouts/niche-dashboard.blade.php` and `laravel-app/resources/views/livewire/niche-explorer.blade.php` to match `design/image.png` (off-white `#F4F4F4` canvas, narrow icon-only left sidebar with active black pill, oversized KPI numerals, crisp white bento cards, solid-black Opportunity Score card with yellow segmented bar, inline SVG BR-vs-INTL arc/proportion chart, and one-click empty-state niche starters)
- [X] T052 [P] [US5] Polish `laravel-app/resources/views/livewire/competitor-xray.blade.php`, `laravel-app/resources/views/livewire/saved-niches.blade.php`, and `laravel-app/resources/views/livewire/favorite-competitors.blade.php` for consistent bento styling, yellow peak-hour highlights, and clean empty/loading states

**Checkpoint**: Visual design across all views matches `design/image.png` and passes all feature tests.

---

## Phase 8: Polish & Cross-Cutting Quality Gates

**Purpose**: Verify code formatting, static analysis, full test suite, coverage target, frontend asset build, and quickstart validation.

- [X] T053 [P] Run Laravel Pint formatting (`composer lint` / `composer lint:check`) in `laravel-app/` and fix any style violations
- [X] T054 [P] Run Larastan static analysis (`composer types:check`) in `laravel-app/` and resolve all type issues
- [X] T055 Run full Pest test suite (`php artisan test`) and verify ≥ 80% line coverage on `app/Services/` and `app/Repositories/` (`php artisan test --coverage` if PCOV/Xdebug is enabled) in `laravel-app/`
- [X] T056 Build production frontend assets (`npm run build`) in `laravel-app/` and verify all scenarios in `specs/001-youtube-niche-tracker/quickstart.md`

---

## Phase 9: Dark Mode Support (Addendum)

**Goal**: Provide a FOUC-free Dark Mode theme with persistent Sun/Moon toggle (`<x-ui.theme-toggle />`) and Lendora Dark palette tokens (`#141618` canvas, `#1C1F22` cards, `#FFE171` active yellow accents, `#FF7162` coral accents) across the `<x-ui.*>` component library and Livewire views.

**Independent Test**: Load `/`, `/niches`, `/competitors`, and `/competitors/{channel}`; verify the `<x-ui.theme-toggle />` button and FOUC-free `<head>` script render on every route, clicking the toggle switches `<html class="dark">` and persists across page reloads via `localStorage`, and all quality gates stay green.

- [X] T057 [P] [US5] Add feature tests verifying theme toggle button and FOUC-free dark initialization script on all dashboard routes in `laravel-app/tests/Feature/DashboardRoutesTest.php`
- [X] T058 [P] [US5] Create reusable `<x-ui.theme-toggle />` Alpine.js Blade component in `laravel-app/resources/views/components/ui/theme-toggle.blade.php`
- [X] T059 [US5] Add zero-FOUC `<head>` theme initialization script and dark canvas classes (`dark:bg-[#141618] dark:text-[#F5F6F8]`) in `laravel-app/resources/views/components/layouts/niche-dashboard.blade.php`
- [X] T060 [P] [US5] Add Lendora Dark tokens (`dark:*`) to `<x-ui.*>` primitives (`top-nav`, `bento-card`, `hero-metric-card`, `velocity-bar`, `kpi-stat`, `bar-chart`, `arc-chart`, `badge`, `alert`, `empty-state`) in `laravel-app/resources/views/components/ui/` and mount `<x-ui.theme-toggle />` in `laravel-app/resources/views/components/ui/top-nav.blade.php`
- [X] T061 [P] [US5] Add Lendora Dark tokens (`dark:*`) to feature composite components in `laravel-app/resources/views/components/features/niches/video-card.blade.php` and `laravel-app/resources/views/components/features/competitors/channel-card.blade.php`
- [X] T062 [P] [US5] Add Lendora Dark tokens (`dark:*`) to Livewire views in `laravel-app/resources/views/livewire/shared/quota-meter.blade.php`, `laravel-app/resources/views/livewire/niches/niche-explorer.blade.php`, `laravel-app/resources/views/livewire/niches/saved-niches.blade.php`, `laravel-app/resources/views/livewire/competitors/competitor-xray.blade.php`, and `laravel-app/resources/views/livewire/competitors/favorite-competitors.blade.php`
- [X] T063 Run `npm run build`, `php artisan test`, `vendor/bin/pint --test`, and `vendor/bin/phpstan analyse --memory-limit=512M` in `laravel-app/` to verify zero regressions
- [X] T064 [US5] Refine Dark Mode to flat near-pure-black canvas (`#08090A`), deep-dark cards (`#111214`) keeping subtle borders (`dark:border-[#1E2024]`), and `#FFE171`/`#FF7162` accents focused on KPIs across `laravel-app/resources/views/components/layouts/niche-dashboard.blade.php`, `laravel-app/resources/views/components/ui/`, `laravel-app/resources/views/components/features/`, and `laravel-app/resources/views/livewire/`, then run `npm run build` and quality gates

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: Starts immediately.
- **Phase 2 (Foundational)**: Depends on Phase 1 — BLOCKS all user stories (US1–US5).
- **Phase 3 (US1 — P1 🎯 MVP)**: Depends on Phase 2.
- **Phase 4 (US2 — P2)**: Depends on Phase 3 (integrates Opportunity Score into `NicheSearchService` and `NicheExplorer`).
- **Phase 5 (US3 — P3)**: Depends on Phase 2 (can be implemented in parallel with US2).
- **Phase 6 (US4 — P4)**: Depends on Phase 3 and Phase 5 (links saved niches and favorite competitors from Explorer and X-Ray).
- **Phase 7 (US5 — P5)**: Depends on Phases 3–6 (final visual polish across all screens).
- **Phase 8 (Polish & Quality Gates)**: Depends on all desired phases being complete.

### Parallel Opportunities

- **Phase 2**: All 6 migrations (`T004`–`T009`), all 5 models/factories (`T010`–`T014`), all 5 concrete repositories (`T016`–`T020`), and all foundational test suites (`T023`–`T025`) can be executed in parallel.
- **User Stories**: After Phase 3 (MVP), **US2 (Opportunity & Outliers)** and **US3 (Competitor X-Ray)** can proceed in parallel.
- **Phase 8**: Pint (`T053`) and Larastan (`T054`) can run in parallel before final test & build validation (`T055`, `T056`).

## Implementation Strategy

### MVP First (Phase 1 + Phase 2 + Phase 3)
1. Complete Setup (Phase 1) and Foundational layer (Phase 2).
2. Deliver **User Story 1 (P1)** — functional Niche Search with BR vs. INTL comparison, auto-translation, SQLite caching, and QuotaMeter.
3. Incrementally add **US2** (Opportunity Score & Outliers), **US3** (Competitor X-Ray & BRT Schedules), **US4** (Saved Workspace), and **US5** (Visual Polish per `design/image.png`), verifying `php artisan test` at every checkpoint.
