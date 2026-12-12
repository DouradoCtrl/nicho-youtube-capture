# Data Model: Keyword-Free Niche Discovery Radar (Descobrir)

**Feature**: `005-niche-discovery-radar` | **Storage**: SQLite (`laravel-app/database/database.sqlite`)

## Schema Changes (1 Migration)

### 1. New Table: `discovery_runs` (`App\Models\DiscoveryRun`)

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal ID |
| `market` | `string(8)` | NOT NULL | `'US'` or `'BR'` |
| `style_key` | `string(32)` | NOT NULL | Preset key (`explainers`, `recaps`, `stories`, `lists`, `documentaries`, `guides`) |
| `period_days` | `unsignedSmallInteger` | NOT NULL, default `14` | `7`, `14`, or `30` |
| `video_format` | `string(16)` | NOT NULL, default `'long'` | `'long'` (> 3 min), `'shorts'` (≤ 3 min), `'all'` |
| `video_count` | `unsignedInteger` | NOT NULL, default `0` | Stored videos matching format |
| `new_channel_count` | `unsignedInteger` | NOT NULL, default `0` | Videos from channels `< 12` months old |
| `outlier_count` | `unsignedInteger` | NOT NULL, default `0` | Videos with `views_to_subs_ratio >= 2.0` |
| `top_multiplier` | `decimal(10,2)` | NOT NULL, default `0` | Highest views/subs multiplier found |
| `last_refreshed_at` | `timestamp` | NULLABLE | UTC timestamp of latest sweep |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard timestamps |

- **Unique Composite Index**: `(market, style_key, period_days, video_format)`.

### 2. Extended Table: `channels` (`App\Models\Channel`)
- Add `channel_published_at` (`timestamp`, nullable, indexed) — UTC creation timestamp of the YouTube channel.

### 3. Extended Table: `video_snapshots` (`App\Models\VideoSnapshot`)
- Add `discovery_run_id` (`foreignId`, nullable, FK → `discovery_runs.id` ON DELETE CASCADE) + constant `SOURCE_DISCOVERY = 'discovery'`.
- Index `(discovery_run_id, is_outlier)` for fast local filtering.
