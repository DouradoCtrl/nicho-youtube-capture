# Quickstart & Validation Guide: Keyword-Free Niche Discovery Radar

**Feature**: `005-niche-discovery-radar` | **App Root**: `laravel-app/`

## Setup & Quality Gates

```bash
cd laravel-app
php artisan migrate
php artisan test
composer lint:check
composer types:check
npm run build
```

## End-to-End Validation Scenarios

1. **Keyword-Free Discovery Sweep (`/discover`)**:
   - Click **Descobrir** in the top nav bar.
   - Select `US`, `Explicações & Análises`, `14 dias`, `Longos (> 3 min)` and click **Garimpar**.
   - Verify ~102 quota units used, KPI summary cards populate, and video cards render with thumbnails, avatars, outlier badges, and **`Novo · Xm`** badges on channels `< 12` months old.
2. **Zero-Quota Local Filtering**:
   - Switch **Idade do canal** (`< 6 meses`, `< 1 ano`), **Máx. inscritos** (`< 50k`), **Apenas Outliers**, and sort by **Canal Mais Novo**; verify instant re-render with **0** quota increase.
3. **One-Click Bridge (`Investigar Nicho →`)**:
   - Click **Investigar Nicho →** on any discovered video → verify navigation to **Explorar Nichos** (`/`) with the extracted topic pre-filled and **0** automatic quota spent.
4. **Explorar Nichos Bonus**:
   - Run/refresh a niche search in **Explorar Nichos** and confirm newly created channels also display the **`Novo · Xm`** badge.
