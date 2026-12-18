<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            // only filled for transaction_type = 'wastage' (Spoiled, Expired, Damaged, Spilled, Contaminated, Other)
            $table->string('waste_reason', 30)->nullable()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropColumn('waste_reason');
        });
    }
};
