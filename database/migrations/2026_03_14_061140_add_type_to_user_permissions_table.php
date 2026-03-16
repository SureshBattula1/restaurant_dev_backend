<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if type column already exists
        if (Schema::hasColumn('user_permissions', 'type')) {
            return; // Migration already run
        }

        // Use raw SQL to handle foreign key constraints properly
        DB::statement('ALTER TABLE `user_permissions` ADD COLUMN `type` ENUM(\'allow\', \'deny\') NOT NULL DEFAULT \'allow\' AFTER `permission_id`');
        
        // Update existing records to have 'allow' type (should already be default, but ensure)
        DB::table('user_permissions')->update(['type' => 'allow']);

        // Add new unique constraint FIRST (provides index for FKs), then drop old one
        DB::statement('ALTER TABLE `user_permissions` ADD UNIQUE KEY `user_permissions_user_id_permission_id_type_unique` (`user_id`, `permission_id`, `type`)');
        DB::statement('ALTER TABLE `user_permissions` DROP INDEX `user_permissions_user_id_permission_id_unique`');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the new unique constraint
        DB::statement('ALTER TABLE `user_permissions` DROP INDEX `user_permissions_user_id_permission_id_type_unique`');
        
        // Restore original unique constraint
        DB::statement('ALTER TABLE `user_permissions` ADD UNIQUE KEY `user_permissions_user_id_permission_id_unique` (`user_id`, `permission_id`)');
        
        // Remove type column
        Schema::table('user_permissions', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
