<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian School System Settings.
     *
     * @return void
     */
    public function run()
    {
        DB::table('settings')->delete();

        $data = [
            ['type' => 'current_session', 'description' => '2026-2027'],
            ['type' => 'system_title', 'description' => 'DPA'],
            ['type' => 'system_name', 'description' => 'DELHI PUBLIC ACADEMY'],
            ['type' => 'term_ends', 'description' => '2027-03-31'],
            ['type' => 'term_begins', 'description' => '2026-04-01'],
            ['type' => 'phone', 'description' => '+91 98765 43210'],
            ['type' => 'address', 'description' => 'Sector 14, Dwarka, New Delhi, Delhi 110078, India'],
            ['type' => 'system_email', 'description' => 'info@delhipublicacademy.edu.in'],
            ['type' => 'alt_email', 'description' => 'principal@delhipublicacademy.edu.in'],
            ['type' => 'email_host', 'description' => 'smtp.gmail.com'],
            ['type' => 'email_pass', 'description' => ''],
            ['type' => 'lock_exam', 'description' => 0],
            ['type' => 'logo', 'description' => ''],
            ['type' => 'next_term_fees_j', 'description' => '15000'],
            ['type' => 'next_term_fees_pn', 'description' => '12000'],
            ['type' => 'next_term_fees_p', 'description' => '18000'],
            ['type' => 'next_term_fees_n', 'description' => '12000'],
            ['type' => 'next_term_fees_s', 'description' => '22000'],
            ['type' => 'next_term_fees_c', 'description' => '10000'],
        ];

        DB::table('settings')->insert($data);
    }
}
