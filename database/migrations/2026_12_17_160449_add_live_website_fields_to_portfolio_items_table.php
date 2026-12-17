<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('portfolio_items', 'live_url')) {
                $table->string('live_url', 500)->nullable();
            }

            if (! Schema::hasColumn('portfolio_items', 'live_status')) {
                $table->string('live_status', 20)->default('none');
            }
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_items', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['live_url', 'live_status'],
                fn (string $column): bool => Schema::hasColumn('portfolio_items', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};