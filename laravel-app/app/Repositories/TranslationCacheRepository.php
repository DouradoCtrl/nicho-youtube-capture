<?php

namespace App\Repositories;

use App\Models\TranslationCache;

/**
 * @extends BaseRepository<TranslationCache>
 */
class TranslationCacheRepository extends BaseRepository
{
    public function __construct(TranslationCache $model)
    {
        parent::__construct($model);
    }

    public function findBySourceText(string $sourceText, string $sourceLang = 'pt', string $targetLang = 'en'): ?TranslationCache
    {
        return $this->firstWhere([
            'source_text' => mb_strtolower(trim($sourceText)),
            'source_lang' => $sourceLang,
            'target_lang' => $targetLang,
        ]);
    }

    public function storeTranslation(
        string $sourceText,
        string $translatedText,
        string $sourceLang = 'pt',
        string $targetLang = 'en',
    ): TranslationCache {
        return $this->updateOrCreate(
            [
                'source_text' => mb_strtolower(trim($sourceText)),
                'source_lang' => $sourceLang,
                'target_lang' => $targetLang,
            ],
            [
                'translated_text' => mb_strtolower(trim($translatedText)),
            ],
        );
    }
}
