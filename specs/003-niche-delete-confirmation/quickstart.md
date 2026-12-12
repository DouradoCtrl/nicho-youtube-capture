# Quickstart & Validation Guide: Saved Niche Deletion Confirmation

**Feature**: `003-niche-delete-confirmation` | **App Root**: `laravel-app/`

## Automated Verification

```bash
cd laravel-app
php artisan test --filter=SavedNichesTest
composer lint:check
composer types:check
npm run build
```

## Manual Validation Scenarios (`/niches`)

1. Open `/niches` and verify each saved niche card shows a circular trash-can icon button (no "Excluir" text).
2. Click the trash icon → verify the blurred-backdrop modal **Excluir Nicho?** opens showing the niche name and the concise warning about competitors losing this niche tag and cached niche data requiring YouTube API quota to re-fetch.
3. Click **Cancelar** (or press `ESC`) → verify the niche remains intact.
4. Reopen the modal and click **Sim, excluir** → verify the niche is removed, a floating toast confirms deletion, and any previously linked competitor remains in `/competitors` without that niche tag.
