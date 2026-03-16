<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // people: add whatsapp_number
        Schema::table('people', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable()->after('phone');
        });

        // suppliers: add whatsapp_number
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable()->after('payment_terms');
        });

        // purchase_orders: add secure_token, token_expires_at
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('secure_token', 64)->nullable()->unique()->after('notes');
            $table->timestamp('token_expires_at')->nullable()->after('secure_token');
        });

        // Migrate status values to new enum
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'CREATED'");
        }
        DB::table('purchase_orders')->where('status', 'pending')->update(['status' => 'CREATED']);
        DB::table('purchase_orders')->where('status', 'partial')->update(['status' => 'RECEIVED']);
        DB::table('purchase_orders')->where('status', 'received')->update(['status' => 'COMPLETED']);
        DB::table('purchase_orders')->where('status', 'cancelled')->update(['status' => 'CANCELLED']);

        // purchase_items: add required_qty, supplier_qty, price
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('required_qty', 10, 2)->default(0)->after('item_id');
            $table->decimal('supplier_qty', 10, 2)->nullable()->after('required_qty');
            $table->decimal('price', 10, 2)->nullable()->after('supplier_qty');
        });

        // Backfill required_qty from quantity
        foreach (DB::table('purchase_items')->get() as $row) {
            DB::table('purchase_items')->where('id', $row->id)->update(['required_qty' => $row->quantity]);
        }
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn('whatsapp_number');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('whatsapp_number');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['secure_token', 'token_expires_at']);
        });

        DB::table('purchase_orders')->where('status', 'CREATED')->update(['status' => 'pending']);
        DB::table('purchase_orders')->where('status', 'SENT_TO_SUPPLIER')->update(['status' => 'pending']);
        DB::table('purchase_orders')->where('status', 'SUPPLIER_SUBMITTED')->update(['status' => 'pending']);
        DB::table('purchase_orders')->where('status', 'CONFIRMED')->update(['status' => 'pending']);
        DB::table('purchase_orders')->where('status', 'RECEIVED')->update(['status' => 'partial']);
        DB::table('purchase_orders')->where('status', 'COMPLETED')->update(['status' => 'received']);
        DB::table('purchase_orders')->where('status', 'CANCELLED')->update(['status' => 'cancelled']);

        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending'");
        }

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['required_qty', 'supplier_qty', 'price']);
        });
    }
};
