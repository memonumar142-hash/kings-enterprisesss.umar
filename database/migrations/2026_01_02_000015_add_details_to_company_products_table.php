<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->json('colours')->nullable()->after('sizes');
            $table->string('fabric', 150)->nullable()->after('colours');
            $table->boolean('is_featured')->default(false)->after('is_active');
        });

        Schema::create('company_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_product_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_product_images');

        Schema::table('company_products', function (Blueprint $table) {
            $table->dropColumn(['colours', 'fabric', 'is_featured']);
        });
    }
};
