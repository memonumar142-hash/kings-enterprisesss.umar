<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('organisation')->nullable()->after('phone');
            $table->string('address')->nullable()->after('organisation');
            $table->string('city')->nullable()->after('address');
            $table->string('pincode', 10)->nullable()->after('city');
            $table->timestamp('last_login_at')->nullable()->after('pincode');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'organisation', 'address', 'city', 'pincode', 'last_login_at']);
        });
    }
};
