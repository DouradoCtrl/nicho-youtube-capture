# Feature Specification: Competitor Channel Search & Niche Category Management

**Feature Branch**: `002-competitor-search-management`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "eu devo conseguir em concorrentes conseguir pesquisar um canal específico e salvar, também em concorrente eu devo conseguir alterar a tag do nicho que ele pertence para eu conseguir mover ele entre as categorias dos nichos. Me explique oq entendeu e como vamos fazer, eu pensei em na parte de remover colocar uns 3 pontos com opção para remover ou editar e para editar abre um modal de configuração para transferir de nicho algo assim."

## Refinements Applied

- Channel search is triggered via a circular magnifying-glass button next to the niche filter pills (or `Ctrl+K` / `Cmd+K`), opening a centered command-palette overlay over a blurred backdrop; closing or reopening resets the search query and results.
- Smart lookup accepts handles with or without `@` (attempting a 1-unit direct handle lookup first before falling back to text search), YouTube URLs, channel IDs, and free-text names.
- Niche category selection uses multi-selectable pill badges (no native checkbox squares) in both the search overlay and the Edit Competitor modal.
- Action confirmations (saved, updated, removed) are delivered via a floating auto-dismissing toast notification rather than inline page banners.
- Removing a favorite competitor requires a double-check confirmation modal over a blurred backdrop warning that the saved X-Ray, personal notes, and associated niche tags will be permanently cleared; confirming wipes all three so re-adding the channel later starts clean.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Search & Save a Specific Competitor Channel (Priority: P1)

As a content creator tracking competitors, I want to search for a specific YouTube channel directly from the Competitors screen (by channel `@handle`, channel URL, channel ID, or channel name) and save it to my Favorite Competitors list—optionally assigning it to one or more saved niches—without having to run a broad niche video search first.

**Why this priority**: Creators frequently discover promising competitor channels outside the app (while browsing YouTube) and need a direct, low-friction way to add them to their tracker and run a Competitor X-Ray.

**Independent Test**: Open the Competitors page, enter a channel `@handle`, channel URL, or name, view the matching channel result(s) with avatar, subscriber count, and video count, optionally pick a saved niche tag, click "Save Competitor", and confirm the channel appears immediately in the Favorite Competitors grid and persists locally.

**Acceptance Scenarios**:

1. **Given** the user is on the Competitors page, **When** they click the magnifying-glass search button next to the niche filter pills (or press `Ctrl+K` / `Cmd+K`), **Then** a centered command-palette search overlay opens over a blurred backdrop with a clean, empty input focused automatically.
2. **Given** the search overlay is open, **When** the user enters a channel `@handle`, spaceless handle without `@`, channel URL, or channel ID and submits, **Then** the system performs a direct single-channel lookup (minimal quota cost), displays a preview with avatar, name, subscribers, and video count, and lets the user save it as a favorite.
3. **Given** the user enters a free-text channel name (or a spaceless handle that does not match directly), **When** they submit the search, **Then** the system falls back to searching matching channel candidates so the user can pick the right one and save it to favorites.
4. **Given** the user is saving a found channel, **When** they optionally toggle one or more saved niche pill badges before confirming (or save with no niche), **Then** the channel is saved to Favorite Competitors with the selected niche tags attached, a floating toast confirms the save, and closing/reopening the search overlay clears the previous query and results.
5. **Given** a searched channel is already in Favorite Competitors, **When** it appears in search results, **Then** the system clearly badges it as already saved and avoids creating duplicate channel records.

---

### User Story 2 - Competitor Card Action Menu (`•••`) & Niche Reassignment Modal (Priority: P2)

As a content creator organizing my tracked competitors across multiple niches, I want each competitor card to replace the direct "Remove" text button with a clean three-dot action menu (`•••`) offering "Edit / Configure" and "Remove", where "Edit" opens a configuration modal to assign, move, or remove the competitor's niche category tags.

**Why this priority**: Channels often get saved before a niche is chosen, or a creator reorganizes sub-niches over time; moving a competitor between niche categories cleanly keeps the workspace organized and filterable without re-fetching data.

**Independent Test**: On the Competitors page, click the `•••` menu on a competitor card, select "Edit / Configure", verify the configuration modal opens with the competitor's current niche tags pre-selected, change the selected niche(s) (e.g., move from "Anime" to "Manhwa"), save, and verify the card's tags and niche filter tabs update immediately with zero external quota consumed.

**Acceptance Scenarios**:

1. **Given** a competitor card is displayed on the Competitors page, **When** the user looks at the top-right action area, **Then** they see a clean three-dot (`•••`) menu button instead of an exposed "Remove" button.
2. **Given** the user clicks the `•••` button on a competitor card, **When** the dropdown menu opens, **Then** it presents clear options for **Edit / Move Niche** and **Remove from Favorites**.
3. **Given** the user selects **Edit / Move Niche**, **When** the configuration modal opens over a blurred backdrop, **Then** it displays the competitor's avatar and name, multi-selectable pill badges for all Saved Niches (with current niche assignments highlighted), and optional personal notes.
4. **Given** the user changes the selected niche pill badges in the modal and clicks **Save**, **Then** the channel's niche tags update immediately on the card, the niche filter tabs reflect the new categorization, the modal closes cleanly, a floating toast confirms the update, and **0** external quota units are consumed.
5. **Given** the user selects **Remove from Favorites** in the `•••` menu, **When** triggered, **Then** a double-check confirmation modal opens over a blurred backdrop displaying the channel's avatar and name and warning that the saved X-Ray, notes, and associated niche tags will be permanently lost.
6. **Given** the user confirms removal in the confirmation modal, **When** confirmed, **Then** the channel is removed from Favorite Competitors, its saved X-Ray snapshots, notes, and niche associations are cleared cleanly (so re-adding it later starts fresh), and a floating toast confirms the removal.

---

### Edge Cases

- **No saved niches exist yet**: When the user opens the Edit modal (or searches a channel) and has 0 Saved Niches, the modal MUST still open cleanly, inform the user that no saved niches exist yet, provide a quick link to explore/save a niche, and still allow editing competitor notes.
- **Unassigning all niches**: If the user unchecks all niches in the Edit modal and saves, the competitor MUST remain in Favorite Competitors under "Todos" with no niche tags attached.
- **Channel not found**: If a searched `@handle`, URL, or channel name yields no matches, the system MUST display a friendly "Nenhum canal encontrado" notice without breaking the Competitors grid.
- **Missing credentials or quota exhausted during search**: If external credentials are missing or daily quota is exhausted while searching for a new channel, the system MUST show a clear alert while keeping existing favorite competitors, the `•••` menu, and the Edit Niche modal 100% functional offline/locally.
- **Invalid or malformed YouTube URL**: If the user pastes a YouTube URL with extra path segments (e.g., `https://www.youtube.com/@handle/videos` or `https://youtube.com/channel/UC.../featured`), the system MUST extract the handle or channel ID cleanly before lookup.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The Competitors page MUST provide a magnifying-glass search trigger button placed to the right of the niche filter pills (also accessible via `Ctrl+K` / `Cmd+K`) that opens a centered command-palette search overlay over a blurred backdrop, accepting a YouTube `@handle`, spaceless handle without `@`, channel URL (including `/@handle` and `/channel/UC...` variants), raw channel ID (`UC...`), or free-text channel name, and resetting its input and results whenever closed or reopened.
- **FR-002**: When the input matches a `@handle`, channel URL, or channel ID, the system MUST perform a direct single-channel lookup (minimal quota usage); when the input is a spaceless handle without `@`, it MUST attempt a direct handle lookup first and fall back to channel text search if not found.
- **FR-003**: Search results MUST display each channel's avatar, name, handle/country (when available), subscriber count, and video count, along with multi-selectable saved niche pill badges (no native checkboxes) to optionally assign niche tags and save the channel to Favorite Competitors without creating duplicates.
- **FR-004**: Each competitor card on the Competitors page MUST replace the inline "Remove" button with a three-dot (`•••`) dropdown menu containing **Editar nichos** (Edit / Move Niche) and **Remover dos favoritos** (Remove).
- **FR-005**: Selecting **Editar nichos** MUST open a reusable configuration modal over a blurred backdrop displaying the competitor's identity, multi-selectable pill badges for all Saved Niches (pre-highlighted with current assignments), and optional competitor notes.
- **FR-006**: Saving changes in the configuration modal MUST synchronize the competitor's niche associations locally (supporting moving from one niche to another, assigning multiple niches, or unassigning all niches) with **0** external API calls and immediate UI update.
- **FR-007**: Selecting **Remover dos favoritos** in `/competitors` (`•••` menu) OR clicking **★ Favorito** to unfavorite inside the Competitor X-Ray page (`/competitors/{channel}`) MUST open a double-check confirmation modal over a blurred backdrop explicitly warning that the channel's saved X-Ray, similar-channel rankings, notes, and associated niche tags will be lost; confirming removal MUST remove the channel from favorites and clear all of those local records so re-adding the channel later starts clean.
- **FR-008**: Action confirmations (channel saved, configuration updated, competitor removed) MUST be presented via a floating auto-dismissing toast notification rather than inline banners.
- **FR-009**: All new UI controls (command-search overlay, `•••` dropdown menu, multi-selectable pill badges, configuration and confirmation modals, and floating toast) MUST be built using reusable UI components consistent with both Light Mode and Deep Dark Mode (`#08090A` / `#111214` / `#FFE171` / `#FF7162`).

### Key Entities

- **Channel (existing)**: Reused with its `is_favorite`, `notes`, and many-to-many relationship to `Niche` (`niche_channels`).
- **Niche (existing)**: Saved niches serve as the selectable category tags for organizing and filtering favorite competitors.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A user can find and save a specific competitor channel by `@handle` or channel URL in under 10 seconds using minimal daily quota (direct lookup without broad text search).
- **SC-002**: Moving a competitor from one niche category to another via the `•••` menu and configuration modal completes in under 5 seconds, persists across page reloads, and consumes **0** external quota units.
- **SC-003**: 100% of competitor management flows (channel lookup, save, `•••` menu, niche reassignment modal, and unfavorite) work cleanly in both Light Mode and Deep Dark Mode without layout breakage.

## Assumptions

- **Multi-niche flexibility**: Because the underlying relationship between `Channel` and `Niche` already supports many-to-many (`niche_channels`), the modal allows selecting one niche (effectively moving it by unchecking the old one and checking the new one), multiple niches, or none.
- **Direct lookup priority**: Extracting `@handle` or `UC...` channel IDs from pasted URLs is prioritized over free-text search to preserve daily external quota.
