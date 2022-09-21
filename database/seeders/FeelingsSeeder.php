<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Feeling;

class FeelingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        Feeling::truncate();

        $users = [
            ['id' => 1, 'name' => 'Normal'],
            ['id' => 2, 'name' => 'Happy'],
            ['id' => 3, 'name' => 'Tried'],
            ['id' => 4, 'name' => 'Stressed'],
            ['id' => 5, 'name' => 'Satisfied'],
            ['id' => 6, 'name' => 'Refreshed'],
            ['id' => 7, 'name' => 'Thankful'],
        ];
    
        Feeling::insert($users);

    }
}
