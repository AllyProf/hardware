<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->unsignedInteger('low_stock_alert_qty')->nullable()->after('current_stock');
        });

        DB::table('items')->update([
            'low_stock_alert_qty' => DB::raw('GREATEST(1, FLOOR(COALESCE(current_stock, 0) / 2))'),
        ]);
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('low_stock_alert_qty');
        });
    }
};
