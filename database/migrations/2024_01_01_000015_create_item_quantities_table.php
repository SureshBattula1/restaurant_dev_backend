<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_quantities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            $table->foreignId('location_id')->constrained()->onDelete('cascade');
            $table->foreignId('stock_location_id')->nullable()->constrained('stock_locations')->onDelete('set null');
            $table->decimal('quantity', 10, 2)->default(0);
            $table->decimal('reserved_quantity', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'location_id', 'stock_location_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_quantities');
    }
};




