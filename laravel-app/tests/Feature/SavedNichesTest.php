<?php

use App\Livewire\Niches\SavedNiches;
use App\Models\Channel;
use App\Models\Niche;
use Livewire\Livewire;

it('lists saved niches, updates notes, and deletes a niche via double-check modal while keeping linked competitors', function (): void {
    $niche = Niche::factory()->create([
        'query_pt' => 'lofi beats',
        'is_saved' => true,
        'opportunity_score' => 65,
    ]);
    $channel = Channel::factory()->create(['title' => 'Lofi Radio', 'is_favorite' => true]);
    $niche->channels()->attach($channel->id);

    Livewire::test(SavedNiches::class)
        ->assertSee('Lofi beats')
        ->set("notesByNiche.{$niche->id}", 'Testar vídeos de 1h')
        ->call('saveNotes', $niche->id)
        ->assertDispatched('toast');

    expect($niche->fresh()?->notes)->toBe('Testar vídeos de 1h');

    // Open double-check modal and cancel: niche must stay intact
    Livewire::test(SavedNiches::class)
        ->call('requestDeleteNiche', $niche->id)
        ->assertSet('confirmingDeleteNicheId', $niche->id)
        ->assertSee('Excluir Nicho?')
        ->call('cancelDeleteNiche')
        ->assertSet('confirmingDeleteNicheId', null);

    expect(Niche::find($niche->id))->not->toBeNull();

    // Confirm deletion: niche deleted, competitor preserved without that niche tag
    Livewire::test(SavedNiches::class)
        ->call('requestDeleteNiche', $niche->id)
        ->call('confirmDeleteNiche')
        ->assertSet('confirmingDeleteNicheId', null)
        ->assertDispatched('toast');

    expect(Niche::find($niche->id))->toBeNull();
    expect($channel->fresh()?->is_favorite)->toBeTrue();
    expect($channel->fresh()?->niches()->count())->toBe(0);
});
