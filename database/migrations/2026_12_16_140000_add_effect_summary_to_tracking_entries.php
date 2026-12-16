<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_tracking_entries', function (Blueprint $table): void {
            $table->string('effect_status', 30)->default('monitoring')->after('title');
            $table->text('effect_summary')->nullable()->after('description');
            $table->index(['website_tracker_id', 'effect_status']);
        });
    }

    public function down(): void
    {
        Schema::table('website_tracking_entries', function (Blueprint $table): void {
            $table->dropIndex(['website_tracker_id', 'effect_status']);
            $table->dropColumn(['effect_status', 'effect_summary']);
        });
    }
};
