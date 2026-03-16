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
        // Add indexes for user_permissions table
        if (Schema::hasTable('user_permissions')) {
            Schema::table('user_permissions', function (Blueprint $table) {
                if (!$this->indexExists('user_permissions', 'user_permissions_user_id_type_index')) {
                    $table->index(['user_id', 'type'], 'user_permissions_user_id_type_index');
                }
                if (!$this->indexExists('user_permissions', 'user_permissions_permission_id_index')) {
                    $table->index('permission_id', 'user_permissions_permission_id_index');
                }
            });
        }

        // Add indexes for role_permissions table
        if (Schema::hasTable('role_permissions')) {
            Schema::table('role_permissions', function (Blueprint $table) {
                if (!$this->indexExists('role_permissions', 'role_permissions_role_id_index')) {
                    $table->index('role_id', 'role_permissions_role_id_index');
                }
                if (!$this->indexExists('role_permissions', 'role_permissions_permission_id_index')) {
                    $table->index('permission_id', 'role_permissions_permission_id_index');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('user_permissions')) {
            Schema::table('user_permissions', function (Blueprint $table) {
                $table->dropIndex('user_permissions_user_id_type_index');
                $table->dropIndex('user_permissions_permission_id_index');
            });
        }

        if (Schema::hasTable('role_permissions')) {
            Schema::table('role_permissions', function (Blueprint $table) {
                $table->dropIndex('role_permissions_role_id_index');
                $table->dropIndex('role_permissions_permission_id_index');
            });
        }
    }

    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        if ($connection->getDriverName() === 'sqlite') {
            $indexes = $connection->select("PRAGMA index_list(" . $table . ")");
            foreach ($indexes as $idx) {
                if (($idx->name ?? '') === $index) {
                    return true;
                }
            }
            return false;
        }
        $databaseName = $connection->getDatabaseName();
        $indexes = $connection->select(
            "SELECT COUNT(*) as count FROM information_schema.statistics 
             WHERE table_schema = ? AND table_name = ? AND index_name = ?",
            [$databaseName, $table, $index]
        );
        return $indexes[0]->count > 0;
    }
};
