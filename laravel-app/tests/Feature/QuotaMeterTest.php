<?php

use App\Livewire\Shared\QuotaMeter;
use App\Services\YouTube\QuotaTrackingService;
use Livewire\Livewire;

it('displays daily quota usage and updates when quota-updated event is dispatched', function (): void {
    config()->set('services.youtube.daily_quota_limit', 10000);

    $component = Livewire::test(QuotaMeter::class)
        ->assertSee('0')
        ->assertSee('10.000');

    app(QuotaTrackingService::class)->recordSearchCall();

    $component
        ->dispatch('quota-updated')
        ->assertSee('100');
});
