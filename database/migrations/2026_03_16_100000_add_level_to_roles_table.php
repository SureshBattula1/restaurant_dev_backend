<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->unsignedInteger('level')->nullable()->after('description');
        });

        // Backfill existing roles: lower number = higher authority
        $levels = [
            'super-admin' => 1,
            'admin' => 2,
            'manager' => 3,
            'cashier' => 4,
            'kitchen-staff' => 5,
            'inventory-staff' => 6,
        ];

        foreach ($levels as $slug => $level) {
            DB::table('roles')->where('slug', $slug)->update(['level' => $level]);
        }
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
