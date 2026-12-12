# Phase 0 Research: Keyword-Free Niche Discovery Radar (Descobrir)

**Feature**: `005-niche-discovery-radar` | **Date**: 2026-12-12

## 1. Curated Viral Content Style Presets (Keyword-Free Mining)

- **Decision**: Map 6 curated, high-signal viral content styles to tailored `US` (EN) and `BR` (PT) YouTube search queries inside `NicheDiscoveryService`:
  1. `explainers` (**Explicações & Análises**): US → `"explained" OR "why nobody" OR "how actually works"`, BR → `"explicado" OR "a verdade sobre" OR "como funciona"`
  2. `recaps` (**Resumos & Recaps**): US → `"recap" OR "full story" OR "ending explained"`, BR → `"resumo" OR "história completa" OR "final explicado"`
  3. `stories` (**Histórias & Mistérios**): US → `"untold story" OR "dark truth" OR "mystery of"`, BR → `"história real" OR "mistério" OR "o lado sombrio"`
  4. `lists` (**Curiosidades & Listas**): US → `"top 10" OR "facts about" OR "things you missed"`, BR → `"curiosidades" OR "top 10" OR "coisas que você"`
  5. `documentaries` (**Documentários**): US → `"documentary" OR "rise and fall" OR "deep dive"`, BR → `"documentário" OR "ascensão e queda" OR "a história de"`
  6. `guides` (**Guias & Tutoriais**): US → `"complete guide" OR "beginner guide" OR "step by step"`, BR → `"guia completo" OR "como fazer" OR "passo a passo"`
- **Quota per fresh sweep**: `1` `search.list` (`maxResults=50`, `order=viewCount`, `publishedAfter=now-periodDays`) = **100 units** + `1` batched `videos.list` (50 IDs) = **1 unit** + `1` batched `channels.list` (up to 50 unique channels) = **1 unit** = **102 units total**.
- **Rationale**: Avoids mainstream mega-channel noise from `mostPopular` while letting the creator mine breakout sub-niches across 50 recent videos without needing any niche keyword upfront.

## 2. Zero-Cost Channel Creation Date (`channel_published_at`)

- **Decision**: Extract `snippet.publishedAt` from YouTube's `channels.list` response (already requested in `part=snippet,statistics,contentDetails` — **0 extra quota**) and persist it as `channel_published_at` (nullable UTC timestamp) on `channels`.
- **New Channel Helper**: `Channel::ageInMonths()` computes full elapsed months from `channel_published_at` to `now('UTC')`; `Channel::isNewChannel(int $maxMonths = 12)` flags channels created within the last 12 months with a clean **`Novo · Xm`** badge across both **Descobrir** and **Explorar Nichos**.

## 3. One-Click Bridge: `Investigar Nicho →`

- **Decision**: Implement `NicheDiscoveryService::extractTopicFromTitle(string $title): string` stripping punctuation, emojis, bracketed hype tags (`[4K]`, `(NEW)`), and generic style boilerplate (`explained`, `recap`, `top 10`, `resumo`, `documentário`) to produce a clean 2–4 word seed topic.
- **Navigation**: Links to `route('dashboard', ['qPt' => ..., 'qEn' => ...])`. `DashboardController` passes optional query params to `NicheExplorer::mount()`, pre-filling `queryPt` or `queryEn` **without** auto-executing the YouTube search so the user can review/edit the term before spending quota!
