<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // This migration runs after kitchen_orders table is created
        Schema::table('sales_items', function (Blueprint $table) {
            // Check if foreign key already exists to avoid errors on re-run
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'sales_items' 
                AND COLUMN_NAME = 'kitchen_order_id' 
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            if (empty($foreignKeys)) {
                // Add foreign key constraint after kitchen_orders table exists
                $table->foreign('kitchen_order_id')
                      ->references('id')
                      ->on('kitchen_orders')
                      ->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_items', function (Blueprint $table) {
            $table->dropForeign(['kitchen_order_id']);
        });
    }
};

