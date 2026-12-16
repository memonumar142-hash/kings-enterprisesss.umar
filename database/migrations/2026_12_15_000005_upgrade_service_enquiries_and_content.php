<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            if (! Schema::hasColumn('enquiries', 'organisation')) {
                $table->string('organisation')->nullable()->after('contact_person');
            }
            if (! Schema::hasColumn('enquiries', 'preferred_measurement_date')) {
                $table->date('preferred_measurement_date')->nullable()->after('requirements');
            }
            if (! Schema::hasColumn('enquiries', 'additional_instructions')) {
                $table->text('additional_instructions')->nullable()->after('preferred_measurement_date');
            }
        });

        // Keep the official business details and homepage message in step with
        // the content seeder. Existing admin edits to other keys are untouched.
        $settings = [
            'business_phone_secondary' => '+91 8329421941',
            'business_address' => 'UNITAS Mall, Parge Nagar, Kondhwa Khurd, Pune, Maharashtra – 411048.',
            'hero_headline' => 'Your Uniform, Your Measurements, Our Craftsmanship.',
            'hero_support' => 'Kings Enterprises provides professional customised uniform tailoring services for schools, hotels, hospitals and corporate organisations.',
        ];

        foreach ($settings as $key => $value) {
            if (DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->where('key', $key)->update(['value' => $value, 'updated_at' => now()]);
            } else {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'group' => str_starts_with($key, 'hero_') ? 'content' : 'business',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            foreach (['organisation', 'preferred_measurement_date', 'additional_instructions'] as $column) {
                if (Schema::hasColumn('enquiries', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
