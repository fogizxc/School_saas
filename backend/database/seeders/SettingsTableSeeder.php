<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('settings')->delete();

        $data = [
            ['type' => 'current_session', 'description' => '2025-2026'],
            ['type' => 'system_title', 'description' => 'LCA'],
            ['type' => 'system_name', 'description' => 'LUMORA CLUSTER ACADEMY'],
            ['type' => 'term_ends', 'description' => '7/10/2026'],
            ['type' => 'term_begins', 'description' => '7/10/2025'],
            ['type' => 'phone', 'description' => '+91 98765 43210'],
            ['type' => 'address', 'description' => 'Knowledge Boulevard, New Delhi, India'],
            ['type' => 'system_email', 'description' => 'contact@lumoracluster.com'],
            ['type' => 'alt_email', 'description' => ''],
            ['type' => 'email_host', 'description' => ''],
            ['type' => 'email_pass', 'description' => ''],
            ['type' => 'lock_exam', 'description' => 0],
            ['type' => 'logo', 'description' => ''],
            ['type' => 'next_term_fees_j', 'description' => '20000'],
            ['type' => 'next_term_fees_pn', 'description' => '25000'],
            ['type' => 'next_term_fees_p', 'description' => '25000'],
            ['type' => 'next_term_fees_n', 'description' => '25600'],
            ['type' => 'next_term_fees_s', 'description' => '15600'],
            ['type' => 'next_term_fees_c', 'description' => '1600'],
        ];

        DB::table('settings')->insert($data);

    }
}
