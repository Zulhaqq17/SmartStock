<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('recipes');
            $table->date('plan_date');
            $table->decimal('target_quantity', 10, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['recipe_id', 'plan_date']);
            $table->index('plan_date');
        });

        // Snapshot of how much of each ingredient the floor may take for this plan
        Schema::create('production_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_plan_id')->constrained('production_plans')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('allowed_quantity', 10, 2);
            $table->timestamps();

            $table->unique(['production_plan_id', 'product_id']);
        });

        // Module 4 links each "used" transaction to a plan (nullable = normal movement)
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->foreignId('production_plan_id')->nullable()->after('batch_id')
                ->constrained('production_plans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('production_plan_id');
        });
        Schema::dropIfExists('production_plan_items');
        Schema::dropIfExists('production_plans');
    }
};
