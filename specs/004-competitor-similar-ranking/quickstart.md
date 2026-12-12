# Quickstart & Validation Guide: Competitor Similar Channels & Market Ranking

**Feature**: `004-competitor-similar-ranking` | **App Root**: `laravel-app/`

## Setup & Verification Commands

```bash
cd laravel-app
php artisan migrate
php artisan test
composer lint:check
composer types:check
npm run build
```

## End-to-End Validation Scenarios

1. **From `/competitors` (`•••` → Ranking de Similares)**:
   - Open `/competitors`, click `•••` on a competitor card → click **Ranking de Similares**.
   - Verify the wide blurred-backdrop modal opens with an editable suggested query and `Global | US | BR` tabs without burning quota automatically.
   - Click **Consultar Global** → verify ~101 quota units used, ranked list `#1..#N` appears with the base channel highlighted as **Este canal**, and switching sort (`Média de Views/Vídeo`, `Inscritos`, `Potencial`) reorders locally with **0** quota.
   - Click **+ Salvar** on a similar channel → verify toast, `Já salvo` badge, and inherited niche tags.
2. **From `/competitors/{channel}` (Raio-X right-column card)**:
   - Open `/competitors/{channel}` for that same channel → verify **Posição no Ranking** displays `#N de M` with the horizontal position bar and `Global` badge immediately with **0** external requests.
   - Open `/competitors/{channel}` for a channel with no ranking yet → verify **Consultar Ranking** button appears with **0** automatic API calls.
3. **Cleanup on Remove**:
   - Remove a competitor via `/competitors` double-check modal → verify its stored rankings are cleared cleanly.
