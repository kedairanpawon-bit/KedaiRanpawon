<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('has_size')->default(true)->after('availability');
            $table->boolean('has_temperature')->default(true)->after('has_size');
            $table->boolean('has_sugar')->default(true)->after('has_temperature');
            $table->boolean('has_options')->default(true)->after('has_sugar');
            $table->json('temperatures')->nullable()->after('has_options');
            $table->json('sugar_levels')->nullable()->after('temperatures');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('temperature_snapshot')->nullable()->after('variant_name_snapshot');
            $table->string('sugar_snapshot')->nullable()->after('temperature_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'has_size',
                'has_temperature',
                'has_sugar',
                'has_options',
                'temperatures',
                'sugar_levels',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'temperature_snapshot',
                'sugar_snapshot',
            ]);
        });
    }
};
