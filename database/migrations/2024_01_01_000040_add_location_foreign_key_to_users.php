<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check if location_id column exists and add it if not
        if (!Schema::hasColumn('users', 'location_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('location_id')->nullable()->after('password');
            });
        }

        // Add foreign key constraint (skip for SQLite as it doesn't support adding FKs to existing tables)
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('location_id')->references('id')->on('locations')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['location_id']);
            });
        }
        
        if (Schema::hasColumn('users', 'location_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('location_id');
            });
        }
    }
};

