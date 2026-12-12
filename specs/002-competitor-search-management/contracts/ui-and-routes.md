# UI Components, Livewire Actions & External API Contracts

**Feature**: `002-competitor-search-management`

## 1. Reusable UI Primitives (`laravel-app/resources/views/components/ui/`)

### `<x-ui.dropdown>`
- **Slots**: `trigger` (e.g., `•••` button), default slot (menu items).
- **Behavior**: Alpine.js click-outside and Escape-key dismissal; Light (`bg-white`) and Deep Dark (`dark:bg-[#111214] dark:border-[#1E2024]`).

### `<x-ui.modal>`
- **Props**: `show` (bool), `title` (string), `subtitle` (?string), `closeAction` (Livewire method name, e.g. `'closeEditModal'`).
- **Behavior**: Centered overlay with dimmed backdrop, `rounded-[28px]` card matching Lendora Light & Deep Dark tokens.

## 2. Livewire Component Contract (`App\Livewire\Competitors\FavoriteCompetitors`)

- **New State**:
  - `searchQuery` (`string`) — accepts `@handle`, handle without `@`, YouTube URL, `UC...` ID, or free-text name
  - `searchResults` (`list<array<string, mixed>>`) — candidate channels returned by `CompetitorAnalysisService::searchChannels()`
  - `searchTargetNicheIds` (`list<int>`) — optional saved niches to attach when saving a found channel
  - `searchError` (`?string`), `statusMessage` (`?string`), `hasSearched` (`bool`)
  - `editingChannelId` (`?int`), `editingChannelTitle` (`string`), `editingChannelAvatar` (`?string`), `editingNicheIds` (`list<int>`), `editingNotes` (`string`)
- **New Actions**:
  - `searchChannels(CompetitorAnalysisService $service)`: validates `searchQuery`, calls `searchChannels()`, populates `searchResults`, dispatches `quota-updated` on API calls.
  - `saveSearchedChannel(string $youtubeChannelId, CompetitorAnalysisService $service)`: upserts channel as `is_favorite = true`, syncs `searchTargetNicheIds`, updates `already_saved` flag in `searchResults`, shows confirmation banner.
  - `clearSearch()`: resets `searchQuery`, `searchResults`, `hasSearched`, `searchError`.
  - `openEditModal(int $channelId, CompetitorAnalysisService $service)`: loads channel's current `niches` IDs and `notes` into modal state.
  - `saveChannelConfiguration(CompetitorAnalysisService $service)`: persists synced `editingNicheIds` and `editingNotes` locally (`0` API calls), closes modal, refreshes card tags & filter counts.
  - `closeEditModal()`: clears `editingChannelId` and modal form state.

## 3. External API Extensions (`App\Services\YouTube\YouTubeApiService`)

- `getChannelByHandle(string $handle): ?array` → `GET /channels?part=snippet,statistics,contentDetails&forHandle=@{handle}` (**1 unit**).
- `searchChannelIds(string $query, int $maxResults = 6): array` → `GET /search?part=snippet&type=channel&q={query}&maxResults={maxResults}` (**100 units**).
