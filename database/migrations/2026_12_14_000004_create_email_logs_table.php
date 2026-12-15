<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            // One key per notification, so a repeat action cannot send twice.
            $table->string('dedupe_key', 120)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shop_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('template', 60)->index();
            $table->string('recipient');
            $table->string('subject');
            $table->string('provider', 30)->default('resend');
            $table->string('provider_message_id')->nullable()->unique();
            // queued, sent, delivered, failed, bounced, complained, logged
            $table->string('status', 20)->default('queued')->index();
            $table->text('error')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
