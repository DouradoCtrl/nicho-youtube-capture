# UI Components, Livewire Contracts & API Extensions

**Feature**: `004-competitor-similar-ranking`

## 1. Reusable UI Components (`laravel-app/resources/views/components/ui/`)

- `<x-ui.modal>`: Add `maxWidth` prop (default `'max-w-lg'`, pass `'max-w-4xl'` for the wide Similar Channels Ranking modal).
- `<x-ui.rank-position-bar>`: New primitive rendering the Lendora *Your Rank* horizontal position bar (`No. N` → `No. 1`) with a highlighted `#FFE171` marker at the base channel's exact standing.

## 2. Livewire Component: `App\Livewire\Competitors\SimilarRankingModal`

- **Listens**: `#[On('open-similar-ranking')]` (`int $channelId`, `?string $initialMarket = null`)
- **State**: `show` (`bool`), `channelId` (`?int`), `activeMarket` (`'GLOBAL'|'US'|'BR'`), `query` (`string`), `sortBy` (`'avg_views'|'subscribers'|'potential'`), `errorMessage` (`?string`).
- **Actions**:
  - `open(int $channelId, ?string $initialMarket = null)`: Loads channel, selects first consulted market (or `'GLOBAL'`), pre-fills editable query (from stored snapshot or `suggestQueryForChannel()`), **0 API calls**.
  - `switchMarket(string $market)`: Switches active tab and loads stored snapshot from SQLite if present (or pre-fills suggested query for that market without auto-calling API).
  - `consultMarket()`: Calls `CompetitorRankingService::fetchAndStoreRanking()` for `activeMarket` only (~101 units), dispatches `quota-updated`, `ranking-updated`, and `toast`.
  - `saveRankedChannel(int $entryId)`: Saves channel to Favorite Competitors inheriting base channel's niches, dispatches `toast` and `competitor-saved`.
  - `openXrayForEntry(int $entryId)`: Ensures the channel exists in `channels` (upsert if not yet saved) and redirects to `route('competitors.show', $channel)`.
  - `close()`: Closes modal cleanly.

## 3. Parent Integrations

- **`channel-card.blade.php` (`•••` dropdown)**: Adds **Ranking de Similares** dispatching `$dispatch('open-similar-ranking', { channelId: ... })`.
- **`CompetitorXray` (`competitor-xray.blade.php`)**:
  - Listens `#[On('ranking-updated')]` to refresh the right-column **Posição no Ranking** card immediately.
  - Card renders either empty state (**Consultar Ranking** button, 0 auto-fetch) or prominent `#N de M` rank + `<x-ui.rank-position-bar>` + consulted market pills (`GLOBAL`/`US`/`BR`) + **Ver ranking completo**.
  - Mounts `<livewire:competitors.similar-ranking-modal />` on both `favorite-competitors.blade.php` and `competitor-xray.blade.php`.
