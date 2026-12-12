# Feature Specification: Competitor Similar Channels & Market Ranking

**Feature Branch**: `004-competitor-similar-ranking`

**Created**: 2026-12-12

**Status**: Implemented

## Refinements Applied

- Replaced separate per-tab initial fetches with a **single Global lookup** (up to 25 similar channels + base channel, ~101 units) persisted in SQLite, automatically populating the **Global**, **US**, and **BR** tabs via instant local country filtering (`0` extra quota when switching tabs).
- Added optional per-market enrichment (**+ Buscar mais em BR** / **+ Buscar mais em US**, +101 units only on explicit click) that merges regionally targeted channels into the existing SQLite snapshot without erasing channels from other markets.

**Input**: User description: "Adicionar feature 'Ranking de Similares' para concorrentes (compatível com Light Mode e Deep Dark #08090A/#111214/#FFE171/#FF7162) com dois pontos de entrada compartilhando o mesmo armazenamento persistido em SQLite (0 cota no reuso): (1) nova opção 'Ranking de Similares' no menu de 3 pontos (•••) dos cards em /competitors que abre um modal amplo com fundo desfocado (backdrop-blur-md); e (2) novo card 'Posição no Ranking' na coluna direita do Raio-X (/competitors/{channel}) que, quando ainda não consultado, exibe botão 'Consultar Ranking' (0 cota automática) e, quando já existe ranking salvo no SQLite, dá ênfase visual à posição do próprio canal (ex.: #2 de 15 com barra de posição estilo Your Rank e resumo das posições por mercado já consultado BR/US/Global) + botão 'Ver ranking completo' abrindo o mesmo modal. O modal possui 3 abas de mercado sob demanda (Global, US, BR — consultando ~101 unidades apenas quando a aba ainda não existe no SQLite), inclui o próprio canal base no cálculo para posição real (destacado como 'Este canal'), botão manual 'Atualizar' por aba, termo de busca sugerido automaticamente pelo nicho associado ao canal (ou nome/títulos se sem nicho) com campo editável, ordenação local (Média de Views/Vídeo, Inscritos ou Potencial), botão '+ Salvar' (com proteção 'Já salvo' herdando os nichos do canal base) e atalho para Raio-X."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - On-Demand Similar Channels Ranking Modal from Competitors Menu (Priority: P1)

As a content creator analyzing a competitor channel, I want to click **Ranking de Similares** in the three-dot (`•••`) menu on any competitor card to open a wide, blurred-backdrop ranking modal with three on-demand market tabs (**Global**, **US**, **BR**) so I can discover and rank channels creating the same style of content while conserving daily external quota.

**Why this priority**: Discovering sibling competitors across Global, US, and Brazil markets—and ranking them by real performance—directly accelerates niche benchmarking and competitor discovery.

**Independent Test**: Open `/competitors`, click `••• → Ranking de Similares` on a competitor card, verify the wide blurred-backdrop modal opens with an auto-suggested editable search query (derived from the channel's niche or title/videos), fetch a market tab (e.g., `Global`), verify the ranked list includes the base channel highlighted as "Este canal", switch sorting locally with 0 external calls, reopen the modal and verify 0 external calls are made for already-stored tabs, and save a discovered channel with inherited niche tags.

**Acceptance Scenarios**:

1. **Given** the user is on the Competitors page, **When** they click `•••` on a competitor card, **Then** the dropdown displays **Ranking de Similares** alongside **Editar nichos** and **Remover dos favoritos**.
2. **Given** the user clicks **Ranking de Similares**, **When** the wide blurred-backdrop modal opens, **Then** it displays the base channel's identity, an editable topic query pre-filled from the channel's associated niche (or extracted from its name/recent video titles when no niche is assigned), and three market tabs (**Global**, **US**, **BR**).
3. **Given** no ranking has been consulted yet for this channel, **When** the user clicks **Consultar Ranking Global**, **Then** the system performs a single Global lookup (~101 units, up to 25 similar channels + base channel), persists the snapshot locally, automatically populates the **Global**, **US**, and **BR** tabs via local country filtering, highlights the base channel as **Este canal**, and updates the daily quota indicator.
4. **Given** a Global ranking is already stored locally, **When** the user switches between **Global**, **US**, and **BR** tabs or changes the sort order (**Média de Views/Vídeo**, **Inscritos**, or **Potencial**), **Then** the list filters and re-ranks instantaneously from local storage with **0** external requests and displays the last-updated timestamp.
5. **Given** the user is viewing the **US** or **BR** tab and wants more regional channels, **When** they click **+ Buscar mais em US** or **+ Buscar mais em BR**, **Then** the system runs a targeted regional lookup (+101 units) and merges the newly discovered channels into the existing local snapshot without erasing channels from other markets.
6. **Given** the user wants fresher data or refines the editable search query, **When** they click **↻ Atualizar** (or **Refinar Busca Global**), **Then** the system fetches a fresh Global snapshot, overwrites the stored ranking in-place, and updates the timestamp.
7. **Given** a discovered channel appears in the ranking list, **When** the user clicks **+ Salvar**, **Then** the channel is saved to Favorite Competitors inheriting the base channel's associated niche tags, its button switches to **Já salvo**, and a floating toast confirms the save; each channel also offers a direct link to open its **Raio-X**.

---

### User Story 2 - Rank Position Highlight Card on Competitor X-Ray (Priority: P2)

As a content creator inspecting a competitor's X-Ray view, I want a dedicated **Posição no Ranking** card in the right-hand bento column that emphasizes where this channel ranks among similar channels (with a visual rank progress bar and quick summary across consulted markets) without automatically consuming external quota on page load, and lets me open the full ranking modal in one click.

**Why this priority**: Seeing immediately whether a competitor is `#1` or `#12` in its market contextualizes all X-Ray metrics (views, posting frequency, schedule) while sharing 100% of the locally stored ranking data from User Story 1.

**Independent Test**: Open `/competitors/{channel}` for a channel with no stored ranking and verify **0** external calls occur and the card shows a **Consultar Ranking** button; then consult a market tab, reload `/competitors/{channel}`, verify the card emphasizes the channel's rank (e.g., `#2 de 15`), renders the horizontal position bar and consulted market badges (`BR`/`US`/`Global`) with **0** external calls, and opens the full ranking modal on **Ver ranking completo**.

**Acceptance Scenarios**:

1. **Given** the user opens `/competitors/{channel}` for a channel that has never had a similar-channels ranking consulted, **When** the page loads, **Then** the right-hand **Posição no Ranking** card displays a clean empty state with a **Consultar Ranking** button and consumes **0** external quota automatically.
2. **Given** at least one market tab (`Global`, `US`, or `BR`) has a stored ranking for this channel (consulted either from `/competitors` or from the X-Ray screen), **When** `/competitors/{channel}` loads, **Then** the **Posição no Ranking** card prominently displays the channel's exact rank (e.g., `#2` of `15`), a horizontal visual position bar highlighting its standing relative to `#1`, compact rank summaries for each consulted market (`BR`, `US`, `Global`), and a **Ver ranking completo** button—all with **0** external requests.
3. **Given** the user clicks **Consultar Ranking** or **Ver ranking completo** on the X-Ray card, **When** triggered, **Then** the same wide blurred-backdrop ranking modal opens, and any newly fetched or refreshed market tab immediately updates the X-Ray card's rank display upon closing.

---

### Edge Cases

- **Channel with zero videos or hidden subscribers**: When computing `Média de Views/Vídeo` (`view_count / video_count`) or `Potencial` (`avg_views / subscriber_count`), zero or hidden values MUST safely resolve to `0` or `N/A` without division-by-zero errors.
- **Channel with no associated niche and no X-Ray videos**: The auto-suggested query MUST gracefully fall back to the channel's display title so the user always has a sensible editable starting term.
- **Empty search results for a market**: If a market tab returns no other similar channels, the base channel still appears cleanly with a friendly notice suggesting the user refine the editable search term.
- **Quota exhausted or missing credentials**: If an external lookup fails due to missing credentials or exhausted daily quota, the modal displays a clear error alert while keeping any previously stored market tabs 100% browsable and sortable.
- **Deleting a competitor from favorites**: Removing a competitor from favorites MUST also clear its stored similar-channel rankings so re-adding the channel later starts completely fresh.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The three-dot (`•••`) dropdown menu on each competitor card in `/competitors` MUST include a **Ranking de Similares** action that opens a wide, blurred-backdrop ranking modal.
- **FR-002**: The Competitor X-Ray page (`/competitors/{channel}`) MUST include a **Posição no Ranking** card in the right-hand column that NEVER auto-fetches on page load: when no ranking is stored locally, it MUST show a **Consultar Ranking** button; when at least one market ranking is stored locally, it MUST prominently display the base channel's rank position (e.g., `#2 de 15`), a horizontal visual rank bar, compact rank badges for consulted markets (`Global`, `US`, `BR`), and a **Ver ranking completo** button.
- **FR-003**: Both entry points MUST share the exact same persistent local ranking storage and modal experience so any market tab fetched in one screen is immediately available in the other with **0** extra external requests.
- **FR-004**: The ranking modal MUST perform a **single Global external lookup** (~101 units, fetching up to 25 similar channels + base channel) persisted in SQLite, automatically populate the **Global**, **US**, and **BR** tabs via local country filtering (`0` extra quota when switching tabs), and provide an optional **+ Buscar mais em BR** / **+ Buscar mais em US** action (+101 units) that merges additional regionally targeted channels into the existing local snapshot without discarding previously stored channels.
- **FR-005**: The ranking modal MUST auto-suggest an editable topic query derived from the base channel's associated saved niche (falling back to the channel's recent video keywords or channel title when no niche is assigned), adapting language appropriately when querying `BR` vs. `US`/`Global`.
- **FR-006**: Every market ranking MUST include the base channel itself in the ranked set (visually highlighted as **Este canal**) so its real rank position `#1..#N` is always computed accurately alongside discovered similar channels.
- **FR-007**: Users MUST be able to sort any loaded market ranking locally (**0** external requests) by **Média de Views/Vídeo** (default), **Inscritos**, or **Potencial** (`avg_views / subscribers`), dynamically recalculating `#1..#N` positions.
- **FR-008**: Each discovered channel row in the modal MUST display rank `#N`, avatar, channel name, country badge, subscriber count, average views per video, potential multiplier, a **+ Salvar** button (marking already-favorited channels as **Já salvo** and inheriting the base channel's niche tags when saved), and a direct link to its **Raio-X**.
- **FR-009**: The modal MUST provide a manual **↻ Atualizar** action that overwrites the stored Global snapshot in-place with fresh external data and updates the timestamp, while keeping **+ Buscar mais em BR** / **+ Buscar mais em US** additive (merge).
- **FR-010**: Removing a competitor from favorites MUST also clear its persisted similar-channel rankings.
- **FR-011**: All new components (wide modal, X-Ray rank position card, rank progress bar) MUST follow the reusable UI library pattern and support both Light Mode and Deep Dark Mode (`#08090A` / `#111214` / `#FFE171` / `#FF7162`).

### Key Entities

- **CompetitorRanking (new)**: Represents a persisted similar-channel ranking snapshot for a base `Channel` in a specific `market` (`GLOBAL`, `US`, `BR`), storing the `query_used`, `last_refreshed_at`, and its ranked channel entries.
- **CompetitorRankingEntry (new)**: Represents a single channel entry inside a `CompetitorRanking` (external channel ID, title, handle, avatar URL, country, subscriber count, total views, video count, computed `avg_views_per_video`, computed `potential_ratio`, and `is_base_channel` flag).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Opening `/competitors/{channel}` or reopening an already-consulted market tab in the ranking modal triggers **0** external requests and loads in under 500ms.
- **SC-002**: Consulting a single market tab on demand consumes minimal quota (~101 units) without fetching unvisited market tabs.
- **SC-003**: 100% of consulted market rankings accurately include and highlight the base channel's real `#N` position across all three sort modes (`Média de Views/Vídeo`, `Inscritos`, `Potencial`) with 0 division-by-zero errors.
- **SC-004**: Saving a discovered similar channel from the modal adds it to Favorite Competitors with inherited niche tags in 1 click without creating duplicate channel records.
- **SC-005**: The rank position card and wide ranking modal render cleanly in both Light Mode and Deep Dark Mode across desktop and mobile viewports.

## Assumptions

- **Default sort metric**: Rankings default to sorting by **Média de Views/Vídeo** (`view_count / max(video_count, 1)`) because average views per video reflects real current audience reach better than raw historical subscriber counts.
- **On-demand tab fetch**: Switching to an unconsulted market tab shows a clean prompt with the editable query and a **Consultar {Market}** button (rather than silently burning 101 quota units on an accidental click), giving the user full control over quota usage.
- **Sample size per lookup**: Each Global lookup (and optional regional enrichment) fetches up to 25 similar channels to provide a rich `#1..#N` benchmark while keeping batched detail lookups to 1 unit.
