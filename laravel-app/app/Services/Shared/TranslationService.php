<?php

namespace App\Services\Shared;

use App\Repositories\TranslationCacheRepository;
use Illuminate\Support\Facades\Http;
use Throwable;

class TranslationService
{
    private const ENDPOINT = 'https://api.mymemory.translated.net/get';

    public function __construct(private TranslationCacheRepository $cacheRepository) {}

    public function translatePtToEn(string $queryPt): ?string
    {
        $normalized = mb_strtolower(trim($queryPt));
        if ($normalized === '') {
            return null;
        }

        $cached = $this->cacheRepository->findBySourceText($normalized, 'pt', 'en');
        if ($cached !== null) {
            return $cached->translated_text;
        }

        try {
            $response = Http::timeout(5)->get(self::ENDPOINT, [
                'q' => $normalized,
                'langpair' => 'pt|en',
            ]);

            if ($response->failed()) {
                return null;
            }

            $translated = $response->json('responseData.translatedText');
            if (! is_string($translated) || trim($translated) === '') {
                return null;
            }

            $cleanTranslated = mb_strtolower(trim(html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

            $this->cacheRepository->storeTranslation($normalized, $cleanTranslated, 'pt', 'en');

            return $cleanTranslated;
        } catch (Throwable) {
            return null;
        }
    }
}
