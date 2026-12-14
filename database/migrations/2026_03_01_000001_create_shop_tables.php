<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A product without a price stays enquiry-only and cannot be bought online.
        Schema::table('company_products', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('fabric');
        });

        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('email');
            $table->string('phone', 20);
            $table->string('address_line');
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('pincode', 10);
            $table->text('instructions')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->string('payment_method', 20)->default('cod')->index();
            $table->string('payment_status', 20)->default('pending')->index();
            $table->string('status', 20)->default('confirmed')->index();
            $table->string('tracking_number')->nullable();
            $table->string('courier_name')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();

            $table->index('email');
            $table->index('phone');
        });

        Schema::create('shop_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('company_product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('company', 30)->index();
            $table->string('name');
            $table->string('size', 10)->nullable();
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('line_total', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('shop_order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('status', 20)->index();
            $table->string('note')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shop_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('provider', 30)->default('cod');
            $table->string('transaction_id')->nullable()->unique();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_payments');
        Schema::dropIfExists('shop_order_status_history');
        Schema::dropIfExists('shop_order_items');
        Schema::dropIfExists('shop_orders');

        Schema::table('company_products', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
