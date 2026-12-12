<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_rankings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->string('market', 12);
            $table->string('query_used', 150);
            $table->timestamp('last_refreshed_at');
            $table->timestamps();

            $table->unique(['channel_id', 'market'], 'competitor_rankings_channel_market_unique');
        });

        Schema::create('competitor_ranking_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competitor_ranking_id')->constrained('competitor_rankings')->cascadeOnDelete();
            $table->string('youtube_channel_id', 64);
            $table->string('title', 255);
            $table->string('custom_url', 150)->nullable();
            $table->string('thumbnail_url', 512)->nullable();
            $table->string('country', 10)->nullable();
            $table->string('uploads_playlist_id', 64)->nullable();
            $table->unsignedBigInteger('subscriber_count')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('video_count')->default(0);
            $table->unsignedBigInteger('avg_views_per_video')->default(0);
            $table->decimal('potential_ratio', 10, 2)->nullable();
            $table->boolean('is_base_channel')->default(false)->index();
            $table->timestamps();

            $table->unique(['competitor_ranking_id', 'youtube_channel_id'], 'ranking_entries_unique_channel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_ranking_entries');
        Schema::dropIfExists('competitor_rankings');
    }
};
