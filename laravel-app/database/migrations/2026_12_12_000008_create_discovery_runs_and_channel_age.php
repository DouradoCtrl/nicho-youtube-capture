<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discovery_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('market', 8);
            $table->string('style_key', 32);
            $table->unsignedSmallInteger('period_days')->default(14);
            $table->string('video_format', 16)->default('long');
            $table->unsignedInteger('video_count')->default(0);
            $table->unsignedInteger('new_channel_count')->default(0);
            $table->unsignedInteger('outlier_count')->default(0);
            $table->decimal('top_multiplier', 10, 2)->default(0);
            $table->timestamp('last_refreshed_at')->nullable();
            $table->timestamps();

            $table->unique(['market', 'style_key', 'period_days', 'video_format'], 'discovery_runs_unique_params');
        });

        Schema::table('channels', function (Blueprint $table): void {
            $table->timestamp('channel_published_at')->nullable()->after('video_count')->index();
        });

        Schema::table('video_snapshots', function (Blueprint $table): void {
            $table->foreignId('discovery_run_id')
                ->nullable()
                ->after('niche_id')
                ->constrained('discovery_runs')
                ->cascadeOnDelete();

            $table->index(['discovery_run_id', 'is_outlier'], 'video_snapshots_discovery_filter_idx');
        });
    }

    public function down(): void
    {
        Schema::table('video_snapshots', function (Blueprint $table): void {
            $table->dropIndex('video_snapshots_discovery_filter_idx');
            $table->dropConstrainedForeignId('discovery_run_id');
        });

        Schema::table('channels', function (Blueprint $table): void {
            $table->dropColumn('channel_published_at');
        });

        Schema::dropIfExists('discovery_runs');
    }
};
