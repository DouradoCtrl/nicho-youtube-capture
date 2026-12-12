# Implementation Plan: Saved Niche Deletion Confirmation & Trash Action

**Branch**: `003-niche-delete-confirmation` | **Date**: 2026-12-12 | **Spec**: [spec.md](file:///home/dourado-dev/Documentos/git-projects/nicho-youtube-capture/specs/003-niche-delete-confirmation/spec.md)

**Input**: Feature specification from `specs/003-niche-delete-confirmation/spec.md`

## Summary

Replace the inline "Excluir" text button on Saved Niche cards (`/niches`) with a minimalist trash-can icon button that opens a blurred-backdrop double-check confirmation modal (`<x-ui.modal>`), concisely warning that linked competitors will lose this niche association (while remaining saved) and cached niche data will be deleted (requiring YouTube API quota to re-analyze), with toast confirmation on delete.

## Technical Context

**Language/Version**: PHP 8.3+ (`laravel-app/`)

**Primary Dependencies**: Laravel 13.17, Livewire 4.4, Tailwind CSS 4.0, Alpine.js, Pest 5.4, Larastan 3.9, Laravel Pint 1.27

**Storage**: Existing SQLite schema (`niches`, `video_snapshots`, `niche_channels`, `channels`) — **zero new migrations**

**Testing**: Pest 5 (`laravel-app/tests/Feature/SavedNichesTest.php`) covering modal open, cancel, confirm delete, competitor preservation, and toast dispatch

**Target Platform**: Local browser (`http://127.0.0.1:8000/niches`) in Light Mode and Deep Dark Mode

**Project Type**: Full-stack Laravel + Livewire monolith (`laravel-app/`)

**Performance Goals**: Instant local confirmation and deletion (`< 100ms`, `0` external API calls)

**Constraints**: Strict compliance with Constitution v1.3.0 (Layered + FDA, `<x-ui.*>` reuse, Pest test coverage, Larastan Level 7)

**Scale/Scope**: Single-user Saved Niches management screen

## Constitution Check

| Constitution Principle | Pre-Design | Post-Design | Compliance Evidence |
|---|---|---|---|
| **I. Layered Architecture + FDA** | PASS | PASS | `SavedNiches` (Livewire) delegates deletion to `NicheSearchService::deleteNiche()` → `NicheRepository::delete()` → `Niche` Model. |
| **II. Visual Design & `<x-ui.*>` Library** | PASS | PASS | Reuses `<x-ui.modal>` (`backdrop-blur-md`) and `<x-ui.toast>` across Light and Deep Dark modes. |
| **III. Local-First & Quota-Conscious** | PASS | PASS | Explicitly warns the user before discarding cached niche data that would cost YouTube API quota to re-fetch. |
| **IV. MVP Simplicity** | PASS | PASS | Zero new migrations, zero new packages. |
| **V. Data Integrity** | PASS | PASS | Preserves linked competitor `Channel` records while detaching `niche_channels` and clearing cached `video_snapshots`. |
| **VI. Automated Test Coverage** | PASS | PASS | Verified in `tests/Feature/SavedNichesTest.php` (cancel, confirm, competitor preserved, toast dispatched). |

## Project Structure

### Documentation (this feature)

```text
specs/003-niche-delete-confirmation/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
└── checklists/
    └── requirements.md
```

### Source Code (`laravel-app/`)

```text
laravel-app/
├── app/Livewire/Niches/SavedNiches.php
├── resources/views/livewire/niches/saved-niches.blade.php
└── tests/Feature/SavedNichesTest.php
```

## Complexity Tracking

No constitution violations — all gates pass without exception.
