<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->string('collection', 20)->default('regular')->index();
            $table->string('short_description', 300)->nullable();
            $table->json('specifications')->nullable();
        });

        Schema::table('company_products', function (Blueprint $table) {
            $table->index(['company', 'collection']);
        });
    }

    public function down(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->dropIndex(['company', 'collection']);
            $table->dropColumn(['collection', 'short_description', 'specifications']);
        });
    }
};
