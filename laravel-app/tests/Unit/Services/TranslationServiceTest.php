<?php

use App\Services\Shared\TranslationService;
use Illuminate\Support\Facades\Http;

it('translates PT-BR to EN via MyMemory API and serves subsequent calls from SQLite cache', function (): void {
    Http::fake([
        'api.mymemory.translated.net/*' => Http::response([
            'responseData' => ['translatedText' => 'Manhwa Summary'],
        ], 200),
    ]);

    $service = app(TranslationService::class);

    $first = $service->translatePtToEn('Resumo de Manhwa');
    $second = $service->translatePtToEn('  resumo de manhwa ');

    expect($first)->toBe('manhwa summary');
    expect($second)->toBe('manhwa summary');
    Http::assertSentCount(1);
});

it('degrades gracefully and returns null when translation API fails', function (): void {
    Http::fake([
        'api.mymemory.translated.net/*' => Http::response([], 500),
    ]);

    $service = app(TranslationService::class);

    expect($service->translatePtToEn('anime escuro'))->toBeNull();
});
