# Data Model: Competitor Similar Channels & Market Ranking

**Feature**: `004-competitor-similar-ranking` | **Storage**: SQLite (`laravel-app/database/database.sqlite`)

## Entity Relationship

```text
channels (1) ────< (N) competitor_rankings (1) ────< (N) competitor_ranking_entries
```

---

## Tables

### 1. `competitor_rankings` (`App\Models\CompetitorRanking`)

Stores one persisted market ranking snapshot per `(channel_id, market)`.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal ID |
| `channel_id` | `foreignId` | FK → `channels.id` ON DELETE CASCADE | Base competitor channel |
| `market` | `string(12)` | NOT NULL | `'GLOBAL'`, `'US'`, or `'BR'` |
| `query_used` | `string(150)` | NOT NULL | Topic query used for this market snapshot |
| `last_refreshed_at` | `timestamp` | NOT NULL | UTC timestamp of latest API fetch |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard timestamps |

- **Unique Index**: `(channel_id, market)` — ensures overwrite-in-place refresh per market tab.

---

### 2. `competitor_ranking_entries` (`App\Models\CompetitorRankingEntry`)

Stores each channel participating in a `CompetitorRanking` (including the base channel itself with `is_base_channel = true`).

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal ID |
| `competitor_ranking_id` | `foreignId` | FK → `competitor_rankings.id` ON DELETE CASCADE | Owning ranking snapshot |
| `youtube_channel_id` | `string(64)` | NOT NULL | External YouTube channel ID |
| `title` | `string(255)` | NOT NULL | Channel name |
| `custom_url` | `string(150)` | NULLABLE | Channel `@handle` |
| `thumbnail_url` | `string(512)` | NULLABLE | Channel avatar URL |
| `country` | `string(10)` | NULLABLE | ISO country code |
| `uploads_playlist_id` | `string(64)` | NULLABLE | Uploads playlist ID (for saving/X-Ray) |
| `subscriber_count` | `unsignedBigInteger` | NULLABLE | Subscriber count (`NULL` if hidden) |
| `view_count` | `unsignedBigInteger` | NOT NULL, default `0` | Total channel views |
| `video_count` | `unsignedInteger` | NOT NULL, default `0` | Total published videos |
| `avg_views_per_video` | `unsignedBigInteger` | NOT NULL, default `0` | `round(view_count / video_count)` or `0` |
| `potential_ratio` | `decimal(10,2)` | NULLABLE | `round(avg_views_per_video / subscriber_count, 2)` or `NULL` |
| `is_base_channel` | `boolean` | NOT NULL, default `false` | `true` for the competitor being benchmarked |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard timestamps |

- **Unique Index**: `(competitor_ranking_id, youtube_channel_id)`.
