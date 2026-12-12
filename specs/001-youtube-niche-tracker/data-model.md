# Data Model: YouTube Niche Tracker & Opportunity Analyzer

**Feature**: `001-youtube-niche-tracker` | **Storage**: SQLite (`laravel-app/database/database.sqlite`)

## Entity Relationship Overview

```text
niches (1) ────< (N) video_snapshots (N) >──── (1) channels
  │                                                 ▲
  └──────────────< niche_channels >─────────────────┘

translation_caches (standalone lookup table)
daily_quota_usages (standalone daily counter table)
```

---

## Entities & Schema

### 1. `niches` (`App\Models\Niche`)

Represents a searched or saved YouTube niche configuration along with its latest computed summary KPIs.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal identifier |
| `query_pt` | `string(150)` | NOT NULL, indexed | Normalized Portuguese search term (e.g., `resumo de manhwa`) |
| `query_en` | `string(150)` | NULLABLE | Auto-translated or user-edited English term (e.g., `manhwa recap`) |
| `period_days` | `unsignedSmallInteger` | NOT NULL, default `30` | Allowed values: `7`, `30`, `90` |
| `video_format` | `string(16)` | NOT NULL, default `'long'` | Allowed values: `'long'` (>60s), `'shorts'` (≤60s), `'all'` |
| `is_saved` | `boolean` | NOT NULL, default `false`, indexed | Whether pinned to Saved Niches workspace |
| `notes` | `text` | NULLABLE | Optional personal research notes |
| `opportunity_score` | `unsignedTinyInteger` | NOT NULL, default `0` | Composite 0–100% score (60% outlier rate + 40% market gap) |
| `outlier_rate` | `decimal(5,2)` | NOT NULL, default `0` | Percentage of scorable videos with ratio ≥ 2.0x |
| `market_gap_score` | `unsignedTinyInteger` | NOT NULL, default `0` | International vs. Brazil demand gap sub-score (0–100) |
| `avg_multiplier` | `decimal(8,2)` | NOT NULL, default `0` | Average views/subscribers multiplier across scorable videos |
| `br_video_count` | `unsignedInteger` | NOT NULL, default `0` | Count of analyzed BR videos in latest snapshot |
| `intl_video_count` | `unsignedInteger` | NOT NULL, default `0` | Count of analyzed INTL videos in latest snapshot |
| `br_avg_views` | `unsignedBigInteger` | NOT NULL, default `0` | Average views among BR videos |
| `intl_avg_views` | `unsignedBigInteger` | NOT NULL, default `0` | Average views among INTL videos |
| `last_refreshed_at` | `timestamp` | NULLABLE | UTC timestamp of latest external fetch |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard Laravel timestamps |

- **Unique Composite Index**: `(query_pt, query_en, period_days, video_format)` to deduplicate identical cached searches.
- **Relationships**:
  - `hasMany(VideoSnapshot::class)` (videos captured for this niche search)
  - `belongsToMany(Channel::class, 'niche_channels')` (associated favorite/tracked competitors)

---

### 2. `channels` (`App\Models\Channel`)

Represents a YouTube channel (competitor) discovered in search results or inspected via Competitor X-Ray.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal identifier |
| `youtube_channel_id` | `string(64)` | UNIQUE, NOT NULL | External YouTube channel ID (e.g., `UC...`) |
| `title` | `string(255)` | NOT NULL | Channel display name |
| `custom_url` | `string(150)` | NULLABLE | Channel handle (e.g., `@channelname`) |
| `thumbnail_url` | `string(512)` | NULLABLE | Channel profile avatar URL (`snippet.thumbnails`) |
| `country` | `string(10)` | NULLABLE | ISO country code from YouTube (e.g., `BR`, `US`) |
| `uploads_playlist_id` | `string(64)` | NULLABLE | Related uploads playlist ID (`UU...`) for 1-unit video fetching |
| `subscriber_count` | `unsignedBigInteger` | NULLABLE | Subscriber count (`NULL` when hidden by creator) |
| `view_count` | `unsignedBigInteger` | NOT NULL, default `0` | Total channel views |
| `video_count` | `unsignedInteger` | NOT NULL, default `0` | Total published videos |
| `weekly_upload_frequency` | `decimal(6,2)` | NULLABLE | Estimated uploads/week computed during X-Ray |
| `is_favorite` | `boolean` | NOT NULL, default `false`, indexed | Whether pinned to Favorite Competitors |
| `notes` | `text` | NULLABLE | Optional personal notes about the competitor |
| `last_xray_at` | `timestamp` | NULLABLE | UTC timestamp of last Competitor X-Ray fetch |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard Laravel timestamps |

- **Relationships**:
  - `hasMany(VideoSnapshot::class)`
  - `belongsToMany(Niche::class, 'niche_channels')`

---

### 3. `video_snapshots` (`App\Models\VideoSnapshot`)

Represents a video captured either during a Niche Search (`source = 'niche_search'`) or during a Competitor X-Ray (`source = 'competitor_xray'`). Overwritten in-place when its parent niche or channel is manually refreshed.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal identifier |
| `youtube_video_id` | `string(32)` | NOT NULL, indexed | External YouTube video ID |
| `niche_id` | `foreignId` | NULLABLE, FK → `niches.id` ON DELETE CASCADE | Present for niche search videos |
| `channel_id` | `foreignId` | NOT NULL, FK → `channels.id` ON DELETE CASCADE | Owning YouTube channel |
| `source` | `string(24)` | NOT NULL, indexed | `'niche_search'` or `'competitor_xray'` |
| `market` | `string(8)` | NULLABLE, indexed | `'BR'` or `'INTL'` (for niche search videos) |
| `title` | `string(255)` | NOT NULL | Video title |
| `thumbnail_url` | `string(512)` | NULLABLE | Video thumbnail URL (`snippet.thumbnails.high/medium`) |
| `duration_seconds` | `unsignedInteger` | NOT NULL, default `0` | Parsed ISO 8601 duration in seconds |
| `is_short` | `boolean` | NOT NULL, default `false`, indexed | `true` when `duration_seconds <= 60` |
| `view_count` | `unsignedBigInteger` | NOT NULL, default `0` | Video view count at snapshot time |
| `like_count` | `unsignedBigInteger` | NOT NULL, default `0` | Video like count at snapshot time |
| `views_to_subs_ratio` | `decimal(10,2)` | NULLABLE | `view_count / channel.subscriber_count` (`NULL` if subs is 0 or hidden) |
| `is_outlier` | `boolean` | NOT NULL, default `false`, indexed | `true` when `views_to_subs_ratio >= 2.0` |
| `published_at` | `timestamp` | NOT NULL, indexed | Video publication timestamp stored strictly in **UTC** |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard Laravel timestamps |

- **Indexes**:
  - `(niche_id, market, is_outlier)` for instant local filtering/sorting on Niche Search results.
  - `(channel_id, source, published_at)` for instant Competitor X-Ray schedule aggregation.

---

### 4. `niche_channels` (Pivot Table)

Links favorite competitors to one or more saved niches for workspace organization.

| Column | Type | Constraints |
|---|---|---|
| `niche_id` | `foreignId` | FK → `niches.id` ON DELETE CASCADE |
| `channel_id` | `foreignId` | FK → `channels.id` ON DELETE CASCADE |
| `created_at` | `timestamp` | NOT NULL |

- **Primary Key**: `(niche_id, channel_id)`

---

### 5. `translation_caches` (`App\Models\TranslationCache`)

Caches automatic PT-BR → EN translations locally so repeated niche terms never re-call the external translation API.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal identifier |
| `source_text` | `string(150)` | UNIQUE, NOT NULL | Lowercased, trimmed PT-BR query |
| `source_lang` | `string(10)` | NOT NULL, default `'pt'` | Source language code |
| `target_lang` | `string(10)` | NOT NULL, default `'en'` | Target language code |
| `translated_text` | `string(150)` | NOT NULL | Translated EN query |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard Laravel timestamps |

---

### 6. `daily_quota_usages` (`App\Models\DailyQuotaUsage`)

Tracks estimated daily YouTube Data API v3 unit consumption locally (resetting automatically per calendar date).

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `integer` | PK, auto-increment | Internal identifier |
| `usage_date` | `date` | UNIQUE, NOT NULL | Calendar date (`YYYY-MM-DD`, `America/Sao_Paulo`) |
| `units_used` | `unsignedInteger` | NOT NULL, default `0` | Cumulative estimated units consumed today |
| `daily_limit` | `unsignedInteger` | NOT NULL, default `10000` | Daily quota ceiling for display |
| `search_calls` | `unsignedInteger` | NOT NULL, default `0` | Count of `search.list` calls today |
| `detail_calls` | `unsignedInteger` | NOT NULL, default `0` | Count of 1-unit calls (`videos`, `channels`, `playlistItems`) today |
| `created_at` / `updated_at` | `timestamp` | NOT NULL | Standard Laravel timestamps |

---

## Validation & State Transition Rules

1. **Niche Search Refresh (Overwrite In-Place)**:
   - On manual Refresh of an existing `Niche`, delete existing `video_snapshots` where `niche_id = $niche->id` and `source = 'niche_search'`, insert the new snapshot set, recompute KPIs (`opportunity_score`, `outlier_rate`, `market_gap_score`, `avg_multiplier`, counts/averages), and update `last_refreshed_at = now('UTC')`.
2. **Competitor X-Ray Refresh (Overwrite In-Place)**:
   - On manual Refresh of an existing `Channel`, delete existing `video_snapshots` where `channel_id = $channel->id` and `source = 'competitor_xray'`, insert the latest uploads (up to 50), recompute `weekly_upload_frequency`, and update `last_xray_at = now('UTC')`.
3. **Outlier & Zero-Subscriber Safety**:
   - If `channel.subscriber_count` is `NULL` or `<= 0`, set `views_to_subs_ratio = NULL` and `is_outlier = false`.
   - Never divide by zero; exclude `NULL` ratios from numeric averages (`avg_multiplier`, `outlier_rate` denominator).
4. **Timezone Conversion**:
   - `video_snapshots.published_at` is ALWAYS persisted in UTC and converted to `America/Sao_Paulo` only when aggregating/displaying posting-schedule charts and timestamps in the UI.
