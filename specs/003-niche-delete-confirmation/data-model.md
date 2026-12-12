# Data Model: Saved Niche Deletion Confirmation & Trash Action

**Feature**: `003-niche-delete-confirmation` | **Storage**: SQLite (`laravel-app/database/database.sqlite`)

## Schema Impact

**Zero new database migrations required.**

- Deleting a row from `niches` cascades automatically to:
  - `video_snapshots` where `niche_id = <deleted_niche_id>` (removes cached niche search snapshots)
  - `niche_channels` where `niche_id = <deleted_niche_id>` (detaches associated competitors from this niche)
- `channels` records and their `competitor_xray` `video_snapshots` remain completely untouched.
