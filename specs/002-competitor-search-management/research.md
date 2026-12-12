# Phase 0 Research: Competitor Channel Search & Niche Category Management

**Feature**: `002-competitor-search-management` | **Date**: 2026-12-12

## 1. Smart Channel Lookup & Quota Optimization (`@handle`, spaceless handle, URL, ID, or free text)

- **Decision**: Implement a deterministic input parser + tiered lookup in `YouTubeApiService` and `CompetitorAnalysisService`:
  1. **YouTube URL**:
     - `youtube.com/@handle` (with optional trailing `/videos`, `/shorts`, `/featured`, etc.) → extract `@handle` → call `channels.list?forHandle=@handle` (**1 unit**).
     - `youtube.com/channel/UC...` → extract `UC...` → call `channels.list?id=UC...` (**1 unit**).
  2. **Explicit `@handle`** (starts with `@`): call `channels.list?forHandle=@handle` (**1 unit**).
  3. **Raw Channel ID** (matches `/^UC[A-Za-z0-9_-]{22}$/`): call `channels.list?id=UC...` (**1 unit**).
  4. **Spaceless handle without `@`** (e.g., `einerd`, matches `/^[A-Za-z0-9._-]{3,30}$/`): try `channels.list?forHandle=@{input}` first (**1 unit**). If found, return immediately (saving 99 units!). If empty, automatically fall back to `search.list?type=channel` (**100 units**) + `channels.list` (**1 unit**).
  5. **Free-text name with spaces** (e.g., `Ei Nerd`): call `search.list?type=channel&maxResults=6` (**100 units**) + batched `channels.list` (**1 unit**) so the user sees avatars, subscriber counts, and video counts to choose the exact channel.
- **Rationale**: Maximizes 1-unit lookups whether or not the user remembers to type `@`, handles pasted YouTube URLs gracefully, and still supports fuzzy name searches when needed.
- **Alternatives considered**: Always running `search.list?type=channel` (wastes 100 units even when the user pastes an exact `@handle` or URL).

## 2. Reusable `<x-ui.modal>` & `<x-ui.dropdown>` Primitives

- **Decision**: Add two reusable Blade + Alpine.js primitives to `laravel-app/resources/views/components/ui/`:
  - `components/ui/dropdown.blade.php` — lightweight Alpine.js popover menu (`x-data="{ open: false }"`, click-outside close, Escape close) for the `•••` card menu.
  - `components/ui/modal.blade.php` — centered backdrop + rounded-[28px] Lendora card modal supporting both Light Mode (`bg-white`) and Deep Dark Mode (`dark:bg-[#111214] dark:border-[#1E2024]`), controlled cleanly via Livewire state (`$showEditModal`).
- **Rationale**: Keeps the UI library modular (Constitution Principle II), avoids pulling in external modal libraries, and works seamlessly with Livewire 4 morphing.

## 3. Zero-Migration Niche Reassignment

- **Decision**: Reuse the existing `niche_channels` many-to-many pivot table and add `ChannelRepository::syncNiches(Channel $channel, array $nicheIds): void` using Eloquent's `$channel->niches()->sync($nicheIds)`.
- **Rationale**: Moving a channel from Niche A to Niche B, assigning multiple niches, or clearing all niches is handled atomically with zero schema migrations and zero external API quota.
