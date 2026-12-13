<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('name');
            $table->string('contact_person');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('category');
            $table->string('uniform_category');
            $table->unsignedInteger('quantity');
            $table->string('fabric')->nullable();
            $table->text('requirements')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status')->default('new')->index();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
