<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_suspended_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_suspended_id')->constrained('sales_suspended')->onDelete('cascade');
            $table->enum('payment_method', ['cash', 'card', 'upi', 'razorpay', 'stripe']);
            $table->decimal('amount', 10, 2);
            $table->string('reference_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_suspended_payments');
    }
};




