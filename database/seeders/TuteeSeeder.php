<?php

namespace Database\Seeders;

use App\Models\TuteeCriteria;
use Illuminate\Database\Seeder;

class TuteeSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'Attendance', 'description' => 'Regular presence in class'],
            ['name' => 'Punctuality', 'description' => 'Arriving on time for classes and assemblies'],
            ['name' => 'Uniform', 'description' => 'Neat and proper school uniform compliance'],
            ['name' => 'Cleanliness', 'description' => 'Personal hygiene and desk neatness'],
            ['name' => 'Homework', 'description' => 'Timely completion of daily homework'],
            ['name' => 'Diary care', 'description' => 'Proper maintenance and parent signing of diary'],
        ];

        foreach ($defaults as $row) {
            TuteeCriteria::firstOrCreate(
                ['name' => $row['name']],
                ['description' => $row['description'], 'is_active' => true]
            );
        }
    }
}
