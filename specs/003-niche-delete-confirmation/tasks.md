# Tasks: Saved Niche Deletion Confirmation & Trash Action

**Input**: Design documents from `/specs/003-niche-delete-confirmation/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `quickstart.md`

**Tests**: MANDATORY per Constitution Principle VI (Pest 5 on `:memory:` SQLite).

## Format: `[ID] [P?] [Story] Description`

- All paths are relative to the repository root (`laravel-app/...`)

---

## Phase 1: User Story 1 - Icon-Only Trash Trigger & Double-Check Deletion Modal (Priority: P1) 🎯 MVP

**Goal**: Replace the inline "Excluir" text button on Saved Niche cards with a minimalist trash-can icon that opens a blurred-backdrop confirmation modal warning about competitor niche detachment and YouTube API quota cost to re-fetch cached data.

**Independent Test**: Open `/niches`, click the trash icon, cancel (niche stays intact), reopen and confirm (niche deleted, linked competitor preserved without that niche tag, toast dispatched).

### Tests (Mandatory per Constitution VI)

- [X] T001 [US1] Add Pest feature tests covering trash-icon modal trigger, cancel preservation, confirmed deletion, linked competitor preservation without niche tag, and toast dispatch in `laravel-app/tests/Feature/SavedNichesTest.php`

### Implementation

- [X] T002 [US1] Add `confirmingDeleteNicheId`, `confirmingDeleteNicheTitle`, `requestDeleteNiche`, `cancelDeleteNiche`, and `confirmDeleteNiche` state/actions to `laravel-app/app/Livewire/Niches/SavedNiches.php`
- [X] T003 [US1] Replace inline "Excluir" text with a circular trash-can icon button and render the blurred-backdrop `<x-ui.modal>` warning dialog in `laravel-app/resources/views/livewire/niches/saved-niches.blade.php`

---

## Phase 2: Polish & Quality Gates

- [X] T004 Run `npm run build`, `vendor/bin/phpstan analyse --memory-limit=512M`, `vendor/bin/pint --test`, and `php artisan test` in `laravel-app/` and confirm 100% pass rate
