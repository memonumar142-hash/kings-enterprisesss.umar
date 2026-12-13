<?php

namespace Database\Seeders;

use App\Models\AvailabilityDay;
use App\Models\TimeSlot;
use Illuminate\Database\Seeder;

class AvailabilitySeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            ['label' => '10:00 AM – 11:00 AM', 'start_time' => '10:00', 'end_time' => '11:00'],
            ['label' => '11:00 AM – 12:00 PM', 'start_time' => '11:00', 'end_time' => '12:00'],
            ['label' => '12:00 PM – 01:00 PM', 'start_time' => '12:00', 'end_time' => '13:00'],
            ['label' => '02:00 PM – 03:00 PM', 'start_time' => '14:00', 'end_time' => '15:00'],
            ['label' => '03:00 PM – 04:00 PM', 'start_time' => '15:00', 'end_time' => '16:00'],
            ['label' => '04:00 PM – 05:00 PM', 'start_time' => '16:00', 'end_time' => '17:00'],
            ['label' => '05:00 PM – 06:00 PM', 'start_time' => '17:00', 'end_time' => '18:00'],
            ['label' => '06:00 PM – 07:00 PM', 'start_time' => '18:00', 'end_time' => '19:00'],
            ['label' => '07:00 PM – 08:00 PM', 'start_time' => '19:00', 'end_time' => '20:00'],
        ];

        foreach ($slots as $index => $slot) {
            TimeSlot::firstOrCreate(
                ['label' => $slot['label']],
                $slot + ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        // Sample availability so booking works out of the box.
        // The owner controls these dates from Admin -> Availability.
        $start = now()->startOfDay();
        $end = now()->addDays(60)->startOfDay();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if ($date->isSunday()) {
                continue;
            }

            AvailabilityDay::firstOrCreate(
                ['date' => $date->toDateString()],
                ['is_open' => true]
            );
        }
    }
}
