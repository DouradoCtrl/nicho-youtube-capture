<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niche_channels', function (Blueprint $table): void {
            $table->foreignId('niche_id')->constrained('niches')->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['niche_id', 'channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('niche_channels');
    }
};
