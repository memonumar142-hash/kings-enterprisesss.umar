<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            // Kept apart for a clear delivery label. address_line still holds
            // the joined address for older records and documents.
            $table->string('house_number', 100)->nullable()->after('address_line');
            $table->string('street_area', 150)->nullable()->after('house_number');
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropColumn(['house_number', 'street_area']);
        });
    }
};
