<?php

namespace Database\Factories;

use App\Models\TranslationCache;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TranslationCache>
 */
class TranslationCacheFactory extends Factory
{
    protected $model = TranslationCache::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source_text' => fake()->unique()->words(2, true),
            'source_lang' => 'pt',
            'target_lang' => 'en',
            'translated_text' => fake()->words(2, true),
        ];
    }
}
