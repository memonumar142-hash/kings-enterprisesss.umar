<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            // A null quantity means the item is made to order and stock is not tracked.
            $table->unsignedInteger('stock_quantity')->nullable()->after('price');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('stock_quantity');
            $table->boolean('is_available')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->dropColumn(['stock_quantity', 'low_stock_threshold', 'is_available']);
        });
    }
};
