<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_trackers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('url', 500);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });

        Schema::create('website_tracking_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('website_tracker_id')->constrained('website_trackers')->cascadeOnDelete();
            $table->date('tracked_at');
            $table->string('title', 180);
            $table->longText('description')->nullable();
            $table->string('image_path', 500)->nullable();
            $table->timestamps();
            $table->index(['website_tracker_id', 'tracked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_tracking_entries');
        Schema::dropIfExists('website_trackers');
    }
};
