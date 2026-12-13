<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('availability_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->boolean('is_open')->default(true);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('slot_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('availability_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['availability_day_id', 'time_slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_blocks');
        Schema::dropIfExists('availability_days');
        Schema::dropIfExists('time_slots');
    }
};
