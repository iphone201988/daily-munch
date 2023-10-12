<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DefaultMealTime extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //

        $defaultMealTime = [
            [
                'name' => '8:00 am',
                'time' => '08:00:00',
                'is_active' => 1,
            ],
            
            [
                'name' => '12:00 pm',
                'time' => '12:00:00',
                'is_active' => 1,
            ],
            [
                'name' => '06:00 pm',
                'time' => '18:00:00',
                'is_active' => 1,
            ],
            // Add more categories as needed
        ];

        // Insert the data into the 'categories' table
        DB::table('default_meal_times')->insert($defaultMealTime);


    }
}
