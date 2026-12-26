<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DormsTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian School Houses / Hostels.
     *
     * @return void
     */
    public function run()
    {
        DB::table('dorms')->delete();

        $data = [
            ['id' => 1, 'name' => 'Tagore House',   'description' => 'Courage, Literature & Arts', 'school_id' => 1],
            ['id' => 2, 'name' => 'Ashoka House',   'description' => 'Valor, Integrity & Leadership', 'school_id' => 1],
            ['id' => 3, 'name' => 'Raman House',    'description' => 'Science, Inquiry & Logic', 'school_id' => 1],
            ['id' => 4, 'name' => 'Shivaji House',  'description' => 'Resilience & Discipline', 'school_id' => 1],
            ['id' => 5, 'name' => 'Kalam House',    'description' => 'Innovation & Dedication', 'school_id' => 1],
        ];

        DB::table('dorms')->insert($data);
    }
}
