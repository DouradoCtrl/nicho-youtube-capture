# Quickstart & Validation Guide: YouTube Niche Tracker

**Feature**: `001-youtube-niche-tracker` | **App Root**: `laravel-app/`

## Prerequisites

- PHP 8.3+ with `pdo_sqlite` and `sqlite3` extensions (installed via Herd Lite / `php.new`)
- Composer 2+ and Node.js 20+ (for Tailwind CSS / Vite asset bundling)
- A Google Cloud **YouTube Data API v3** key (free tier: 10,000 units/day)

## Setup & Run Commands

From the repository root:

```bash
cd laravel-app
```

1. **Configure Environment**:
   Add your YouTube API key to `laravel-app/.env`:
   ```env
   YOUTUBE_API_KEY=your_youtube_data_api_v3_key_here
   YOUTUBE_DAILY_QUOTA_LIMIT=10000
   ```
2. **Database Setup (SQLite)**:
   ```bash
   php artisan migrate
   ```
3. **Run Quality Gates & Automated Tests (uses in-memory SQLite + `Http::fake()`, 0 live quota consumed)**:
   ```bash
   php artisan test
   composer lint:check
   composer types:check
   ```
   Optional coverage report (requires PCOV or Xdebug):
   ```bash
   php artisan test --coverage --min=80
   ```
4. **Start Local Development Server**:
   ```bash
   composer dev
   ```
   Open `http://127.0.0.1:8000` in your browser (no login required).

---

## End-to-End Validation Scenarios

Validate against [spec.md](file:///home/dourado-dev/Documentos/git-projects/nicho-youtube-capture/specs/001-youtube-niche-tracker/spec.md), [data-model.md](file:///home/dourado-dev/Documentos/git-projects/nicho-youtube-capture/specs/001-youtube-niche-tracker/data-model.md), and [ui-and-routes.md](file:///home/dourado-dev/Documentos/git-projects/nicho-youtube-capture/specs/001-youtube-niche-tracker/contracts/ui-and-routes.md):

1. **Scenario 1 — Niche Search, Translation & Cache (US1 / US2)**:
   - Open `/`, enter `resumo de manhwa`, keep `30 days` and `Longos (> 60s)` default, and submit.
   - Verify an editable English query is auto-filled, Brazil and International video lists render with thumbnails/avatars, views-to-subscribers ratios (`>= 2.0x` badged as Outlier), and the black hero card displays the `Opportunity Score (0–100%)` with yellow accent indicator.
   - Verify the daily quota meter in the header/sidebar increments (~202 units).
   - Toggle "Outliers only" and change sort order; verify instant re-render and **0** increase in the quota meter.
   - Edit the English query to `manhwa recap` and re-run; verify updated international results.

2. **Scenario 2 — Competitor X-Ray & BRT Schedule (US3)**:
   - Click any channel from the search results to open `/competitors/{channel}`.
   - Verify channel KPIs, weekly upload frequency, top recent videos with thumbnails, and day-of-week / hour-of-day posting charts converted to Brasília time (`America/Sao_Paulo`).
   - Reload the page and verify **0** additional quota units are consumed until clicking **Refresh**.

3. **Scenario 3 — Saved Niches & Favorite Competitors (US4)**:
   - Save the niche and favorite a competitor channel.
   - Navigate to `/niches` and `/competitors`; verify saved records and cached KPIs load instantaneously without external API calls.

4. **Scenario 4 — Graceful Degradation (Edge Cases)**:
   - Temporarily remove `YOUTUBE_API_KEY` from `.env` (or simulate quota exhaustion in tests); verify a clear setup/quota notice appears while `/niches`, `/competitors`, and previously cached searches remain 100% browsable.
