<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_caches', function (Blueprint $table): void {
            $table->id();
            $table->string('source_text', 150)->unique();
            $table->string('source_lang', 10)->default('pt');
            $table->string('target_lang', 10)->default('en');
            $table->string('translated_text', 150);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_caches');
    }
};
