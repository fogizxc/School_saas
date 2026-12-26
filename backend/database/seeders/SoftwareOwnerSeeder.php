<?php

namespace Database\Seeders;

use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SoftwareOwnerSeeder extends Seeder
{
    /**
     * Seed the authoritative SaaS Platform Owner accounts.
     *
     * @return void
     */
    public function run()
    {
        User::unguard();
        $password = Hash::make('lumora123');

        User::firstOrCreate(
            ['username' => 'raghav'],
            [
                'id' => 1,
                'name' => 'Raghav Sharma',
                'email' => 'raghav@lumoracluster.com',
                'password' => $password,
                'user_type' => 'super_admin',
                'school_id' => null,
                'code' => 'SWO-RAGHAV',
                'must_change_password' => false,
            ]
        );

        User::firstOrCreate(
            ['username' => 'software_owner'],
            [
                'id' => 2,
                'name' => 'Raghav Sharma (Software Owner)',
                'email' => 'owner@lumoracluster.com',
                'password' => $password,
                'user_type' => 'software_owner',
                'school_id' => null,
                'code' => 'SWO-PRIMARY',
                'must_change_password' => false,
            ]
        );
        User::reguard();
    }
}
