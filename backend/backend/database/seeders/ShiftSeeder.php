<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
   public function run()
{
    \App\Models\Shift::updateOrCreate(
        ['id' => 1],
        ['name' => 'Sáng', 'start_time' => '08:00:00', 'end_time' => '12:00:00']
    );
    \App\Models\Shift::updateOrCreate(
        ['id' => 2],
        ['name' => 'Chiều', 'start_time' => '13:00:00', 'end_time' => '17:00:00']
    );
    \App\Models\Shift::updateOrCreate(
        ['id' => 3],
        ['name' => 'Tối', 'start_time' => '18:00:00', 'end_time' => '22:00:00']
    );
}
}
