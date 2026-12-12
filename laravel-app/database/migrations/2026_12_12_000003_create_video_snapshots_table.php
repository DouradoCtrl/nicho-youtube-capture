<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('youtube_video_id', 32)->index();
            $table->foreignId('niche_id')->nullable()->constrained('niches')->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->string('source', 24)->index();
            $table->string('market', 8)->nullable()->index();
            $table->string('title', 255);
            $table->string('thumbnail_url', 512)->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->boolean('is_short')->default(false)->index();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedBigInteger('like_count')->default(0);
            $table->decimal('views_to_subs_ratio', 10, 2)->nullable();
            $table->boolean('is_outlier')->default(false)->index();
            $table->timestamp('published_at')->index();
            $table->timestamps();

            $table->index(['niche_id', 'market', 'is_outlier'], 'video_snapshots_niche_filter_idx');
            $table->index(['channel_id', 'source', 'published_at'], 'video_snapshots_channel_schedule_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_snapshots');
    }
};
