<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_tracking_images', function (Blueprint $table): void {
            $table->unsignedBigInteger('file_size')->nullable()->after('height');
        });
    }

    public function down(): void
    {
        Schema::table('website_tracking_images', function (Blueprint $table): void {
            $table->dropColumn('file_size');
        });
    }
};
