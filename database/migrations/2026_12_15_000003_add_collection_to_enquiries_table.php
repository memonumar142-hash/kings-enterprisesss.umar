<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('collection', 50)->nullable()->after('uniform_category');
            $table->string('product_name', 150)->nullable()->after('collection');
            $table->text('last_response')->nullable()->after('admin_note');
            $table->timestamp('responded_at')->nullable()->after('last_response');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['collection', 'product_name', 'last_response', 'responded_at']);
        });
    }
};
