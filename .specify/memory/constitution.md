<!--
Sync Impact Report:
- Version change: 1.2.0 → 1.3.0 (MINOR: updated Principle II visual aesthetic to the Lendora/Urbanist design system in design/image*.png)
- Modified principles:
  - Updated: II. Visual Design, Aesthetic Fidelity & Reusable UI Component Library (Urbanist typography, #FFE171 yellow, #FF7162 coral, #222527 charcoal, #FFFFFF cards, top horizontal pill navigation, rounded-3xl bento cards, lavender-to-gold gradient hero card)
- Added sections: None
- Removed sections: None
- Templates & guidance checked:
  - ✅ .specify/templates/plan-template.md (compatible)
  - ✅ .specify/templates/spec-template.md (compatible)
  - ✅ .specify/templates/tasks-template.md (compatible)
  - ✅ AGENTS.md (compatible)
- Follow-up TODOs: None
-->

# Nicho YouTube Capture Constitution

## Core Principles

### I. Layered Architecture (Controller/Livewire → Service → Repository → Model) + FDA

All application features MUST follow a strict four-layer flow: **Controller / Livewire Component → Service → Repository → Model**, organized by **Feature-Driven Architecture (FDA)** within the framework's standard conventions.
- HTTP Controllers (`app/Http/Controllers/`) and Livewire Components (`app/Livewire/{Feature}/`, `app/Livewire/Shared/`) MUST remain thin, handling only request/UI state, input validation, and delegating business logic to Services.
- Business rules, external API orchestration, metric calculations (e.g., views-to-subscribers ratios, posting-schedule aggregations), and caching policies MUST live in feature-grouped Service classes (`app/Services/{Feature}/`, `app/Services/YouTube/`, `app/Services/Shared/`).
- Database queries and persistence operations MUST live in Repository classes (`app/Repositories/`) that extend a shared `BaseRepository` (`app/Repositories/BaseRepository.php`) providing common CRUD and query helpers.
- Repositories MUST NOT define redundant interfaces or contracts (no `Contracts/` layer); concrete Repository classes MUST be injected directly into Services.
- Eloquent Models (`app/Models/`) and migrations MUST remain in Laravel's standard directories (avoiding SPA-style framework friction) and focus exclusively on table configuration, fillable/guarded attributes, casts, relationships, and lightweight query scopes.

*Rationale*: Combines clean feature-oriented discoverability (FDA) with Laravel's native conventions and strict layered separation, without over-engineered interface boilerplate.

### II. Visual Design, Aesthetic Fidelity & Reusable UI Component Library

The user interface MUST faithfully follow the light, airy executive dashboard aesthetic defined in `design/` (`image.png` through `image copy 7.png`) and MUST be built from an isolated, reusable UI Component Library.
- **Typography**: Primary typeface MUST be **Urbanist** (`300`–`700`), using oversized two-tone KPI numerals (primary digits in `#222527`, secondary decimals/suffixes in muted gray) paired with subtle directional indicators (`↑` yellow / `↓` coral).
- **Color Palette**: Strictly adhere to the reference style guide (`design/image copy 7.png`): primary accent yellow `#FFE171`, secondary accent coral `#FF7162`, dark charcoal `#222527` for primary pill actions and typography, pure white `#FFFFFF` generously rounded cards (`rounded-3xl`) over a soft `#F5F6F8` canvas, and a signature **soft lavender-to-warm-gold gradient** hero highlight card.
- **Navigation & Layout**: Use a centered horizontal top pill navigation bar (active white pill tab, brand mark on the left, daily quota indicator on the right) and airy bento cards with pill status badges (`#FFE171`, `#FF7162`, soft neutral).
- **Reusable UI Library**: All foundational visual primitives (top nav, bento cards, gradient hero metric card, two-tone KPI stats, velocity bars, minimalist SVG bar/arc charts, pill badges, alerts, empty states) MUST live in `resources/views/components/ui/` (consumed via `<x-ui.*>`).
- **Feature Composites**: Feature-specific composite UI blocks (e.g., video cards, competitor channel cards) MUST be organized by feature under `resources/views/components/features/{feature}/` (consumed via `<x-features.*>`), keeping Livewire views declarative and free of duplicated Tailwind markup.

*Rationale*: Establishes a cohesive, modern, high-signal dashboard experience aligned with the `design/` references while keeping the design system modular, reusable, and easy to evolve across features.

### III. Local-First & Quota-Conscious Persistence

The application MUST run locally with SQLite (`database/database.sqlite`) as its primary database and treat external API quota as a scarce resource.
- All YouTube Data API v3 responses (searches, channel details, video lists) and automatic PT-BR → EN translations MUST be persisted or cached in SQLite so repeated browsing, sorting, and competitor inspections do not redundantly consume daily quota.
- Explicit user-triggered refresh actions MUST be used to re-fetch fresh data from external APIs once cached locally.
- API credentials (such as `YOUTUBE_API_KEY`) MUST be stored exclusively in environment configuration (`.env`) and MUST NEVER be hardcoded or committed to version control.

*Rationale*: SQLite eliminates infrastructure setup overhead while aggressive local caching keeps daily YouTube Data API v3 usage well within the free 10,000-unit quota.

### IV. MVP Simplicity & Pragmatism

Implementation decisions MUST prioritize rapid delivery of core niche-research value over speculative extensibility.
- The MVP MUST operate as a single-user local application without authentication, roles, or multi-tenancy overhead unless explicitly introduced by a future constitution amendment.
- Every layer, dependency, and UI view MUST directly support core workflows: niche search, BR vs. international reference comparison, outlier/opportunity detection, competitor posting-schedule analysis, and saved niche tracking.

*Rationale*: Prevents scope creep and keeps the codebase small, fast to iterate on, and immediately useful.

### V. Data Integrity & Timezone Consistency

External data ingested from YouTube MUST be normalized consistently and degrade gracefully under failure.
- Video publication timestamps (`publishedAt`) MUST be stored in UTC in SQLite and converted to `America/Sao_Paulo` (BRT) when computing and displaying posting-hour and day-of-week distributions.
- External API errors, network timeouts, translation failures, and YouTube quota exhaustion MUST be caught in Services, surfaced cleanly in the UI, and fall back to cached SQLite data or manual input (e.g., editable English query field) whenever possible.

*Rationale*: Accurate local-time posting analysis is central to competitor research, and graceful degradation ensures the tool remains usable even when external APIs fail or reach quota limits.

### VI. Automated Test Coverage (NON-NEGOTIABLE)

Every feature, bug fix, and architectural change MUST include automated tests (Pest or PHPUnit) before work is considered complete.
- **Services** (`app/Services/`): Business logic, metric calculations, BR vs. international comparison rules, UTC-to-BRT schedule aggregations, caching behavior, and error/quota fallbacks MUST have dedicated unit or feature tests.
- **Repositories** (`app/Repositories/`): `BaseRepository` and concrete `*Repository` classes MUST be tested against an isolated in-memory SQLite database (`:memory:`).
- **Controllers & Livewire Components** (`app/Http/Controllers/`, `app/Livewire/`): MUST have feature/component tests covering rendering, user interactions, input validation, and error/empty states.
- **External API Isolation**: All YouTube Data API v3 and translation HTTP calls MUST be faked via `Http::fake()` in automated tests; tests MUST NEVER consume live API quota.
- **Coverage Gate**: The full test suite (`php artisan test`) MUST pass on every change, and `app/Services/` and `app/Repositories/` MUST maintain at least **80% line coverage** (verified via `php artisan test --coverage` when a coverage driver such as PCOV or Xdebug is available).

*Rationale*: High test coverage protects metric accuracy, caching rules, and repository behavior as the MVP evolves, without risking live YouTube API quota.

## Technology Stack & Architectural Constraints

- **Framework & Language**: Laravel (PHP 8.2+) with Livewire for reactive server-driven UI, Tailwind CSS for styling, and Alpine.js where lightweight client-side interactivity is needed.
- **Database**: SQLite (`database/database.sqlite`), managed exclusively via Laravel Migrations and Eloquent Models accessed through Repositories.
- **Required Code Structure (Layered + FDA + Reusable UI Library)**:
  - `app/Http/Controllers/` — HTTP entry points (thin)
  - `app/Livewire/{Niches,Competitors,Shared}/` — Feature-grouped reactive UI components (thin, delegating to Services)
  - `app/Services/{Niches,Competitors,YouTube,Shared}/` — Feature-grouped business logic, YouTube API & translation integrations, caching orchestration
  - `app/Repositories/BaseRepository.php` — Abstract base repository with shared Eloquent operations
  - `app/Repositories/*Repository.php` — Concrete repositories extending `BaseRepository` (no `Contracts/` interfaces)
  - `app/Models/` — Eloquent models (standard Laravel convention)
  - `resources/views/components/ui/` — Isolated reusable Design System primitives (`<x-ui.*>`)
  - `resources/views/components/features/{feature}/` — Feature-scoped composite UI components (`<x-features.*>`)
- **External Integrations**:
  - YouTube Data API v3 consumed via Laravel's `Http` client with API key configured in `.env`.
  - Automatic PT-BR → EN translation with local SQLite caching and an editable UI override.

## Development Workflow & Quality Gates

- **Constitution Check Gate**: Every `/speckit-plan` MUST verify compliance with: (1) `Controller/Livewire → Service → Repository (BaseRepository, no Contracts) → Model` separation, (2) SQLite persistence/caching for external API calls, (3) UI alignment with `design/image.png`, and (4) mandatory automated test coverage across Services, Repositories, and Controllers/Livewire components.
- **Testing Discipline**: Automated tests (Pest/PHPUnit) are MANDATORY for every user story and task group, MUST run against an isolated in-memory SQLite database, MUST fake external HTTP calls (`Http::fake()`), and MUST pass (`php artisan test`) with a minimum target of 80% line coverage on `app/Services/` and `app/Repositories/`.
- **UI Verification**: Every Livewire dashboard view MUST be reviewed against the visual hierarchy, palette, and card composition of `design/image.png`.

## Governance

- This constitution supersedes ad-hoc coding conventions across the repository. All specifications, plans, tasks, and code reviews MUST verify compliance with the Core Principles above.
- **Amendment Procedure**: Any change to principles, architectural layering, or stack constraints MUST be recorded as an explicit amendment to `.specify/memory/constitution.md` with updated version metadata and a Sync Impact Report.
- **Versioning Policy**: Semantic Versioning (`MAJOR.MINOR.PATCH`):
  - `MAJOR`: Backward-incompatible principle removals or architectural redefinitions.
  - `MINOR`: New principle/section additions or materially expanded guidance.
  - `PATCH`: Clarifications, wording improvements, or non-semantic refinements.
- **Compliance Review**: Deviations from any principle MUST be explicitly justified in the Complexity Tracking section of the feature's `plan.md` before implementation begins.

**Version**: 1.3.0 | **Ratified**: 2026-12-11 | **Last Amended**: 2026-12-12
