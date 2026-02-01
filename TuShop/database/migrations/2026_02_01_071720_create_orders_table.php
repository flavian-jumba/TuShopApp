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
Schema::create('orders', function (Blueprint $table) {
    $table->id();

    $table->foreignId('customer_id')
        ->constrained('users')
        ->restrictOnDelete();

    $table->decimal('total_amount', 12, 2);

    $table->string('status')->index();         // pending, paid, delivered, cancelled
    $table->string('payment_status')->index(); // unpaid, paid

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
