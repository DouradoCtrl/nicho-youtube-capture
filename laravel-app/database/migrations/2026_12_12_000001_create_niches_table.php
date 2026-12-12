<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niches', function (Blueprint $table): void {
            $table->id();
            $table->string('query_pt', 150)->index();
            $table->string('query_en', 150)->nullable();
            $table->unsignedSmallInteger('period_days')->default(30);
            $table->string('video_format', 16)->default('long');
            $table->boolean('is_saved')->default(false)->index();
            $table->text('notes')->nullable();
            $table->unsignedTinyInteger('opportunity_score')->default(0);
            $table->decimal('outlier_rate', 5, 2)->default(0);
            $table->unsignedTinyInteger('market_gap_score')->default(0);
            $table->decimal('avg_multiplier', 8, 2)->default(0);
            $table->unsignedInteger('br_video_count')->default(0);
            $table->unsignedInteger('intl_video_count')->default(0);
            $table->unsignedBigInteger('br_avg_views')->default(0);
            $table->unsignedBigInteger('intl_avg_views')->default(0);
            $table->timestamp('last_refreshed_at')->nullable();
            $table->timestamps();

            $table->unique(['query_pt', 'query_en', 'period_days', 'video_format'], 'niches_unique_search_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('niches');
    }
};
