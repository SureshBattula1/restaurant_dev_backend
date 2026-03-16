<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->unique();
            $table->foreignId('category_id')->nullable()->constrained('item_categories')->onDelete('set null');
            $table->enum('type', ['product', 'ingredient'])->default('product');
            $table->string('unit')->default('pcs');
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('track_quantity')->default(true);
            $table->integer('low_stock_threshold')->default(10);
            $table->boolean('expiry_tracking')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index('category_id');
            $table->index('type');
            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};




