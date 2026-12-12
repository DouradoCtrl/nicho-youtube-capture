<?php

namespace App\Models;

use Database\Factories\TranslationCacheFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslationCache extends Model
{
    /** @use HasFactory<TranslationCacheFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'source_text',
        'source_lang',
        'target_lang',
        'translated_text',
    ];
}
