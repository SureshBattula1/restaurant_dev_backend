<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales_items', function (Blueprint $table) {
            $table->foreignId('menu_item_variant_id')->nullable()->after('menu_item_id')->constrained('menu_item_variants')->onDelete('set null');
            $table->index('menu_item_variant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_items', function (Blueprint $table) {
            $table->dropForeign(['menu_item_variant_id']);
            $table->dropIndex(['menu_item_variant_id']);
            $table->dropColumn('menu_item_variant_id');
        });
    }
};
