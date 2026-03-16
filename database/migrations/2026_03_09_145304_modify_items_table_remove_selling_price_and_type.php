<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            // Remove selling_price column if it exists
            if (Schema::hasColumn('items', 'selling_price')) {
                $table->dropColumn('selling_price');
            }
            
            // Remove type enum column if it exists
            if (Schema::hasColumn('items', 'type')) {
                // Drop index first if it exists
                try {
                    $table->dropIndex(['type']);
                } catch (\Exception $e) {
                    // Index might not exist, ignore
                }
                $table->dropColumn('type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            // Restore type column
            $table->enum('type', ['product', 'ingredient'])->default('product')->after('category_id');
            
            // Restore selling_price column
            $table->decimal('selling_price', 10, 2)->default(0)->after('cost_price');
            
            // Restore index
            $table->index('type');
        });
    }
};
