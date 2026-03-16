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
        Schema::create('menu_item_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->onDelete('cascade');
            $table->string('name'); // e.g., "Full", "Half", "100ml", "500ml", "1 Liter"
            $table->string('slug'); // e.g., "full", "half", "100ml"
            $table->decimal('price', 10, 2); // variant-specific price
            $table->integer('display_order')->default(0); // for sorting variants
            $table->boolean('is_default')->default(false); // default variant
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index('menu_item_id');
            $table->index('status');
            $table->index('display_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_item_variants');
    }
};
