<?php

namespace App\Livewire\Shared;

use App\Services\YouTube\QuotaTrackingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class QuotaMeter extends Component
{
    public int $unitsUsed = 0;

    public int $dailyLimit = 10000;

    public float $percentage = 0.0;

    public function mount(QuotaTrackingService $quotaTrackingService): void
    {
        $this->refreshQuota($quotaTrackingService);
    }

    #[On('quota-updated')]
    public function refreshQuota(QuotaTrackingService $quotaTrackingService): void
    {
        $usage = $quotaTrackingService->getTodayUsage();
        $this->unitsUsed = $usage->units_used;
        $this->dailyLimit = $usage->daily_limit;
        $this->percentage = $quotaTrackingService->getUsagePercentage();
    }

    public function render(): View
    {
        return view('livewire.shared.quota-meter');
    }
}
