# Phase 0 Research: Saved Niche Deletion Confirmation & Trash Action

**Feature**: `003-niche-delete-confirmation` | **Date**: 2026-12-12

## 1. Cascading Behavior & Competitor Preservation

- **Decision**: Leverage the existing SQLite foreign-key cascade rules on `video_snapshots` (`niche_id -> niches.id ON DELETE CASCADE`) and `niche_channels` (`niche_id -> niches.id ON DELETE CASCADE`), while keeping `channels` independent.
- **Rationale**: Deleting a `Niche` via `NicheSearchService::deleteNiche()` → `NicheRepository::delete()` automatically clears all cached `niche_search` video snapshots and detaches all `niche_channels` pivot links, while preserving 100% of favorite `Channel` records intact with zero schema changes.

## 2. Reusable UI Confirmation Pattern

- **Decision**: Reuse the existing `<x-ui.modal>` component (`backdrop-blur-md`, Light + Deep Dark `#111214` / `#1E2024`, `Escape` and backdrop-click dismiss) and `<x-ui.toast>` global notification, paired with an accessible minimalist trash-can SVG icon button (`aria-label` + `title`) on each Saved Niche card.
- **Rationale**: Maintains 100% visual consistency with the Competitor removal confirmation modal (Constitution Principle II) with zero new dependencies.
