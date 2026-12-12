# Feature Specification: Keyword-Free Niche Discovery Radar (Descobrir)

**Feature Branch**: `005-niche-discovery-radar`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "Nova aba separada 'Descobrir' (/discover) para minerar nichos novos sem precisar digitar palavra-chave previamente (sem alterar o fluxo atual do Explorar Nichos): escolher mercado (US ou BR), estilo/formato viral pronto (Explicações & Análises, Resumos & Recaps, Histórias & Mistérios, Curiosidades & Listas, Documentários, Guias & Tutoriais), período (7, 14 ou 30 dias) e duração (Longos > 3 min, Shorts <= 3 min ou Todos); persistir resultados localmente no SQLite com botão manual Atualizar (0 cota nos filtros locais); filtrar localmente por idade do canal (Canais novos < 6 meses, < 1 ano ou Qualquer idade), tamanho máximo do canal (< 10k, < 50k, < 100k inscritos ou Qualquer tamanho) e Apenas Outliers (>= 2x); exibir selo 'Canal Novo' usando a data de criação do canal (tanto no Descobrir quanto nos cards do Explorar Nichos); botão 'Investigar Nicho →' em qualquer vídeo descoberto para abrir direto no Explorar Nichos com o tema pré-preenchido, além de atalhos para Raio-X e Favoritar."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Keyword-Free Discovery by Market & Content Style (Priority: P1)

As a content creator looking for fresh YouTube niches I have not thought of yet, I want a dedicated **Descobrir** tab in the top navigation where I pick a target market (**US** or **BR**), a proven viral content style (such as *Explicações & Análises*, *Resumos & Recaps*, *Histórias & Mistérios*, *Curiosidades & Listas*, *Documentários*, or *Guias & Tutoriais*), a recency window (`7`, `14`, or `30` days), and a video format (`Longos > 3 min`, `Shorts ≤ 3 min`, or `Todos`)—without typing any topic keyword—so I can uncover unexpected breakout videos and sub-niches.

**Why this priority**: Solves the cold-start discovery problem ("I don't know which niche keyword to search yet") without modifying or complicating the existing **Explorar Nichos** keyword-validation workflow.

**Independent Test**: Open the **Descobrir** tab, select `US`, *Explicações & Análises*, `14 dias`, and `Longos (> 3 min)`, run discovery, verify matching breakout videos with thumbnails, channel avatars, channel age badges, subscriber counts, and outlier ratios are displayed and persisted locally, and confirm revisiting the exact same discovery parameters loads from local storage with **0** external requests until clicking **↻ Atualizar**.

**Acceptance Scenarios**:

1. **Given** the user navigates via the top pill bar, **When** they look at the navigation tabs, **Then** they see a dedicated **Descobrir** tab alongside **Explorar Nichos**, **Nichos Salvos**, and **Concorrentes**.
2. **Given** the user is on the **Descobrir** screen, **When** they select a market (`US` or `BR`), a content style preset, a period (`7`, `14`, or `30` days), and a duration format (`Longos > 3 min` default, `Shorts ≤ 3 min`, or `Todos`) and click **Garimpar**, **Then** the system fetches recent breakout videos matching that style, enriches them with video/channel stats (including channel creation date), persists the snapshot locally, and updates the daily quota indicator.
3. **Given** a discovery run for the same `(market, style, period, format)` already exists locally, **When** the user selects that combination again, **Then** the stored results load immediately with **0** external requests and show the last-updated timestamp plus a manual **↻ Atualizar** button.

---

### User Story 2 - Local Filtering by Channel Age ("Canal Novo"), Channel Size & Outliers (Priority: P2)

As a creator hunting for low-competition opportunities rather than established mega-channels, I want to filter discovered videos locally (0 extra quota) by **channel age** (e.g., created `< 6 months`, `< 1 year`, or any), **maximum subscriber count** (e.g., `< 10k`, `< 50k`, `< 100k`, or any), and **Outliers only (`≥ 2x`)**, and clearly see a **Canal Novo** badge whenever a recently created channel is gaining strong views—both in **Descobrir** and across video cards in **Explorar Nichos**.

**Why this priority**: A brand-new channel (< 6–12 months old) with modest subscribers achieving high views is the strongest organic signal that a sub-niche is currently underserved and actively pushed by the recommendation algorithm.

**Independent Test**: On a populated **Descobrir** result set, toggle the local filters (`< 6 meses`, `< 50k inscritos`, `Apenas Outliers`), confirm the list narrows instantaneously with **0** external requests, verify new channels display a **Canal Novo** badge (showing age in months), and confirm video cards in **Explorar Nichos** also display the **Canal Novo** badge for recently created channels.

**Acceptance Scenarios**:

1. **Given** a discovery snapshot is loaded in **Descobrir**, **When** the user changes the **Idade do canal** filter (`Qualquer`, `< 6 meses`, `< 1 ano`), **Tamanho do canal** filter (`Qualquer`, `< 10k`, `< 50k`, `< 100k`), **Apenas Outliers (≥ 2x)** toggle badge, or sort order (`Maior Ratio`, `Mais Views`, `Canal Mais Novo`), **Then** the grid filters and reorders immediately using local data with **0** external quota consumed.
2. **Given** a channel was created within the last 12 months, **When** its video card renders in **Descobrir** or **Explorar Nichos**, **Then** it displays a clear **Canal Novo** badge (e.g., `Canal Novo · 4m`).
3. **Given** a channel's creation date is missing or older than 12 months, **When** its card renders, **Then** no **Canal Novo** badge is shown and age-based filters exclude unknown-age channels cleanly without errors.

---

### User Story 3 - One-Click Bridge to Keyword Validation ("Investigar Nicho →") & Competitor Actions (Priority: P3)

As a creator who just spotted an intriguing breakout video in **Descobrir**, I want a one-click **Investigar Nicho →** button on every discovered video card that extracts a clean suggested topic query and opens **Explorar Nichos** pre-filled with that term (ready for full BR vs. International comparison), along with direct **☆ Favoritar** and **Raio-X →** actions on the channel.

**Why this priority**: Connects passive discovery directly to deep niche validation and competitor tracking, completing the full research loop from zero-idea mining to validated production decision.

**Independent Test**: Click **Investigar Nicho →** on a discovered video card, confirm the app navigates to **Explorar Nichos** with the suggested topic pre-filled in the search field (without automatically burning quota until the user confirms or adjusts it), and confirm **☆ Favoritar** and **Raio-X →** work directly from discovered cards.

**Acceptance Scenarios**:

1. **Given** the user spots an interesting breakout video in **Descobrir**, **When** they click **Investigar Nicho →**, **Then** the user is navigated to **Explorar Nichos** with the extracted niche topic pre-filled in the appropriate query input (PT-BR for BR videos, or EN for US videos) ready to review/edit and run the full BR vs. International analysis.
2. **Given** the user wants to track the creator directly from **Descobrir**, **When** they click **☆ Favoritar** or **Raio-X →**, **Then** the channel is toggled as a Favorite Competitor (with floating toast confirmation) or opens its Competitor X-Ray page immediately.

---

### Edge Cases

- **All discovered videos filtered out by strict local filters**: If combining `< 6 meses` + `< 10k inscritos` + `Apenas Outliers` yields 0 matches, display a clean empty state with a one-click **Limpar filtros** button (0 quota).
- **Hidden subscriber count or missing channel creation date**: Ratio displays as `N/A` (no division-by-zero), and channels with hidden subscribers are safely excluded when a numeric subscriber ceiling filter is active.
- **Missing API key or exhausted quota**: Display a clear alert while keeping previously saved discovery snapshots browsable and filterable offline/locally.
- **Shorts vs. Long-form cutoff**: Enforce the exact same 3-minute (`180s`) Shorts threshold already established across the application.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The top pill navigation MUST include a **Descobrir** tab (`/discover`) alongside **Explorar Nichos**, **Nichos Salvos**, and **Concorrentes**, leaving the existing **Explorar Nichos** flow intact.
- **FR-002**: The **Descobrir** screen MUST allow keyword-free discovery by selecting: **Market** (`US` or `BR`), **Content Style Preset** (*Explicações & Análises*, *Resumos & Recaps*, *Histórias & Mistérios*, *Curiosidades & Listas*, *Documentários*, *Guias & Tutoriais*), **Period** (`7`, `14`, or `30` days), and **Format** (`Longos > 3 min` [default], `Shorts ≤ 3 min`, or `Todos`).
- **FR-003**: Running a discovery fetch MUST persist the snapshot locally keyed by `(market, style, period_days, video_format)` with a last-updated timestamp so re-selecting a previously fetched combination loads instantaneously with **0** external requests, while offering a manual **↻ Atualizar** action (overwrite in-place).
- **FR-004**: Channel ingestion across the application MUST capture and persist each channel's creation date (`publishedAt` from channel metadata) at **0** additional quota cost.
- **FR-005**: The **Descobrir** screen MUST provide zero-quota local filters using selectable badges/controls: **Idade do canal** (`Qualquer`, `< 6 meses`, `< 1 ano`), **Máx. inscritos** (`Qualquer`, `< 10k`, `< 50k`, `< 100k`), **Apenas Outliers (`≥ 2x`)** toggle badge, and local sorting (`Maior Ratio`, `Mais Views`, `Canal Mais Novo`).
- **FR-006**: Video cards in both **Descobrir** and **Explorar Nichos** MUST display a **Canal Novo** badge (with channel age in months, e.g., `Novo · 4m`) whenever the channel was created within the last 12 months.
- **FR-007**: Every video card in **Descobrir** MUST provide a one-click **Investigar Nicho →** link that opens **Explorar Nichos** pre-filled with a clean extracted topic term from the video's title (letting the user review/adjust before spending search quota), plus **☆ Favoritar** (with floating toast) and **Raio-X →** actions.
- **FR-008**: The **Descobrir** dashboard MUST display concise summary KPIs for the active snapshot (total videos analyzed, count of new channels `< 12m`, outlier count, and top outlier multiplier) using the existing reusable `<x-ui.*>` component library in both Light Mode and Deep Dark Mode (`#08090A` / `#111214` / `#FFE171` / `#FF7162`).

### Key Entities

- **DiscoveryRun (new)**: Represents a persisted keyword-free discovery snapshot uniquely identified by `(market, style_key, period_days, video_format)` with summary metrics (`video_count`, `new_channel_count`, `outlier_count`, `top_multiplier`) and `last_refreshed_at`.
- **Channel (extended)**: Adds `channel_published_at` (nullable UTC timestamp) storing the YouTube channel's creation date for age calculation and **Canal Novo** badging.
- **VideoSnapshot (extended)**: Supports `source = 'discovery'` and optional `discovery_run_id` linking discovered videos to their `DiscoveryRun`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A user can run a keyword-free discovery sweep in under 15 seconds (~102 quota units) and immediately filter by channel age (`< 6m` / `< 1y`), max subscribers, and outliers with **0** additional external requests.
- **SC-002**: Re-selecting any previously run `(market, style, period, format)` combination loads from local storage in under 500ms with **0** external API calls.
- **SC-003**: 100% of channels created within the last 12 months display an accurate **Canal Novo** badge in both **Descobrir** and **Explorar Nichos**, with 0 errors when creation date is absent.
- **SC-004**: Clicking **Investigar Nicho →** opens **Explorar Nichos** pre-filled with a clean topic query in 1 click without automatically consuming external search quota.
- **SC-005**: The entire **Descobrir** screen renders cleanly in both Light Mode and Deep Dark Mode using reusable UI components.

## Assumptions

- **Style presets map to proven viral title patterns**: Each preset maps internally to curated market-appropriate search patterns (English patterns for `US`, Portuguese patterns for `BR`) so the user never has to invent a niche keyword while avoiding mainstream `mostPopular` mega-channel noise.
- **New channel threshold**: A channel created within the last **12 months** is badged as **Canal Novo**, with local filters offering both `< 6 meses` (ultra-new) and `< 1 ano`.
- **Quota per fresh discovery run**: ~102 units (`1` search call = 100 units + `1` batched `videos.list` = 1 unit + `1` batched `channels.list` = 1 unit), analyzing up to 50 candidate videos per sweep.
