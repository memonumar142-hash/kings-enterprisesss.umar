<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('reference')->constrained()->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('reference')->constrained()->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
