# Tasks: Competitor Similar Channels & Market Ranking

**Input**: Design documents from `/specs/004-competitor-similar-ranking/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/ui-and-routes.md`, `quickstart.md`

**Tests**: MANDATORY per Constitution Principle VI (Pest 5 on `:memory:` SQLite with `Http::fake()`).

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Maps task to user story (`[US1]`, `[US2]`)
- All paths are relative to the repository root (`laravel-app/...`)

---

## Phase 1: Foundational (Migration, Models, Repository & YouTube API)

**Purpose**: Create the SQLite tables, Eloquent models/factories, concrete `CompetitorRankingRepository` extending `BaseRepository` (no `Contracts/`), and `YouTubeApiService::searchSimilarChannelIds`.

- [X] T001 Create migration for `competitor_rankings` and `competitor_ranking_entries` tables in `laravel-app/database/migrations/2026_12_12_000007_create_competitor_rankings_tables.php`
- [X] T002 [P] Create `CompetitorRanking` and `CompetitorRankingEntry` models in `laravel-app/app/Models/CompetitorRanking.php` and `laravel-app/app/Models/CompetitorRankingEntry.php`, add `rankings()` relation to `laravel-app/app/Models/Channel.php`, and create factories in `laravel-app/database/factories/CompetitorRankingFactory.php` and `laravel-app/database/factories/CompetitorRankingEntryFactory.php`
- [X] T003 [P] Create concrete `CompetitorRankingRepository` extending `BaseRepository` (`findForChannelAndMarket`, `getAllForChannel`, `upsertForChannelAndMarket`, `replaceEntries`, `deleteForChannel`) in `laravel-app/app/Repositories/CompetitorRankingRepository.php`
- [X] T004 [P] Add `searchSimilarChannelIds(string $query, ?string $regionCode = null, ?string $relevanceLanguage = null, int $maxResults = 15)` to `laravel-app/app/Services/YouTube/YouTubeApiService.php`
- [X] T005 Update `CompetitorAnalysisService::removeFromFavorites()` to clear stored rankings via `CompetitorRankingRepository::deleteForChannel()` in `laravel-app/app/Services/Competitors/CompetitorAnalysisService.php`
- [X] T006 [P] Add unit tests for `CompetitorRankingRepository` in `laravel-app/tests/Unit/Repositories/RepositoriesTest.php` and for `YouTubeApiService::searchSimilarChannelIds` in `laravel-app/tests/Unit/Services/YouTubeApiServiceTest.php`

---

## Phase 2: User Story 1 - On-Demand Similar Channels Ranking Modal from `/competitors` (Priority: P1) 🎯 MVP

**Goal**: Add **Ranking de Similares** to the `•••` menu on competitor cards, opening a wide blurred-backdrop modal with on-demand `Global | US | BR` tabs persisted in SQLite, editable auto-suggested topic query, local sorting (`Média de Views/Vídeo`, `Inscritos`, `Potencial`), base channel highlighted as **Este canal**, `+ Salvar` (inheriting niches with `Já salvo` badge), `↻ Atualizar`, and direct Raio-X link.

**Independent Test**: Click `••• → Ranking de Similares` on `/competitors`, consult a single tab (~101 units), verify base channel highlighted, reorder locally (0 units), reopen modal (0 units), save a discovered channel with inherited niches, and verify cleanup on unfavorite.

### Tests for User Story 1 (Mandatory per Constitution VI)

- [X] T007 [P] [US1] Write unit tests for `CompetitorRankingService` (query suggestion from niche/videos/title, on-demand market fetch with base channel guaranteed, zero-safe `avg_views_per_video` & `potential_ratio`, local sorting, saving discovered channel inheriting niches, and rank summary) in `laravel-app/tests/Unit/Services/CompetitorRankingServiceTest.php`
- [X] T008 [P] [US1] Write Livewire feature tests for `SimilarRankingModal` (open with 0 calls, consult single tab, switch tabs, local sort with 0 calls, manual refresh overwrite, save channel with inherited niches + toast, quota error handling) in `laravel-app/tests/Feature/SimilarRankingModalTest.php`

### Implementation for User Story 1

- [X] T009 [US1] Implement `CompetitorRankingService` (`suggestQueryForChannel`, `fetchAndStoreRanking`, `getSortedEntries`, `getChannelRankSummary`, `saveRankedChannel`, `ensureLocalChannelForXray`) in `laravel-app/app/Services/Competitors/CompetitorRankingService.php`
- [X] T010 [P] [US1] Add `maxWidth` prop to `<x-ui.modal>` in `laravel-app/resources/views/components/ui/modal.blade.php`
- [X] T011 [US1] Implement shared `SimilarRankingModal` Livewire component in `laravel-app/app/Livewire/Competitors/SimilarRankingModal.php` and wide modal view in `laravel-app/resources/views/livewire/competitors/similar-ranking-modal.blade.php`
- [X] T012 [US1] Add **Ranking de Similares** option to `•••` menu in `laravel-app/resources/views/components/features/competitors/channel-card.blade.php`, mount `<livewire:competitors.similar-ranking-modal />` in `laravel-app/resources/views/livewire/competitors/favorite-competitors.blade.php`, and listen for `competitor-saved` in `laravel-app/app/Livewire/Competitors/FavoriteCompetitors.php`

---

## Phase 3: User Story 2 - Posição no Ranking Highlight Card on Raio-X (`/competitors/{channel}`) (Priority: P2)

**Goal**: Add a right-column **Posição no Ranking** card to `/competitors/{channel}` that never auto-fetches on load, emphasizes the competitor's exact `#N de M` standing with a Lendora-style `<x-ui.rank-position-bar>` and consulted market pills (`Global`/`US`/`BR`) when stored in SQLite, and opens the shared `SimilarRankingModal` on **Consultar Ranking** / **Ver ranking completo**.

**Independent Test**: Open `/competitors/{channel}` with no ranking (0 HTTP calls, shows **Consultar Ranking**), then open with a stored ranking (0 HTTP calls, emphasizes `#N de M` + position bar + consulted market summary + **Ver ranking completo**).

### Tests for User Story 2 (Mandatory per Constitution VI)

- [X] T013 [P] [US2] Add Livewire feature tests in `laravel-app/tests/Feature/CompetitorXrayTest.php` verifying 0 auto-fetch on empty ranking, prominent `#N de M` rank card rendering from SQLite cache, and live refresh on `ranking-updated` event

### Implementation for User Story 2

- [X] T014 [P] [US2] Create reusable `<x-ui.rank-position-bar>` primitive (Lendora *Your Rank* horizontal indicator for Light & Deep Dark) in `laravel-app/resources/views/components/ui/rank-position-bar.blade.php`
- [X] T015 [US2] Inject `CompetitorRankingService` into `CompetitorXray::render()`, listen to `#[On('ranking-updated')]`, and pass `rankSummary` to the view in `laravel-app/app/Livewire/Competitors/CompetitorXray.php`
- [X] T016 [US2] Add the **Posição no Ranking** right-column card (empty state + `#N de M` highlight with `<x-ui.rank-position-bar>` and consulted market pills) and mount `<livewire:competitors.similar-ranking-modal />` in `laravel-app/resources/views/livewire/competitors/competitor-xray.blade.php`

---

## Phase 4: Polish & Quality Gates

- [X] T017 Run `php artisan migrate --force` and `npm run build` in `laravel-app/`
- [X] T018 Run `vendor/bin/phpstan analyse --memory-limit=512M`, `vendor/bin/pint --test`, and `php artisan test` in `laravel-app/` and confirm 100% pass rate

---

## Dependencies & Execution Order

- **Phase 1 (`T001`–`T006`)**: Blocks Phases 2 and 3; `T002`, `T003`, `T004`, and `T006` can run in parallel after `T001`.
- **Phase 2 (US1 — `T007`–`T012`)**: Delivers the full ranking engine and shared `SimilarRankingModal`.
- **Phase 3 (US2 — `T013`–`T016`)**: Depends on `CompetitorRankingService` (`T009`) and `SimilarRankingModal` (`T011`); `<x-ui.rank-position-bar>` (`T014`) can be built in parallel.
- **Phase 4 (`T017`–`T018`)**: Final migration, asset build, and full quality gates.
