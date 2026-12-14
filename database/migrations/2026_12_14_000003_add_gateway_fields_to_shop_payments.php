<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_payments', function (Blueprint $table) {
            // The gateway order ID that our status checks and webhooks use.
            $table->string('provider_order_id', 100)->nullable()->after('transaction_id')->index();
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->string('failure_reason')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('shop_payments', function (Blueprint $table) {
            $table->dropColumn(['provider_order_id', 'verified_at', 'failure_reason']);
        });
    }
};
