<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category_label')->nullable();
            $table->string('icon')->default('scissors');
            $table->string('tagline')->nullable();
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->json('features')->nullable();
            $table->json('audience')->nullable();
            $table->string('image_path')->nullable();
            $table->string('cta_label')->default('Request a Quote');
            $table->string('cta_type')->default('quote');
            $table->string('enquiry_uniform')->nullable();
            $table->string('appointment_service')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
