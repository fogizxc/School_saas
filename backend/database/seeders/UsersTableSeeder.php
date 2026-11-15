<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Helpers\Qs;
use Illuminate\Support\Str;

class UsersTableSeeder extends Seeder
{

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('UsersTableSeeder is restricted to local/staging environments to prevent destructive deletion and predictable credentials in production.');
        }

        DB::table('users')->delete();

        $this->createNewUsers();
        $this->createManyUsers(3);
    }

    protected function createNewUsers()
    {
        $password = Hash::make('lumora123'); // Default user password

        $d = [

            [
                'name' => 'Raghav Sharma',
                'email' => 'raghav@lumoracluster.com',
                'username' => 'raghav',
                'password' => $password,
                'user_type' => 'super_admin',
                'school_id' => null,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Admin KORA',
                'email' => 'admin@admin.com',
                'password' => $password,
                'user_type' => 'admin',
                'username' => 'admin',
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Raghav Sharma (Software Owner)',
                'email' => 'owner@lumoracluster.com',
                'username' => 'software_owner',
                'password' => $password,
                'user_type' => 'software_owner',
                'school_id' => null,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Operations Account Manager',
                'email' => 'manager@lumora.test',
                'username' => 'account_manager',
                'password' => $password,
                'user_type' => 'account_manager',
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Sir Arthur (School Owner)',
                'email' => 'owner@school.test',
                'username' => 'school_owner',
                'password' => $password,
                'user_type' => 'school_owner',
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Dr. Eleanor Vance (Principal)',
                'email' => 'principal@school.test',
                'username' => 'principal',
                'password' => $password,
                'user_type' => 'principal',
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Clara Bennett (Librarian)',
                'email' => 'librarian@school.test',
                'username' => 'librarian',
                'password' => $password,
                'user_type' => 'librarian',
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Teacher Chike',
                'email' => 'teacher@teacher.com',
                'user_type' => 'teacher',
                'username' => 'teacher',
                'password' => $password,
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Parent Kaba',
                'email' => 'parent@parent.com',
                'user_type' => 'parent',
                'username' => 'parent',
                'password' => $password,
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],

            [
                'name' => 'Accountant Jeff',
                'email' => 'accountant@accountant.com',
                'user_type' => 'accountant',
                'username' => 'accountant',
                'password' => $password,
                'school_id' => 1,
                'code' => strtoupper(Str::random(10)),
                'remember_token' => Str::random(10),
            ],
        ];
        DB::table('users')->insert($d);
    }

    protected function createManyUsers(int $count)
    {
        $data = [];
        $user_type = Qs::getAllUserTypes(['super_admin', 'librarian', 'student']);

        for ($i = 1; $i <= $count; $i++) {

            foreach ($user_type as $k => $ut) {

                $data[] = [
                    'name' => ucfirst($user_type[$k]) . ' ' . $i,
                    'email' => $user_type[$k] . $i . '@' . $user_type[$k] . '.com',
                    'user_type' => $user_type[$k],
                    'username' => $user_type[$k] . $i,
                    'password' => Hash::make($user_type[$k]),
                    'school_id' => 1,
                    'code' => strtoupper(Str::random(10)),
                    'remember_token' => Str::random(10),
                ];

            }

        }

        DB::table('users')->insert($data);
    }
}
