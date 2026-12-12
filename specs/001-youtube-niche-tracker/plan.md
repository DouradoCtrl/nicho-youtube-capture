# Implementation Plan: YouTube Niche Tracker & Opportunity Analyzer

**Branch**: `001-youtube-niche-tracker` | **Date**: 2026-12-12 | **Spec**: [spec.md](file:///home/dourado-dev/Documentos/git-projects/nicho-youtube-capture/specs/001-youtube-niche-tracker/spec.md)

**Input**: Feature specification from `specs/001-youtube-niche-tracker/spec.md`

## Summary

Build a local, auth-free personal web application inside `laravel-app/` (Laravel 13 + Livewire 4 + Tailwind CSS 4 + SQLite) to discover and validate YouTube niches by comparing Brazil (PT-BR) vs. International (EN/US-Global) videos, surfacing outlier videos (`views / subscribers >= 2.0x`) via a composite **Opportunity Score (0–100%)**, analyzing competitor upload frequency and Brasília-time (`America/Sao_Paulo`) posting schedules via **Competitor X-Ray**, persisting saved niches/competitors with aggressive SQLite caching and a daily quota meter, and implementing the minimalist high-contrast bento dashboard aesthetic from `design/image.png`.

## Technical Context

**Language/Version**: PHP 8.3+ (installed in `laravel-app/`)

**Primary Dependencies**: Laravel 13.17, Livewire 4.4, Livewire Flux 2.13, Tailwind CSS 4.0, Alpine.js (bundled with Livewire 4), Vite Plus, Larastan 3.9, Laravel Pint 1.27

**Storage**: SQLite (`laravel-app/database/database.sqlite` in runtime; `:memory:` in Pest tests)

**Testing**: Pest 5.4 (`pestphp/pest-plugin-laravel`), `Http::fake()` for YouTube Data API v3 and MyMemory Translation API, Larastan static analysis, Pint formatting check, ≥ 80% line coverage target on `app/Services/` and `app/Repositories/`

**Target Platform**: Local Linux/macOS/Windows desktop browser (`http://127.0.0.1:8000`)

**Project Type**: Full-stack monolith web application (`laravel-app/`)

**Performance Goals**: Cached niche views, filters, sorts, and competitor X-Rays load in `< 1s` with `0` external API calls; fresh BR + INTL niche search completes in `< 15s`

**Constraints**: Single-user local workspace (no login); stay well within free YouTube Data API v3 daily quota (10,000 units/day → ~202 units/fresh niche search, ~2–3 units/competitor X-Ray); strict `Controller/Livewire → Service → Repository (BaseRepository, no Contracts) → Model` layering; UTC storage with `America/Sao_Paulo` display conversion

**Scale/Scope**: Personal research workspace (dozens to hundreds of saved niches, hundreds of tracked channels, thousands of cached video snapshots)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Constitution Principle | Pre-Design Check | Post-Design Check | Compliance Evidence |
|---|---|---|---|
| **I. Layered Architecture (`Controller/Livewire → Service → Repository (BaseRepository, no Contracts) → Model`)** | PASS | PASS | All routes enter thin Controllers hosting Livewire components; all domain/API logic lives in `app/Services/`; all persistence lives in concrete `app/Repositories/*Repository.php` extending `BaseRepository` with zero `Contracts/` interfaces; Models remain thin. |
| **II. Visual Design & Aesthetic Fidelity (`design/image.png`)** | PASS | PASS | Dedicated layout `niche-dashboard.blade.php` with off-white canvas, narrow icon-only left sidebar, white bento cards, solid-black Opportunity Score hero card with yellow segmented bar, oversized KPI numerals, and inline SVG minimalist charts. |
| **III. Local-First & Quota-Conscious Persistence (SQLite + Caching)** | PASS | PASS | SQLite schema caches `niches`, `channels`, `video_snapshots`, `translation_caches`, and `daily_quota_usages`; API key strictly from `.env` (`YOUTUBE_API_KEY`); manual Refresh overwrites in-place. |
| **IV. MVP Simplicity & Pragmatism** | PASS | PASS | Auth-free local routes (`/`, `/niches`, `/competitors`, `/competitors/{channel}`), zero extra Composer packages needed (uses native Laravel `Http` client), no premature abstractions. |
| **V. Data Integrity & Timezone Consistency** | PASS | PASS | `published_at` persisted in UTC and converted to `America/Sao_Paulo` in `CompetitorAnalysisService`; safe `NULL` handling for zero/hidden subscribers; graceful error/quota/translation fallbacks. |
| **VI. Automated Test Coverage (NON-NEGOTIABLE)** | PASS | PASS | Pest 5 unit + feature + Livewire tests planned across all Services, `BaseRepository` + concrete Repositories, Controllers, and Livewire components using `:memory:` SQLite and `Http::fake()`, targeting ≥ 80% coverage on Services & Repositories. |

## Project Structure

### Documentation (this feature)

```text
specs/001-youtube-niche-tracker/
├── plan.md                        # This file (/speckit-plan output)
├── research.md                    # Phase 0 research & technical decisions
├── data-model.md                  # Phase 1 SQLite schema & entity rules
├── quickstart.md                  # Phase 1 setup & validation guide
├── contracts/
│   └── ui-and-routes.md           # Phase 1 routes, Livewire & external API contracts
├── checklists/
│   └── requirements.md            # Spec quality checklist (16/16 passing)
└── tasks.md                       # Phase 2 output (/speckit-tasks — not created here)
```

### Source Code (`laravel-app/`)

```text
laravel-app/
├── app/
│   ├── Exceptions/
│   │   ├── YouTubeApiException.php
│   │   ├── YouTubeConfigurationException.php
│   │   └── YouTubeQuotaExceededException.php
│   ├── Http/
│   │   └── Controllers/
│   │       ├── DashboardController.php
│   │       ├── NicheController.php
│   │       └── CompetitorController.php
│   ├── Livewire/
│   │   ├── Niches/
│   │   │   ├── NicheExplorer.php
│   │   │   └── SavedNiches.php
│   │   ├── Competitors/
│   │   │   ├── CompetitorXray.php
│   │   │   └── FavoriteCompetitors.php
│   │   └── Shared/
│   │       └── QuotaMeter.php
│   ├── Models/
│   │   ├── Niche.php
│   │   ├── Channel.php
│   │   ├── VideoSnapshot.php
│   │   ├── TranslationCache.php
│   │   └── DailyQuotaUsage.php
│   ├── Repositories/
│   │   ├── BaseRepository.php
│   │   ├── NicheRepository.php
│   │   ├── ChannelRepository.php
│   │   ├── VideoSnapshotRepository.php
│   │   ├── TranslationCacheRepository.php
│   │   └── DailyQuotaUsageRepository.php
│   └── Services/
│       ├── YouTube/
│       │   ├── YouTubeApiService.php
│       │   └── QuotaTrackingService.php
│       ├── Niches/
│       │   ├── NicheSearchService.php
│       │   └── OpportunityScoringService.php
│       ├── Competitors/
│       │   └── CompetitorAnalysisService.php
│       └── Shared/
│           └── TranslationService.php
├── config/
│   └── services.php               # youtube.api_key & youtube.daily_quota_limit
├── database/
│   ├── factories/
│   │   ├── NicheFactory.php
│   │   ├── ChannelFactory.php
│   │   ├── VideoSnapshotFactory.php
│   │   ├── TranslationCacheFactory.php
│   │   └── DailyQuotaUsageFactory.php
│   └── migrations/
│       ├── xxxx_create_niches_table.php
│       ├── xxxx_create_channels_table.php
│       ├── xxxx_create_video_snapshots_table.php
│       ├── xxxx_create_niche_channels_table.php
│       ├── xxxx_create_translation_caches_table.php
│       └── xxxx_create_daily_quota_usages_table.php
├── resources/
│   └── views/
│       ├── components/
│       │   ├── ui/                # Reusable Design System library (<x-ui.*>)
│       │   │   ├── sidebar-rail.blade.php
│       │   │   ├── bento-card.blade.php
│       │   │   ├── hero-metric-card.blade.php
│       │   │   ├── kpi-stat.blade.php
│       │   │   ├── velocity-bar.blade.php
│       │   │   ├── bar-chart.blade.php
│       │   │   ├── arc-chart.blade.php
│       │   │   ├── badge.blade.php
│       │   │   ├── alert.blade.php
│       │   │   └── empty-state.blade.php
│       │   └── features/          # Feature-scoped composite Blade components
│       │       ├── niches/video-card.blade.php
│       │       └── competitors/channel-card.blade.php
│       ├── layouts/
│       │   └── niche-dashboard.blade.php
│       ├── pages/
│       │   ├── dashboard.blade.php
│       │   ├── niches/index.blade.php
│       │   └── competitors/
│       │       ├── index.blade.php
│       │       └── show.blade.php
│       └── livewire/
│           ├── niches/
│           │   ├── niche-explorer.blade.php
│           │   └── saved-niches.blade.php
│           ├── competitors/
│           │   ├── competitor-xray.blade.php
│           │   └── favorite-competitors.blade.php
│           └── shared/
│               └── quota-meter.blade.php
├── routes/
│   └── web.php                    # Auth-free MVP routes
└── tests/
    ├── Unit/
    │   ├── Repositories/
    │   │   ├── BaseRepositoryTest.php
    │   │   ├── NicheRepositoryTest.php
    │   │   ├── ChannelRepositoryTest.php
    │   │   ├── VideoSnapshotRepositoryTest.php
    │   │   ├── TranslationCacheRepositoryTest.php
    │   │   └── DailyQuotaUsageRepositoryTest.php
    │   └── Services/
    │       ├── OpportunityScoringServiceTest.php
    │       ├── TranslationServiceTest.php
    │       ├── QuotaTrackingServiceTest.php
    │       ├── YouTubeApiServiceTest.php
    │       ├── NicheSearchServiceTest.php
    │       └── CompetitorAnalysisServiceTest.php
    └── Feature/
        ├── DashboardRoutesTest.php
        ├── NicheExplorerTest.php
        ├── SavedNichesTest.php
        ├── FavoriteCompetitorsTest.php
        ├── CompetitorXrayTest.php
        └── QuotaMeterTest.php
```

**Structure Decision**: Use the existing Laravel 13 monolith at `laravel-app/` directly, adding the required `app/Services/`, `app/Repositories/` (with `BaseRepository`, no `Contracts/`), `app/Models/`, `app/Http/Controllers/`, `app/Livewire/`, and `tests/` directories to satisfy all 6 principles of Constitution v1.1.0 cleanly.

## Complexity Tracking

No constitution violations — all gates pass without exception.

---

## Addendum: Dark Mode Support (2026-12-12)

### Summary
Add a FOUC-free Dark Mode theme with a persistent Sun/Moon toggle pill (`<x-ui.theme-toggle />`) in the top navigation bar, leveraging Tailwind CSS 4's existing `@custom-variant dark (&:where(.dark, .dark *));` configuration in `laravel-app/resources/css/app.css` and extending the `<x-ui.*>` component library with a harmonized Lendora dark palette derived from `#222527`, `#FFE171`, and `#FF7162`.

### Technical Decisions
- **Mechanism**: Class-based dark mode on `<html class="dark">` (already configured in `resources/css/app.css`).
- **Persistence & Zero-FOUC**: Inline `<script>` in `<head>` of `niche-dashboard.blade.php` reads `localStorage.getItem('nicho-theme')` (falling back to `prefers-color-scheme: dark`) before first paint so there is zero white flash on page load.
- **Toggle Component**: Reusable Alpine.js-powered Blade primitive `resources/views/components/ui/theme-toggle.blade.php` placed in `top-nav.blade.php` beside `QuotaMeter`, toggling `.dark` on `document.documentElement` and persisting to `localStorage`.
- **Dark Palette Tokens (Lendora Deep Dark)**:
  - Canvas: `dark:bg-[#08090A]` (flat near-pure black, no screen-edge glow)
  - Bento Cards: `dark:bg-[#111214] dark:border-[#1E2024]` (deep dark with subtle borders kept)
  - Pill Inputs / Secondary Surfaces: `dark:bg-[#181A1D] dark:border-[#24272C]`
  - Primary Text / Muted Text: `dark:text-[#F5F6F8]` / `dark:text-[#9CA3AF]`
  - Active Nav Pill & Primary CTA: `dark:bg-[#FFE171] dark:text-[#222527]` (or subtle dark pill with KPI accents in `#FFE171` yellow and `#FF7162` coral)
  - Hero Highlight Card: `dark:from-[#1B1E29] dark:via-[#1C1A18] dark:to-[#2C2314]` with subtle `dark:border-[#282622]` and `#FFE171` & `#FF7162` KPI indicators
  - Charts (`bar-chart`, `arc-chart`, `velocity-bar`): dark tracks `#1E2024` with `#FFE171 → #FF7162` gradient highlights

### Constitution Check (Dark Mode)
- **I. Layered + FDA**: PASS — purely presentational; zero backend bloat.
- **II. Reusable UI Library**: PASS — adds `<x-ui.theme-toggle />` and centralizes `dark:` variants inside `components/ui/` and `components/features/`.
- **IV. MVP Simplicity**: PASS — uses browser `localStorage` instead of unnecessary DB settings tables.
- **VI. Automated Test Coverage**: PASS — adds Pest feature assertions for theme toggle & FOUC script rendering on all routes + verifies full suite (`php artisan test`), Pint, Larastan, and `npm run build`.

### Affected Files (`laravel-app/`)
1. `resources/views/components/ui/theme-toggle.blade.php` *(new)*
2. `resources/views/components/layouts/niche-dashboard.blade.php` *(FOUC-free script + dark canvas)*
3. `resources/views/components/ui/{top-nav,bento-card,hero-metric-card,velocity-bar,kpi-stat,bar-chart,arc-chart,badge,alert,empty-state}.blade.php`
4. `resources/views/components/features/{niches/video-card,competitors/channel-card}.blade.php`
5. `resources/views/livewire/{shared/quota-meter,niches/niche-explorer,niches/saved-niches,competitors/competitor-xray,competitors/favorite-competitors}.blade.php`
6. `tests/Feature/DashboardRoutesTest.php` *(verify toggle & dark initialization script)*
