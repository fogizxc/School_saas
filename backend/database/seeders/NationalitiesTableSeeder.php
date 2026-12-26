<?php

namespace Database\Seeders;

use App\Models\Nationality;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NationalitiesTableSeeder extends Seeder
{
    /**
     * Run the database seeds with Indian as primary nationality.
     *
     * @return void
     */
    public function run()
    {
        DB::table('nationalities')->delete();

        $nationals = [
            'Indian',
            'Nepali',
            'Bhutanese',
            'Bangladeshi',
            'Sri Lankan',
            'Other',
        ];

        foreach ($nationals as $index => $n) {
            Nationality::create([
                'id' => $index + 1,
                'name' => $n,
            ]);
        }
    }
}
