# Quickstart & Validation Guide: Competitor Search & Niche Management

**Feature**: `002-competitor-search-management` | **App Root**: `laravel-app/`

## Automated Verification

```bash
cd laravel-app
php artisan test
composer lint:check
composer types:check
npm run build
```

## Manual Validation Scenarios (`/competitors`)

1. **Direct Lookup by `@handle` or handle without `@` (1 unit)**:
   - Open `/competitors`, type `@einerd` (or `einerd` without `@`, or paste `https://www.youtube.com/@einerd/videos`) and click **Buscar Canal**.
   - Verify the channel preview card appears with avatar, subscriber count, and video count, and the QuotaMeter increments by only **1 unit**.
   - Optionally select a Saved Niche pill and click **Salvar Concorrente**; verify the card appears immediately in the grid.
2. **Free-Text Channel Search**:
   - Search a multi-word channel name (e.g., `Manhwa Recap`), verify selectable results render, and already-saved channels show a "Já salvo" badge.
3. **Three-Dot Menu (`•••`) & Move Niche Modal (0 units)**:
   - Click `•••` on any competitor card → verify options **Editar nichos** and **Remover dos favoritos**.
   - Click **Editar nichos** → change the checked niche(s) and/or notes → click **Salvar alterações**.
   - Verify the card's niche tags and top filter tabs update immediately with **0** quota increase, and verify both Light and Deep Dark modes.
