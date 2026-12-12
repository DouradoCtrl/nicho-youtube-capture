<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table): void {
            $table->id();
            $table->string('youtube_channel_id', 64)->unique();
            $table->string('title', 255);
            $table->string('custom_url', 150)->nullable();
            $table->string('thumbnail_url', 512)->nullable();
            $table->string('country', 10)->nullable();
            $table->string('uploads_playlist_id', 64)->nullable();
            $table->unsignedBigInteger('subscriber_count')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('video_count')->default(0);
            $table->decimal('weekly_upload_frequency', 6, 2)->nullable();
            $table->boolean('is_favorite')->default(false)->index();
            $table->text('notes')->nullable();
            $table->timestamp('last_xray_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
