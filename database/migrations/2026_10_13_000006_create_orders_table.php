<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->enum('source', ['qr_meja', 'kasir']);
            $table->foreignId('table_id')->nullable()->constrained('tables')->nullOnDelete();
            $table->string('table_number_snapshot')->nullable();
            $table->string('customer_name')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->enum('status', [
                'pending_payment',
                'queued',
                'preparing',
                'ready',
                'completed',
                'cancelled'
            ])->default('pending_payment');
            $table->enum('payment_status', [
                'pending',
                'paid',
                'cancelled',
                'partially_refunded',
                'refunded'
            ])->default('pending');
            $table->string('tracking_token', 64)->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
