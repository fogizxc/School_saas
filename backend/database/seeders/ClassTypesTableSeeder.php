<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassTypesTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian School Class Types.
     *
     * @return void
     */
    public function run()
    {
        DB::table('class_types')->delete();

        $data = [
            ['id' => 1, 'name' => 'Pre-Primary', 'code' => 'PRE'],
            ['id' => 2, 'name' => 'Primary', 'code' => 'PRM'],
            ['id' => 3, 'name' => 'Middle School', 'code' => 'MID'],
            ['id' => 4, 'name' => 'Secondary School', 'code' => 'SEC'],
            ['id' => 5, 'name' => 'Senior Secondary', 'code' => 'SRSEC'],
        ];

        DB::table('class_types')->insert($data);
    }
}
