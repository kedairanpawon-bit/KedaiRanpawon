<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->enum('revision_type', ['item_replacement', 'item_cancellation', 'price_adjustment']);
            $table->string('reason')->nullable();
            $table->decimal('old_total', 12, 2);
            $table->decimal('new_total', 12, 2);
            $table->decimal('difference_amount', 12, 2);
            $table->json('details')->nullable();
            $table->boolean('approved_by_customer')->default(false);
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_revisions');
    }
};
