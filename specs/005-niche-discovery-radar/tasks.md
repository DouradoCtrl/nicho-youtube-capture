# Tasks: Keyword-Free Niche Discovery Radar (Descobrir)

**Input**: Design documents from `/specs/005-niche-discovery-radar/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/ui-and-routes.md`, `quickstart.md`

**Tests**: MANDATORY per Constitution Principle VI (Pest 5 on `:memory:` SQLite with `Http::fake()`).

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Maps task to user story (`[US1]`, `[US2]`, `[US3]`)
- All paths are relative to the repository root (`laravel-app/...`)

---

## Phase 1: Foundational (Migration, Models, Repositories & Channel Creation Date)

**Purpose**: Create the `discovery_runs` schema, add `channels.channel_published_at` and `video_snapshots.discovery_run_id`, build `DiscoveryRunRepository` extending `BaseRepository` (no `Contracts/`), and capture `snippet.publishedAt` at 0 extra quota in `YouTubeApiService`.

- [X] T001 Create migration adding `discovery_runs`, `channels.channel_published_at`, and `video_snapshots.discovery_run_id` in `laravel-app/database/migrations/2026_12_12_000008_create_discovery_runs_and_channel_age.php`
- [X] T002 [P] Create `DiscoveryRun` model in `laravel-app/app/Models/DiscoveryRun.php` and factory in `laravel-app/database/factories/DiscoveryRunFactory.php`; update `laravel-app/app/Models/Channel.php` (`channel_published_at`, `ageInMonths()`, `isNewChannel()`) and `laravel-app/app/Models/VideoSnapshot.php` (`SOURCE_DISCOVERY`, `discovery_run_id`, `discoveryRun()` relation)
- [X] T003 [P] Create concrete `DiscoveryRunRepository` extending `BaseRepository` (`findByParams`, `getRecent`) in `laravel-app/app/Repositories/DiscoveryRunRepository.php` and add `getForDiscoveryRun()` / `deleteForDiscoveryRun()` to `laravel-app/app/Repositories/VideoSnapshotRepository.php`
- [X] T004 [P] Update `YouTubeApiService` to extract `channel_published_at` (`snippet.publishedAt`) in `getChannelsDetails()` / `mapChannelItem()` and accept optional `$order` parameter (`relevance` | `viewCount`) in `searchVideoIds()` in `laravel-app/app/Services/YouTube/YouTubeApiService.php`
- [X] T005 Update `NicheSearchService` and `CompetitorAnalysisService` to persist `channel_published_at` on channel upserts in `laravel-app/app/Services/Niches/NicheSearchService.php` and `laravel-app/app/Services/Competitors/CompetitorAnalysisService.php`
- [X] T006 [P] Add unit tests for `DiscoveryRunRepository`, `Channel::isNewChannel()`, and `YouTubeApiService` `channel_published_at` parsing in `laravel-app/tests/Unit/Repositories/RepositoriesTest.php` and `laravel-app/tests/Unit/Services/YouTubeApiServiceTest.php`

---

## Phase 2: User Story 1 - Keyword-Free Discovery by Market & Content Style (Priority: P1) 🎯 MVP

**Goal**: Deliver the dedicated **Descobrir** (`/discover`) tab with 6 curated viral style presets, market selector (`US` / `BR`), period (`7`, `14`, `30` days), and format (`Longos > 3 min` default, `Shorts ≤ 3 min`, `Todos`), persisting snapshots in SQLite (~102 units on fresh sweep, `0` quota on cached reuse) with manual `↻ Atualizar`.

**Independent Test**: Visit `/discover`, run a preset sweep (`US` + `Explicações & Análises`), verify ~102 quota units used, videos persisted in SQLite, and selecting the same combination again loads with 0 API calls.

### Tests for User Story 1 (Mandatory per Constitution VI)

- [X] T007 [P] [US1] Write unit tests for `NicheDiscoveryService` (6 curated style presets, 102-unit sweep, 3-minute Shorts cutoff, SQLite cache hit with 0 calls, overwrite-in-place refresh, local age/size/outlier filtering, and topic extraction) in `laravel-app/tests/Unit/Services/NicheDiscoveryServiceTest.php`
- [X] T008 [P] [US1] Write Livewire & route feature tests for `/discover` and `NicheDiscovery` in `laravel-app/tests/Feature/NicheDiscoveryTest.php` and `laravel-app/tests/Feature/DashboardRoutesTest.php`

### Implementation for User Story 1

- [X] T009 [US1] Implement `NicheDiscoveryService` (style presets, `discoverOrLoadCached`, `refreshRun`, `getFilteredVideos`, `extractTopicFromTitle`, `getRecentRuns`) in `laravel-app/app/Services/Discovery/NicheDiscoveryService.php`
- [X] T010 [US1] Create thin `DiscoveryController` in `laravel-app/app/Http/Controllers/DiscoveryController.php`, register `GET /discover` (`discover.index`) in `laravel-app/routes/web.php`, add **Descobrir** tab to `laravel-app/resources/views/components/ui/top-nav.blade.php`, and create page view in `laravel-app/resources/views/pages/discover/index.blade.php`
- [X] T011 [US1] Implement `NicheDiscovery` Livewire component in `laravel-app/app/Livewire/Discovery/NicheDiscovery.php` and dashboard view in `laravel-app/resources/views/livewire/discovery/niche-discovery.blade.php`

---

## Phase 3: User Story 2 - Local Channel Age, Size & Outlier Filters + `Canal Novo` Badge (Priority: P2)

**Goal**: Provide zero-quota local filters on `/discover` (channel age `< 6m` / `< 1y`, max subscribers `< 10k` / `< 50k` / `< 100k`, `Apenas Outliers ≥ 2x`, sort by `Maior Ratio` / `Mais Views` / `Canal Mais Novo`, plus one-click `Limpar filtros`) and render the **`Novo · Xm`** badge on video cards in BOTH **Descobrir** and **Explorar Nichos**.

**Independent Test**: Toggle age, subscriber ceiling, and outlier filters on `/discover` and confirm instant filtering with 0 HTTP calls; confirm `< 12m` channels render `Novo · Xm` badge in both `/discover` and `/`.

### Implementation & Tests for User Story 2

- [X] T012 [US2] Add **`Novo · Xm`** badge (when `$channel->isNewChannel()`) to `laravel-app/resources/views/components/features/niches/video-card.blade.php`
- [X] T013 [US2] Wire local age, max subscribers, `Apenas Outliers` toggle badge, sort selector, and `resetLocalFilters()` into `laravel-app/app/Livewire/Discovery/NicheDiscovery.php` and `laravel-app/resources/views/livewire/discovery/niche-discovery.blade.php`
- [X] T014 [P] [US2] Add feature assertions covering local age/size/outlier filtering (`0` HTTP calls), `resetLocalFilters()`, and **`Novo · Xm`** badge rendering in `laravel-app/tests/Feature/NicheDiscoveryTest.php` and `laravel-app/tests/Feature/NicheExplorerTest.php`

---

## Phase 4: User Story 3 - One-Click `Investigar Nicho →` Bridge & Competitor Actions (Priority: P3)

**Goal**: Add a 1-click **Investigar Nicho →** link on discovered video cards that opens **Explorar Nichos** pre-filled with the extracted topic query (without auto-burning quota), plus `☆ Favoritar` (with toast) and `Raio-X →`.

**Independent Test**: Click **Investigar Nicho →** on a discovered video card, confirm `/` loads with `queryPt` or `queryEn` pre-filled and 0 API requests triggered automatically.

### Implementation & Tests for User Story 3

- [X] T015 [US3] Add optional `:investigate-url` prop rendering **Investigar Nicho →** in `laravel-app/resources/views/components/features/niches/video-card.blade.php` and generate investigate URLs in `laravel-app/resources/views/livewire/discovery/niche-discovery.blade.php`
- [X] T016 [US3] Accept optional `?qPt=...&qEn=...` query params in `laravel-app/app/Http/Controllers/DashboardController.php`, forward them in `laravel-app/resources/views/pages/dashboard.blade.php`, and pre-fill `queryPt` / `queryEn` in `laravel-app/app/Livewire/Niches/NicheExplorer.php` without auto-fetching
- [X] T017 [P] [US3] Add feature test verifying `?qPt=&qEn=` pre-fill in `NicheExplorer` with 0 HTTP calls in `laravel-app/tests/Feature/NicheExplorerTest.php`

---

## Phase 5: Polish & Quality Gates

- [X] T018 Run `php artisan migrate --force` and `npm run build` in `laravel-app/`
- [X] T019 Run `vendor/bin/phpstan analyse --memory-limit=512M`, `vendor/bin/pint --test`, and `php artisan test` in `laravel-app/` and confirm 100% pass rate

---

## Dependencies & Execution Order

- **Phase 1 (`T001`–`T006`)**: Blocks Phases 2–4.
- **Phase 2 (US1 — `T007`–`T011`)**: Core `/discover` screen and `NicheDiscoveryService`.
- **Phase 3 (US2 — `T012`–`T014`)** and **Phase 4 (US3 — `T015`–`T017`)**: Build directly on Phase 2 and can be verified sequentially cleanly.
- **Phase 5 (`T018`–`T019`)**: Final migration, asset build, and full quality gates.
