<?php

namespace Database\Seeders;

use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds with clean, essential accounts.
     *
     * @return void
     */
    public function run()
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('UsersTableSeeder is restricted to local/staging environments to prevent destructive deletion and predictable credentials in production.');
        }

        DB::table('users')->delete();

        $password = Hash::make('lumora123'); // Universal testing password

        $users = [
            // 1. Software Owner / Super Admin
            [
                'id' => 1,
                'name' => 'Raghav Sharma',
                'email' => 'raghav@lumoracluster.com',
                'username' => 'raghav',
                'password' => $password,
                'user_type' => 'super_admin',
                'school_id' => null,
                'code' => 'SWO-RAGHAV',
                'must_change_password' => false,
            ],
            [
                'id' => 2,
                'name' => 'Raghav Sharma (Software Owner)',
                'email' => 'owner@lumoracluster.com',
                'username' => 'software_owner',
                'password' => $password,
                'user_type' => 'software_owner',
                'school_id' => null,
                'code' => 'SWO-PRIMARY',
                'must_change_password' => false,
            ],

            // 2. School Admin
            [
                'id' => 3,
                'name' => 'Rajiv Kapoor (School Admin)',
                'email' => 'admin@school.test',
                'password' => $password,
                'user_type' => 'admin',
                'username' => 'admin',
                'school_id' => 1,
                'code' => 'ADM-KAPOOR',
                'must_change_password' => false,
            ],

            // 3. School Owner
            [
                'id' => 4,
                'name' => 'Vikramaditya Singhania (School Owner)',
                'email' => 'owner@school.test',
                'username' => 'school_owner',
                'password' => $password,
                'user_type' => 'school_owner',
                'school_id' => 1,
                'code' => 'OWN-SINGHANIA',
                'must_change_password' => false,
            ],

            // 4. Principal
            [
                'id' => 5,
                'name' => 'Dr. Ananya Iyer (Principal)',
                'email' => 'principal@school.test',
                'username' => 'principal',
                'password' => $password,
                'user_type' => 'principal',
                'school_id' => 1,
                'code' => 'PRN-IYER',
                'must_change_password' => false,
            ],

            // 5. Account Manager (SaaS Operations)
            [
                'id' => 6,
                'name' => 'Aakash Verma (Account Manager)',
                'email' => 'manager@lumora.test',
                'username' => 'account_manager',
                'password' => $password,
                'user_type' => 'account_manager',
                'school_id' => 1,
                'code' => 'ACM-VERMA',
                'must_change_password' => false,
            ],

            // 6. Accountant / Bursar
            [
                'id' => 7,
                'name' => 'Rajesh Mehta (Accountant)',
                'email' => 'accountant@school.test',
                'username' => 'accountant',
                'password' => $password,
                'user_type' => 'accountant',
                'school_id' => 1,
                'code' => 'ACC-MEHTA',
                'must_change_password' => false,
            ],

            // 7. Teacher
            [
                'id' => 8,
                'name' => 'Sunita Sharma (Teacher)',
                'email' => 'teacher@school.test',
                'username' => 'teacher',
                'password' => $password,
                'user_type' => 'teacher',
                'school_id' => 1,
                'code' => 'TCH-SHARMA',
                'must_change_password' => false,
            ],

            // 8. Librarian
            [
                'id' => 9,
                'name' => 'Priya Nair (Librarian)',
                'email' => 'librarian@school.test',
                'username' => 'librarian',
                'password' => $password,
                'user_type' => 'librarian',
                'school_id' => 1,
                'code' => 'LIB-NAIR',
                'must_change_password' => false,
            ],

            // 9. Parent
            [
                'id' => 10,
                'name' => 'Ramesh Gupta (Parent)',
                'email' => 'parent@school.test',
                'username' => 'parent',
                'password' => $password,
                'user_type' => 'parent',
                'school_id' => 1,
                'code' => 'PAR-GUPTA',
                'phone' => '+91 98765 11111',
                'must_change_password' => false,
            ],
        ];

        User::unguard();
        foreach ($users as $u) {
            User::create($u);
        }
        User::reguard();
    }
}
