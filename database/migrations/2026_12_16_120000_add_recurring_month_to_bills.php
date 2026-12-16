<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table): void {
            $table->unsignedTinyInteger('due_month')->nullable()->after('due_date');
            $table->index(['user_id', 'due_month']);
        });

        DB::table('bills')
            ->select(['id', 'due_date'])
            ->whereNull('due_month')
            ->orderBy('id')
            ->chunkById(500, function ($bills): void {
                foreach ($bills as $bill) {
                    DB::table('bills')->where('id', $bill->id)->update([
                        'due_month' => Carbon::parse($bill->due_date)->month,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'due_month']);
            $table->dropColumn('due_month');
        });
    }
};
