# Data Model: Competitor Channel Search & Niche Category Management

**Feature**: `002-competitor-search-management` | **Storage**: SQLite (`laravel-app/database/database.sqlite`)

## Schema Impact

**Zero new database migrations required.** This feature builds directly on the existing tables created in `001-youtube-niche-tracker`:

- `channels` (`App\Models\Channel`): Stores upserted competitor channels with `youtube_channel_id` (unique), `title`, `custom_url`, `thumbnail_url`, `country`, `uploads_playlist_id`, `subscriber_count`, `view_count`, `video_count`, `is_favorite`, and `notes`.
- `niches` (`App\Models\Niche`): Saved niches (`is_saved = true`) serve as the selectable category tags.
- `niche_channels`: Existing many-to-many pivot (`niche_id`, `channel_id`).

## Repository Operations Added (`App\Repositories\ChannelRepository`)

- `syncNiches(Channel $channel, array $nicheIds): void` — atomically synchronizes `niche_channels` (`$channel->niches()->sync($nicheIds)`), supporting:
  - Moving a competitor from one niche to another
  - Assigning multiple niches
  - Removing all niche tags (empty array `[]`) while keeping `is_favorite = true`
- `getFavoriteYouTubeIds(): array` — returns `youtube_channel_id` values of currently favorited channels so search results can immediately mark already-saved channels without duplicates.
