<?php

namespace Database\Seeders;

use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SchoolsTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Primary Indian School Organization.
     *
     * @return void
     */
    public function run()
    {
        DB::table('schools')->delete();

        School::unguarded(function () {
            School::create([
                'id' => 1,
                'name' => 'Delhi Public Academy',
                'slug' => 'delhi-public-academy',
                'code' => 'DPA',
                'email' => 'info@delhipublicacademy.edu.in',
                'phone' => '+91 98765 43210',
                'address' => 'Sector 14, Dwarka, New Delhi, Delhi 110078, India',
                'state' => 'Delhi',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addYears(2),
            ]);
        });
    }
}
