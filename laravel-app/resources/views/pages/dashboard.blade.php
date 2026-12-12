<x-layouts.niche-dashboard title="Explorar Nichos · Nicho YouTube Capture" active-nav="dashboard" eyebrow="Niche Explorer">
    <livewire:niches.niche-explorer
        :niche-id="$nicheId ?? null"
        :initial-query-pt="$initialQueryPt ?? ''"
        :initial-query-en="$initialQueryEn ?? ''"
    />
</x-layouts.niche-dashboard>
