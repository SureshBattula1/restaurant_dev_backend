<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_cash_register', function (Blueprint $table) {
            $table->decimal('expected_balance', 10, 2)->nullable()->after('closing_balance');
            $table->decimal('balance_difference', 10, 2)->nullable()->after('expected_balance');
        });
    }

    public function down(): void
    {
        Schema::table('daily_cash_register', function (Blueprint $table) {
            $table->dropColumn(['expected_balance', 'balance_difference']);
        });
    }
};
