# Tasks: Competitor Channel Search & Niche Category Management

**Input**: Design documents from `/specs/002-competitor-search-management/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/ui-and-routes.md`, `quickstart.md`

**Tests**: MANDATORY per Constitution Principle VI (Pest 5 on `:memory:` SQLite with `Http::fake()`).

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Maps task to user story (`[US1]`, `[US2]`)
- All paths are relative to the repository root (`laravel-app/...`)

---

## Phase 1: Foundational (Repository & YouTube API Extensions)

**Purpose**: Add channel lookup endpoints (`forHandle`, `search?type=channel`) and niche-sync repository methods needed by US1 and US2.

- [X] T001 [P] Add `syncNiches(Channel $channel, array $nicheIds)` and `getFavoriteYouTubeIds()` methods to `laravel-app/app/Repositories/ChannelRepository.php`
- [X] T002 [P] Add `getChannelByHandle(string $handle)` (1 unit) and `searchChannelIds(string $query, int $maxResults = 6)` (100 units) methods to `laravel-app/app/Services/YouTube/YouTubeApiService.php`
- [X] T003 [P] Add unit tests for `ChannelRepository::syncNiches` / `getFavoriteYouTubeIds` in `laravel-app/tests/Unit/Repositories/RepositoriesTest.php` and for `YouTubeApiService::getChannelByHandle` / `searchChannelIds` in `laravel-app/tests/Unit/Services/YouTubeApiServiceTest.php`

---

## Phase 2: User Story 1 - Search & Save a Specific Competitor Channel (Priority: P1) 🎯 MVP

**Goal**: Allow users to search a YouTube channel directly on `/competitors` by `@handle`, handle without `@`, YouTube URL (`/channel/UC...` or `/@handle/...`), channel ID, or free-text name, preview its avatar/stats, optionally select saved niche tag(s), and save it as a Favorite Competitor without duplicates.

**Independent Test**: Search `@einerd`, `einerd`, a YouTube URL, and a free-text channel name on `/competitors`; verify 1-unit direct lookup for handles/URLs/IDs, fallback to text search when needed, duplicate protection ("Já salvo"), and saving with optional niche tags.

### Tests for User Story 1 (Mandatory per Constitution VI)

- [X] T004 [P] [US1] Add unit tests for `CompetitorAnalysisService::searchChannels` (URL parsing, `@handle`, spaceless handle 1-unit first + fallback, `UC...` ID, free-text search) and `saveSearchedChannel` in `laravel-app/tests/Unit/Services/CompetitorAnalysisServiceTest.php`
- [X] T005 [P] [US1] Add Livewire feature tests for searching and saving a specific competitor channel (including already-saved indicator and optional niche assignment) in `laravel-app/tests/Feature/FavoriteCompetitorsTest.php`

### Implementation for User Story 1

- [X] T006 [US1] Implement `searchChannels(string $input)` and `saveSearchedChannel(array $channelData, array $nicheIds = [])` in `laravel-app/app/Services/Competitors/CompetitorAnalysisService.php`
- [X] T007 [US1] Add channel search state/actions (`searchChannels`, `saveSearchedChannel`, `clearSearch`) to `laravel-app/app/Livewire/Competitors/FavoriteCompetitors.php` and add the search bar + results preview panel to `laravel-app/resources/views/livewire/competitors/favorite-competitors.blade.php`

---

## Phase 3: User Story 2 - Competitor Card Menu (`•••`) & Niche Reassignment Modal (Priority: P2)

**Goal**: Replace the inline "Remover" button on each competitor card with a clean three-dot (`•••`) dropdown menu (`<x-ui.dropdown>`) containing **Editar nichos** and **Remover dos favoritos**, where **Editar nichos** opens a reusable `<x-ui.modal>` to transfer/manage niche tags and notes locally with 0 API quota.

**Independent Test**: Click `•••` on a competitor card, open **Editar nichos**, move the competitor from Niche A to Niche B (or unassign all niches), save with 0 API calls, and verify updated tags and filter tabs in both Light and Deep Dark modes.

### Tests for User Story 2 (Mandatory per Constitution VI)

- [X] T008 [P] [US2] Add unit test for `CompetitorAnalysisService::syncChannelNiches` in `laravel-app/tests/Unit/Services/CompetitorAnalysisServiceTest.php`
- [X] T009 [P] [US2] Add Livewire feature tests for opening the edit modal, moving a competitor between niches (0 HTTP calls), unassigning all niches, saving notes, and removing via menu in `laravel-app/tests/Feature/FavoriteCompetitorsTest.php`

### Implementation for User Story 2

- [X] T010 [P] [US2] Create reusable `<x-ui.dropdown>` Alpine.js component (Light + Deep Dark `#111214`) in `laravel-app/resources/views/components/ui/dropdown.blade.php`
- [X] T011 [P] [US2] Create reusable `<x-ui.modal>` component (Light + Deep Dark `#111214`) in `laravel-app/resources/views/components/ui/modal.blade.php`
- [X] T012 [US2] Implement `syncChannelNiches(Channel $channel, array $nicheIds, ?string $notes = null)` in `laravel-app/app/Services/Competitors/CompetitorAnalysisService.php` and modal actions (`openEditModal`, `saveChannelConfiguration`, `closeEditModal`) in `laravel-app/app/Livewire/Competitors/FavoriteCompetitors.php`
- [X] T013 [US2] Replace inline "Remover" button with `•••` `<x-ui.dropdown>` in `laravel-app/resources/views/components/features/competitors/channel-card.blade.php` and render the niche-configuration `<x-ui.modal>` in `laravel-app/resources/views/livewire/competitors/favorite-competitors.blade.php`

---

## Phase 4: Polish & Quality Gates

**Purpose**: Build assets and validate all quality gates with zero regressions.

- [X] T014 Run `npm run build` in `laravel-app/` to compile Tailwind classes for `<x-ui.dropdown>`, `<x-ui.modal>`, and updated views
- [X] T015 Run `vendor/bin/phpstan analyse --memory-limit=512M`, `vendor/bin/pint --test`, and `php artisan test` in `laravel-app/` and confirm 100% pass rate

---

## Dependencies & Execution Order

- **Phase 1 (`T001`–`T003`)**: Blocks Phases 2 and 3; `T001`, `T002`, and `T003` can run in parallel.
- **Phase 2 (US1 — `T004`–`T007`)** and **Phase 3 (US2 — `T008`–`T013`)**: Independent after Phase 1; UI primitives `<x-ui.dropdown>` (`T010`) and `<x-ui.modal>` (`T011`) can be built in parallel.
- **Phase 4 (`T014`–`T015`)**: Runs after Phases 2 and 3 complete.
