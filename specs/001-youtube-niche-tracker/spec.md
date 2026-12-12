# Feature Specification: YouTube Niche Tracker & Opportunity Analyzer

**Feature Branch**: `001-youtube-niche-tracker`

**Created**: 2026-12-11

**Status**: Draft

**Input**: User description: "Aplicação web pessoal (sem login, uso local) para rastrear e analisar nichos do YouTube (ex.: anime, mangá, manhwa, música) usando Laravel + Livewire + Tailwind + SQLite e YouTube Data API v3 (chave via .env) com cache local agressivo para economizar cota. Funcionalidades do MVP: (1) Pesquisa por nicho/palavra-chave com filtro de período e tradução automática PT-BR para EN (editável) para comparar resultados do Brasil vs. referências gringas (US/Global); (2) Identificação de oportunidades/outliers (vídeos e canais com alta relação views/inscritos) para descobrir sub-nichos promissores; (3) Raio-X de concorrentes exibindo frequência de publicação, distribuição de dias e horários de postagem (convertidos para horário de Brasília) e vídeos de maior desempenho; (4) Salvar nichos e concorrentes favoritos no SQLite para acompanhamento sem gastar cota repetidamente; (5) Visual minimalista de dashboard inspirado em design/image.png (fundo claro, sidebar de ícones, cards limpos em bento, card principal de destaque em preto com acento amarelo)."

## Clarifications

### Session 2026-12-11

- Q: How should YouTube Shorts vs. Long-form videos be handled in niche search and outlier calculations? → A: Provide a format filter on search (**Long-form > 60s**, **Shorts ≤ 60s**, or **All**), defaulting to **Long-form (> 60s)**.
- Q: What primary metric should be displayed in the main black highlight card? → A: **Opportunity Score (0–100%)** combining outlier rate (60% weight) + International-vs-Brazil demand gap (40% weight), displaying both components as sub-metrics in the card.
- Q: When the user manually refreshes a saved niche or competitor, should previous snapshots be overwritten or kept as historical versions? → A: **Overwrite in-place** with the latest snapshot and update the "last updated" timestamp (no multi-version snapshot history in MVP).
- Q: Should the dashboard display an estimated daily external quota usage meter? → A: **Yes**, display a discrete daily estimated usage indicator (resetting daily) in the dashboard header/sidebar.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Niche Search & Brazil vs. International Comparison (Priority: P1)

As a content creator researching YouTube topics (such as anime, manga, manhwa, or music), I want to enter a Portuguese niche keyword and select a time window so I can automatically compare video and channel performance in Brazil against international (English/Global) references side by side.

**Why this priority**: Discovering whether an international trend has an underserved opportunity in Brazil is the core value proposition of the MVP. Without this comparison, the creator cannot validate a niche idea.

**Independent Test**: Can be fully tested by entering a Portuguese keyword (e.g., "resumo de manhwa"), selecting a time window (e.g., last 30 days), verifying that an English equivalent term is automatically suggested and editable, and confirming that both Brazil and International result sets appear with comparative metrics and are stored locally for reuse.

**Acceptance Scenarios**:

1. **Given** the user is on the Niche Search dashboard, **When** they enter a Portuguese keyword and select a publication period (last 7, 30, or 90 days) and submit, **Then** the system automatically generates an English equivalent query, displays it in an editable field, and presents side-by-side results and summary KPIs for Brazil and International markets.
2. **Given** a search has already been performed for the same Portuguese term, English term, and period, **When** the user views or re-runs that exact search, **Then** the system serves the locally saved results without triggering a fresh external data fetch, and displays the timestamp of when the data was last updated.
3. **Given** the automatic English translation does not match the exact niche slang (e.g., "manhwa summary" instead of "manhwa recap"), **When** the user edits the English query field and re-runs the comparison, **Then** the international results update using the custom English term while preserving the Brazil results.
4. **Given** cached search results are displayed, **When** the user explicitly triggers a manual refresh action, **Then** the system fetches fresh market data and updates the stored snapshot and last-updated timestamp.

---

### User Story 2 - Opportunity & Outlier Discovery (Priority: P2)

As a content creator evaluating whether a sub-niche is worth entering, I want the dashboard to highlight outlier videos and channels—where views significantly exceed the channel's subscriber count—and summarize an overall niche opportunity indicator so I can spot high-demand, low-competition sub-niches quickly.

**Why this priority**: Raw view counts favor giant established channels; highlighting high views-to-subscribers ratios reveals where the recommendation algorithm is actively pushing smaller or newer creators.

**Independent Test**: Can be fully tested on any completed niche search by verifying that every video displays its views-to-subscribers multiplier, videos exceeding the outlier threshold are visually flagged, results can be sorted/filtered by outlier score, and the hero opportunity card summarizes the niche's outlier velocity and Brazil vs. International gap.

**Acceptance Scenarios**:

1. **Given** a niche search has returned videos and their respective channel metrics, **When** the results load, **Then** each video displays its views-to-subscribers ratio (multiplier) and videos exceeding the outlier threshold (e.g., 2.0x or higher) are clearly badged as outliers.
2. **Given** the user is viewing search results, **When** they filter by "Outliers only" or sort by highest views-to-subscribers ratio, **Then** the list reorders immediately using locally stored data without consuming external search quota.
3. **Given** a niche search has results in both Brazil and International markets, **When** the user inspects the main highlight card, **Then** they see the overall opportunity signal (such as outlier percentage, average views-to-subscribers multiplier, and Brazil vs. International volume comparison).

---

### User Story 3 - Competitor X-Ray & Posting Schedule Analysis (Priority: P3)

As a content creator planning my upload strategy, I want to inspect any competitor channel from search results or my saved list to see their upload frequency, their distribution of posting days and hours in Brasília time (BRT), and their top-performing videos.

**Why this priority**: Knowing when successful competitors publish and which video formats perform best directly informs content production and scheduling decisions.

**Independent Test**: Can be fully tested by selecting any channel from search results, opening its Competitor X-Ray view, and verifying that recent uploads are analyzed into weekly frequency, day-of-week and hour-of-day distributions converted to Brasília time (BRT), and a ranked list of top videos—all cached locally after the first inspection.

**Acceptance Scenarios**:

1. **Given** the user selects a channel from niche search results, **When** the Competitor X-Ray view opens, **Then** the system displays channel KPIs (subscribers, total views, average views per recent video, estimated weekly upload frequency), a ranked list of top-performing recent videos, and a posting schedule breakdown by day of week and hour of day in Brasília time (`America/Sao_Paulo`).
2. **Given** a competitor channel was previously inspected, **When** the user re-opens that channel's X-Ray view, **Then** the system loads the cached channel profile and video schedule immediately without making new external calls, while offering a manual refresh button to fetch newer uploads.
3. **Given** a competitor publishes videos from another country/timezone (e.g., US or Japan), **When** their posting schedule is displayed, **Then** all publication times are normalized and displayed accurately in Brasília time (BRT).

---

### User Story 4 - Saved Niches & Favorite Competitors Workspace (Priority: P4)

As a content creator comparing multiple ideas over days or weeks, I want to save promising niches and favorite competitor channels into a personal local workspace so I can revisit, organize, and track them without repeating searches or losing findings.

**Why this priority**: Research is iterative; persisting favorite niches and competitors turns a one-off search utility into an ongoing decision-making workspace while keeping daily external quota usage minimal.

**Independent Test**: Can be fully tested by saving a searched niche and favoriting two competitor channels, navigating away to the Saved Niches and Competitors views, confirming all saved items and their cached metrics load instantaneously, adding optional personal notes, and removing an item.

**Acceptance Scenarios**:

1. **Given** the user is viewing a niche search result, **When** they click "Save Niche", **Then** the niche (including its Portuguese term, English term, period, and latest snapshot KPIs) is added to their Saved Niches list and persists across browser restarts.
2. **Given** the user is viewing a competitor channel in search results or the X-Ray view, **When** they toggle "Favorite Competitor", **Then** the channel is saved to their Favorite Competitors list (optionally linked to a saved niche) and accessible directly from the sidebar.
3. **Given** the user opens a saved niche or favorite competitor, **When** they view its details, **Then** all stored metrics and schedule charts load from local history without triggering external requests unless the user explicitly clicks "Refresh".
4. **Given** the user no longer wants to track a saved niche or competitor, **When** they delete or unfavorite it, **Then** it is removed from the saved list with immediate visual feedback.

---

### User Story 5 - Minimalist Executive Dashboard Experience (Priority: P5)

As a creator using this tool daily, I want a clean, high-contrast minimalist dashboard interface—featuring a light canvas, narrow icon-only left sidebar, white bento metric cards, a solid-black primary highlight card with yellow accent indicators, and bold KPI typography—so I can scan niche potential effortlessly.

**Why this priority**: Visual clarity directly impacts how quickly the creator can interpret dense market metrics (views, ratios, schedules, and BR vs. International gaps) without cognitive overload.

**Independent Test**: Can be fully tested by navigating across all primary views (Search/Overview, Saved Niches, Competitors, Competitor X-Ray) and verifying consistent adherence to the visual hierarchy, palette, icon sidebar, bento card structure, dark highlight card with yellow accent, and responsive empty/loading/error states.

**Acceptance Scenarios**:

1. **Given** the user opens the application, **When** any primary screen renders, **Then** the interface displays the narrow icon-only left navigation rail, light off-white background canvas, crisp white bento cards, bold oversized KPI numbers, and the signature solid-black highlight card with yellow/gold accent indicators inspired by `design/image.png`.
2. **Given** no searches or saved items exist yet (first run), **When** the user lands on the dashboard, **Then** the interface presents a clean empty state with quick-start niche suggestions (e.g., anime, manga, manhwa, music) to run the first analysis in one click.

---

### Edge Cases

- **Missing or invalid external credentials**: If the external video data credential is missing or rejected, the system MUST display a clear, non-technical setup notice in the dashboard while still allowing the user to browse previously saved niches and cached competitors.
- **Daily external quota exhausted**: If the external video provider reports quota exhaustion, the system MUST inform the user clearly, preserve all existing cached data, and allow full navigation, sorting, and filtering of already-stored searches and channels.
- **Automatic translation unavailable**: If the automatic PT-BR → EN translation service fails or times out, the system MUST NOT block the search; it MUST still allow Brazil search execution and let the user manually enter or edit the English term.
- **Zero-subscriber or hidden-subscriber channels**: If a channel reports 0 or hidden subscribers, the views-to-subscribers ratio MUST NOT cause a division-by-zero error; it MUST display as "N/A" and exclude the video from numeric ratio averages while keeping the video visible in results.
- **Empty market results**: If a niche returns results in International search but zero results in Brazil (or vice versa), the comparison view MUST clearly indicate "No results found in this market" rather than breaking charts or hiding the other market—noting that zero Brazil results alongside strong international views is itself a strong gap signal.
- **Low video count on a competitor channel**: If a competitor has fewer than 5 published videos, the posting-schedule distribution and weekly frequency MUST still render cleanly with a subtle note indicating a small sample size.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST operate as a single-user local workspace requiring no login, registration, or user account management.
- **FR-002**: Users MUST be able to search for a niche by entering a Portuguese keyword, selecting a publication window (`7 days`, `30 days`, `90 days`, or `180 days`), and choosing a video format filter (`Long-form > 3 min` [default], `Shorts ≤ 3 min`, or `All`).
- **FR-003**: Upon submitting a Portuguese niche keyword, the system MUST automatically translate it into an English equivalent for international comparison, store the translation locally for reuse, and display it in an editable input so the user can refine the international query at any time.
- **FR-004**: For each niche search, the system MUST retrieve and display comparative results for both the **Brazil (PT-BR)** market and the **International (EN/US-Global)** market, including video title, thumbnail, channel name, view count, subscriber count, publication date, and direct link to the video/channel.
- **FR-005**: The system MUST compute a **views-to-subscribers ratio** (`views / subscribers`) for each video (handling zero/hidden subscribers safely as `N/A`), flag videos with a ratio ≥ 2.0x as **Outliers**, and allow users to filter by outliers and sort results by ratio, views, or recency without making new external requests.
- **FR-006**: The system MUST compute and display niche-level summary KPIs comparing Brazil vs. International markets: an **Opportunity Score (0–100%)** displayed in the main black highlight card—weighted 60% by overall outlier rate and 40% by the International-vs-Brazil demand gap (with both components visible as sub-metrics)—plus total analyzed videos per market, average views, outlier percentage, and average outlier multiplier.
- **FR-007**: Users MUST be able to open a **Competitor X-Ray** view for any channel appearing in search results or the saved list, displaying channel subscriber count, total views, estimated weekly upload frequency, top-performing recent videos, and posting-schedule distributions by day of week and hour of day.
- **FR-008**: All video publication timestamps MUST be stored in UTC and converted to Brasília time (`America/Sao_Paulo` / BRT) before computing and rendering day-of-week and hour-of-day posting distributions.
- **FR-009**: The system MUST aggressively persist and reuse local snapshots of niche searches, translations, competitor profiles, and channel videos so revisiting or filtering previously fetched data never consumes external quota unless the user explicitly clicks a **Refresh** action.
- **FR-010**: The system MUST display the "last updated" timestamp on every cached niche search and competitor profile, and provide a visible manual **Refresh** action that overwrites the stored snapshot in-place with fresh data and updates the timestamp.
- **FR-011**: Users MUST be able to save and remove **Saved Niches** (preserving the Portuguese query, English query, period, optional personal note, and latest snapshot KPIs) and toggle **Favorite Competitors** (optionally associated with a saved niche).
- **FR-012**: The user interface MUST follow the minimalist dashboard layout and visual language of `design/image.png`, including a narrow icon-only left sidebar, light canvas, crisp white bento cards, bold KPI typography, minimalist charts for posting schedules and market comparison, and a solid-black primary highlight card with yellow/gold accents.
- **FR-013**: The system MUST gracefully handle missing credentials, external quota exhaustion, network errors, and translation failures with clear user-facing alerts while keeping all cached data accessible.
- **FR-014**: The system MUST track estimated daily external data consumption locally (resetting daily) and display a discrete quota-usage indicator in the dashboard header or sidebar (e.g., `used / daily limit`) so the user can gauge remaining capacity before triggering fresh searches or refreshes.
- **FR-015**: The system MUST provide a persistent Light/Dark mode toggle without visual flicker on load; in Dark Mode, the interface MUST use a flat near-pure-black canvas (with no ambient edge glow), deep-dark surface cards with subtle borders, and keep `#FFE171` yellow and `#FF7162` coral accents focused on KPI indicators, charts, outlier badges, and status metrics.

### Key Entities

- **Niche**: Represents a tracked or searched topic, identified by its Portuguese keyword, editable English keyword, selected time window, video format filter (`long`, `shorts`, or `all`), saved/favorite status, optional user notes, summary KPIs (Opportunity Score 0–100%, BR vs. International counts, outlier rate, market-gap score, average multiplier), and last-refreshed timestamp.
- **VideoSnapshot**: Represents a video captured during a niche search or competitor analysis, including external video identifier, title, thumbnail URL, market tag (`BR` or `INTL`), duration (in seconds) and format classification (`long` > 60s vs. `short` ≤ 60s), view count, publication timestamp (UTC), computed views-to-subscribers ratio, outlier flag, and link to its Channel.
- **Channel (Competitor)**: Represents a YouTube creator channel, including external channel identifier, name, thumbnail/avatar, market/country metadata, subscriber count, total views, total video count, favorite status, optional notes, computed weekly upload frequency, and last-refreshed timestamp.
- **TranslationCache**: Represents a locally stored mapping between a Portuguese niche query and its automatically translated English equivalent to avoid redundant external translation calls.
- **DailyQuotaUsage**: Represents the locally tracked estimated external data units consumed per calendar date, used to render the discrete daily quota meter in the UI.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A user can go from typing a Portuguese niche keyword (e.g., "manhwa") to viewing side-by-side Brazil vs. International comparison metrics and highlighted outliers in under 15 seconds on a fresh search.
- **SC-002**: Revisiting any previously searched niche, switching filters/sorts, or reopening a previously inspected competitor loads in under 1 second and triggers **0** external video-data requests.
- **SC-003**: 100% of videos with available subscriber counts display an accurate views-to-subscribers ratio, and 0 division-by-zero errors occur when subscriber counts are missing or zero.
- **SC-004**: 100% of competitor posting-schedule charts reflect publication days and hours accurately converted to Brasília time (`America/Sao_Paulo`), matching the source UTC timestamps.
- **SC-005**: A user can complete a full niche validation workflow—search a niche, edit the English query, inspect an outlier competitor's posting schedule, and save both the niche and competitor—in under 3 minutes without leaving the application.
- **SC-006**: When external quota is exhausted or the machine is temporarily offline, 100% of previously saved niches and inspected competitors remain browsable and filterable without application crashes.

## Assumptions

- **Single-user local execution**: The tool runs locally on the creator's own machine; authentication, user roles, and multi-device sync are explicitly out of scope for the MVP.
- **Outlier threshold default**: A views-to-subscribers ratio of **2.0x or higher** is used as the default threshold for flagging an outlier video, with sorting allowing the user to inspect all ratios continuously.
- **Search sample size**: Each market query (Brazil and International) fetches a focused sample of recent relevant videos (e.g., up to 25 videos per market per search) to balance discovery breadth with conservative external quota usage.
- **Competitor X-Ray sample size**: Competitor posting-schedule analysis is computed from the channel's most recent public uploads (e.g., up to 30–50 recent videos) to accurately reflect current posting habits without excessive data fetching.
- **Target timezone**: Posting-schedule analysis defaults to Brasília time (`America/Sao_Paulo` / BRT), matching the primary user's location.
- **Visual design reference**: `design/image.png` serves as the authoritative visual reference for layout composition, typography contrast, and color hierarchy (light off-white background, crisp white cards, solid-black hero metric card with yellow accent).
