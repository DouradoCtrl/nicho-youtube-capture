# UI Routes, Livewire Contracts & Reusable Components

**Feature**: `005-niche-discovery-radar`

## 1. Web Route & Thin Controller

| Method | URI | Route Name | Controller Action | Primary Livewire Component |
|---|---|---|---|---|
| `GET` | `/discover` | `discover.index` | `DiscoveryController@index` | `App\Livewire\Discovery\NicheDiscovery` |

- `DashboardController@index(Request $request)` accepts optional `?qPt=...&qEn=...` query parameters and passes `initialQueryPt` / `initialQueryEn` to `NicheExplorer` so clicking **Investigar Nicho →** pre-fills the search form cleanly without auto-fetching.

## 2. Top Navigation (`<x-ui.top-nav>`)
- Tabs: **Descobrir** (`/discover`), **Explorar Nichos** (`/`), **Nichos Salvos** (`/niches`), **Concorrentes** (`/competitors`).

## 3. Livewire Component: `App\Livewire\Discovery\NicheDiscovery`

- **Discovery Parameters (persisted in SQLite)**:
  - `market` (`'US'|'BR'`, default `'US'`)
  - `styleKey` (`'explainers'|'recaps'|'stories'|'lists'|'documentaries'|'guides'`, default `'explainers'`)
  - `periodDays` (`7|14|30`, default `14`)
  - `videoFormat` (`'long'|'shorts'|'all'`, default `'long'`)
  - `activeRunId` (`?int`), `fromCache` (`bool`), `errorMessage` (`?string`)
- **Zero-Quota Local Filters**:
  - `maxChannelAgeMonths` (`?int`: `null`, `6`, `12`)
  - `maxSubscribers` (`?int`: `null`, `10000`, `50000`, `100000`)
  - `outliersOnly` (`bool`, default `false`)
  - `sortBy` (`'ratio'|'views'|'newest_channel'`, default `'ratio'`)
- **Actions**:
  - `discover()`: Loads cached `DiscoveryRun` if present (`0` quota) or fetches fresh sweep (~102 units), dispatches `quota-updated`.
  - `refreshDiscovery()`: Forces overwrite-in-place refresh of the active run (~102 units), dispatches `quota-updated` + `toast`.
  - `selectRun(int $runId)`: Loads any previously saved discovery run from SQLite (`0` quota).
  - `resetLocalFilters()`: Clears age/size/outlier local filters in 1 click (`0` quota).
  - `toggleFavoriteChannel(int $channelId)`: Favorites/unfavorites a discovered channel + dispatches `toast`.

## 4. Feature Component Update (`<x-features.niches.video-card>`)
- Displays **`Novo · Xm`** pill badge automatically when `$channel->isNewChannel()` is true (applies to BOTH **Descobrir** and **Explorar Nichos**!).
- Accepts optional `:investigate-url` prop: when provided (in **Descobrir**), renders the **`Investigar Nicho →`** link button directly on the card footer.
