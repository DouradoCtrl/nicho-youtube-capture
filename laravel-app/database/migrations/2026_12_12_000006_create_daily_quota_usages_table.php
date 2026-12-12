<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_quota_usages', function (Blueprint $table): void {
            $table->id();
            $table->date('usage_date')->unique();
            $table->unsignedInteger('units_used')->default(0);
            $table->unsignedInteger('daily_limit')->default(10000);
            $table->unsignedInteger('search_calls')->default(0);
            $table->unsignedInteger('detail_calls')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_quota_usages');
    }
};
