# Feature Specification: Saved Niche Deletion Confirmation & Trash Action

**Feature Branch**: `003-niche-delete-confirmation`

**Created**: 2026-12-12

**Status**: Implemented

**Input**: User description: "vamos refinar a feature de excluir nicho tem que te duplar confirmação com modal e desfocando o fundo e avisar que os concorrentes que tiverem aquele nicho setado ficaram sem nicho associado e que os dados salvos referente aquele nicho serão apagados e deverá consulta novamente utilizando cotas da API do youtube mas de maneira enxuta, coloque um lixeira apenas de ícone fica mais simples."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Icon-Only Trash Trigger & Double-Check Deletion Modal (Priority: P1)

As a content creator managing Saved Niches, I want the delete action on each saved niche card to be a minimalist trash-can icon that opens a double-check confirmation modal over a blurred backdrop—concisely warning that associated competitors will lose this niche tag and cached niche data will be erased (requiring external quota to fetch again)—so I never accidentally delete valuable cached research.

**Why this priority**: Deleting a saved niche discards locally cached market data that costs external quota to rebuild; accidental single-click deletion causes unnecessary quota loss and disrupts competitor categorization.

**Independent Test**: Open `/niches`, click the trash icon on a saved niche linked to a favorite competitor, verify the blurred-backdrop confirmation modal appears with a concise warning, click Cancel and verify the niche remains intact, reopen the modal and click Confirm, and verify the niche and its cached snapshots are deleted, the favorite competitor remains saved without that niche tag, and a floating toast confirms deletion.

**Acceptance Scenarios**:

1. **Given** the user is on the Saved Niches page, **When** a saved niche card renders, **Then** the delete action appears as a minimalist trash-can icon button (no inline "Excluir" text).
2. **Given** the user clicks the trash icon on a saved niche card, **When** triggered, **Then** a centered confirmation modal opens over a blurred backdrop displaying the niche title and a concise warning stating that (a) linked competitors will remain saved without this niche association, and (b) cached data for this niche will be deleted and re-analyzing it later will consume external API quota.
3. **Given** the confirmation modal is open, **When** the user clicks **Cancel** (or presses Escape / clicks outside), **Then** the modal closes and the niche, its cached data, and its competitor links remain unchanged.
4. **Given** the confirmation modal is open, **When** the user clicks **Sim, excluir**, **Then** the niche and its cached search snapshots are deleted, any linked competitor channels remain saved without that niche tag, the modal closes, and a floating toast confirms deletion.

### Edge Cases

- **Niche with zero linked competitors**: The confirmation modal still opens cleanly and displays the concise warning without awkward grammar or broken counts.
- **Niche already deleted in another tab**: Confirming deletion handles a missing niche gracefully by closing the modal without throwing an error.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Each saved niche card on `/niches` MUST render a minimalist trash-can icon button (with accessible label/tooltip) in place of the text-based "Excluir" button.
- **FR-002**: Clicking the trash icon on `/niches` OR clicking **★ Nicho Salvo** to unfavorite a saved niche inside the Niche Explorer (`/` or `/niches/{niche}`) MUST NOT delete immediately; both MUST open a reusable double-check confirmation modal over a blurred backdrop (`backdrop-blur-md`) consistent with Light Mode and Deep Dark Mode.
- **FR-003**: The confirmation modal MUST display the niche's name and a concise warning explaining that the niche will be removed from Saved Niches, associated competitors will lose this niche tag (without being deleted), and cached niche data will be erased, requiring external API quota to consult again.
- **FR-004**: Confirming deletion MUST remove the niche and its cached search snapshots, detach associated competitors from that niche while preserving those competitor channels, close the modal, and emit a floating toast confirmation.

### Key Entities

- **Niche (existing)**: Deleted along with its `niche_search` `VideoSnapshot` records and `niche_channels` pivot entries.
- **Channel (existing)**: Preserved when a linked `Niche` is deleted; only the association in `niche_channels` is removed.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 0 accidental single-click deletions occur on `/niches` because 100% of deletions require explicit confirmation inside the modal.
- **SC-002**: 100% of favorite competitors previously linked to a deleted niche remain intact in Favorite Competitors with the deleted niche tag cleanly removed.
- **SC-003**: The trash icon and confirmation modal render cleanly in both Light Mode and Deep Dark Mode (`#08090A` / `#111214` / `#FF7162`).
