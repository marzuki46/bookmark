<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_tracking_entries', function (Blueprint $table): void {
            $table->string('image_processing_status', 20)->default('ready')->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('website_tracking_entries', function (Blueprint $table): void {
            $table->dropColumn('image_processing_status');
        });
    }
};
