<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_slug');
            $table->string('service_name');
            $table->string('name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('organisation')->nullable();
            $table->unsignedSmallInteger('people_count')->default(1);
            $table->date('appointment_date');
            $table->foreignId('time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->string('time_label');
            $table->string('slot_key')->nullable()->unique();
            $table->string('appointment_type')->default('shop');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['appointment_date', 'status']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
