<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserTypesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            ['title' => 'software_owner', 'name' => 'Software Owner', 'level' => 1],
            ['title' => 'account_manager', 'name' => 'Account Manager', 'level' => 2],
            ['title' => 'school_owner', 'name' => 'School Owner', 'level' => 2],
            ['title' => 'principal', 'name' => 'Principal', 'level' => 3],
            ['title' => 'teacher', 'name' => 'Teacher', 'level' => 4],
            ['title' => 'accountant', 'name' => 'Accountant', 'level' => 5],
            ['title' => 'librarian', 'name' => 'Librarian', 'level' => 6],
            ['title' => 'parent', 'name' => 'Parent', 'level' => 7],
            ['title' => 'student', 'name' => 'Student', 'level' => 8],
            // Legacy backward-compatibility aliases:
            ['title' => 'super_admin', 'name' => 'Super Admin (Merged to Software Owner)', 'level' => 1],
            ['title' => 'admin', 'name' => 'Admin (Merged to School Owner)', 'level' => 2],
        ];
        DB::table('user_types')->insert($data);
    }
}
