<?php

use App\Models\Channel;
use App\Models\Niche;

it('serves all MVP dashboard routes without authentication', function (): void {
    $niche = Niche::factory()->create(['is_saved' => true]);
    $channel = Channel::factory()->create(['last_xray_at' => now('UTC')]);

    $this->get(route('discover.index'))->assertOk()->assertSee('Descobrir Nichos');
    $this->get(route('dashboard'))->assertOk()->assertSee('Explorar Nichos');
    $this->get(route('niches.index'))->assertOk()->assertSee('Nichos Salvos');
    $this->get(route('niches.show', $niche))->assertOk()->assertSee(ucfirst($niche->query_pt));
    $this->get(route('competitors.index'))->assertOk()->assertSee('Concorrentes Favoritos');
    $this->get(route('competitors.show', $channel))->assertOk()->assertSee($channel->title);
});

it('shows setup notice when YOUTUBE_API_KEY is not configured while keeping cached pages accessible', function (): void {
    config()->set('services.youtube.api_key', '');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('YOUTUBE_API_KEY')
        ->assertSee('Anime')
        ->assertSee('Manhwa');
});

it('renders dark mode toggle and zero-FOUC initialization script on all dashboard routes', function (): void {
    $channel = Channel::factory()->create(['last_xray_at' => now('UTC')]);

    foreach ([
        route('discover.index'),
        route('dashboard'),
        route('niches.index'),
        route('competitors.index'),
        route('competitors.show', $channel),
    ] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('nicho-theme')
            ->assertSee('Alternar tema');
    }
});
