<?php

namespace App\Livewire\Competitors;

use App\Exceptions\YouTubeApiException;
use App\Exceptions\YouTubeConfigurationException;
use App\Exceptions\YouTubeQuotaExceededException;
use App\Services\Competitors\CompetitorAnalysisService;
use App\Services\Niches\NicheSearchService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class FavoriteCompetitors extends Component
{
    public ?int $selectedNicheId = null;

    public bool $showSearchModal = false;

    public string $searchQuery = '';

    /**
     * @var list<array{
     *     youtube_channel_id: string,
     *     title: string,
     *     custom_url: string|null,
     *     thumbnail_url: string|null,
     *     country: string|null,
     *     uploads_playlist_id: string|null,
     *     subscriber_count: int|null,
     *     view_count: int,
     *     video_count: int,
     *     channel_published_at: string|null,
     *     already_saved: bool
     * }>
     */
    public array $searchResults = [];

    /** @var list<int|string> */
    public array $searchTargetNicheIds = [];

    public bool $hasSearched = false;

    public ?string $searchError = null;

    public ?int $editingChannelId = null;

    public string $editingChannelTitle = '';

    public ?string $editingChannelAvatar = null;

    /** @var list<int|string> */
    public array $editingNicheIds = [];

    public string $editingNotes = '';

    public ?int $confirmingRemoveChannelId = null;

    public string $confirmingRemoveChannelTitle = '';

    public ?string $confirmingRemoveChannelAvatar = null;

    public function filterByNiche(?int $nicheId): void
    {
        $this->selectedNicheId = $nicheId;
    }

    public function searchChannels(CompetitorAnalysisService $competitorService): void
    {
        $this->validate([
            'searchQuery' => ['required', 'string', 'min:2', 'max:200'],
        ]);

        $this->searchError = null;
        $this->hasSearched = true;

        try {
            $this->searchResults = $competitorService->searchChannels($this->searchQuery);
            $this->dispatch('quota-updated');
        } catch (YouTubeConfigurationException|YouTubeQuotaExceededException|YouTubeApiException $exception) {
            $this->searchResults = [];
            $this->searchError = $exception->getMessage();
        }
    }

    public function saveSearchedChannel(string $youtubeChannelId, CompetitorAnalysisService $competitorService): void
    {
        $match = null;
        foreach ($this->searchResults as $item) {
            if ($item['youtube_channel_id'] === $youtubeChannelId) {
                $match = $item;
                break;
            }
        }

        if ($match === null) {
            return;
        }

        $nicheIds = array_values(array_unique(array_map('intval', $this->searchTargetNicheIds)));
        $saved = $competitorService->saveSearchedChannel($match, $nicheIds);

        $this->searchResults = array_map(
            static function (array $item) use ($youtubeChannelId): array {
                if ($item['youtube_channel_id'] === $youtubeChannelId) {
                    $item['already_saved'] = true;
                }

                return $item;
            },
            $this->searchResults,
        );

        $this->dispatch('toast', message: "Canal \"{$saved->title}\" salvo em Concorrentes Favoritos.");
    }

    public function openSearchModal(): void
    {
        $this->clearSearch();
        $this->showSearchModal = true;
    }

    public function closeSearchModal(): void
    {
        $this->showSearchModal = false;
        $this->clearSearch();
    }

    public function clearSearch(): void
    {
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->searchTargetNicheIds = [];
        $this->hasSearched = false;
        $this->searchError = null;
    }

    public function openEditModal(int $channelId, CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($channelId);
        if ($channel === null) {
            return;
        }

        $channel->load('niches');

        $this->editingChannelId = $channel->id;
        $this->editingChannelTitle = $channel->title;
        $this->editingChannelAvatar = $channel->thumbnail_url;
        /** @var list<int> $nicheIds */
        $nicheIds = $channel->niches->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $this->editingNicheIds = $nicheIds;
        $this->editingNotes = (string) ($channel->notes ?? '');
    }

    public function saveChannelConfiguration(CompetitorAnalysisService $competitorService): void
    {
        if ($this->editingChannelId === null) {
            return;
        }

        $channel = $competitorService->findChannel($this->editingChannelId);
        if ($channel === null) {
            $this->closeEditModal();

            return;
        }

        $nicheIds = array_values(array_unique(array_map('intval', $this->editingNicheIds)));
        $competitorService->syncChannelNiches($channel, $nicheIds, $this->editingNotes);

        $title = $channel->title;
        $this->closeEditModal();
        $this->dispatch('toast', message: "Configurações de \"{$title}\" atualizadas.");
    }

    public function closeEditModal(): void
    {
        $this->editingChannelId = null;
        $this->editingChannelTitle = '';
        $this->editingChannelAvatar = null;
        $this->editingNicheIds = [];
        $this->editingNotes = '';
    }

    public function requestRemoveFavorite(int $channelId, CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($channelId);
        if ($channel === null || ! $channel->is_favorite) {
            return;
        }

        $this->confirmingRemoveChannelId = $channel->id;
        $this->confirmingRemoveChannelTitle = $channel->title;
        $this->confirmingRemoveChannelAvatar = $channel->thumbnail_url;
    }

    public function cancelRemoveFavorite(): void
    {
        $this->confirmingRemoveChannelId = null;
        $this->confirmingRemoveChannelTitle = '';
        $this->confirmingRemoveChannelAvatar = null;
    }

    public function confirmRemoveFavorite(CompetitorAnalysisService $competitorService): void
    {
        if ($this->confirmingRemoveChannelId === null) {
            return;
        }

        $channel = $competitorService->findChannel($this->confirmingRemoveChannelId);
        if ($channel !== null && $channel->is_favorite) {
            $competitorService->removeFromFavorites($channel);
            $this->dispatch('toast', message: 'Concorrente removido dos favoritos.');
        }

        $this->cancelRemoveFavorite();
    }

    public function unfavoriteChannel(int $channelId, CompetitorAnalysisService $competitorService): void
    {
        $channel = $competitorService->findChannel($channelId);
        if ($channel !== null && $channel->is_favorite) {
            $competitorService->removeFromFavorites($channel);
            $this->dispatch('toast', message: 'Concorrente removido dos favoritos.');
        }
    }

    #[On('competitor-saved')]
    public function refreshList(): void
    {
        // Triggers Livewire re-render when a channel is saved from SimilarRankingModal.
    }

    public function render(
        CompetitorAnalysisService $competitorService,
        NicheSearchService $nicheSearchService,
    ): View {
        return view('livewire.competitors.favorite-competitors', [
            'channels' => $competitorService->getFavorites($this->selectedNicheId),
            'savedNiches' => $nicheSearchService->getSavedNiches(),
        ]);
    }
}
