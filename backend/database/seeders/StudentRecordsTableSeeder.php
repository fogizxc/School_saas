<?php

namespace Database\Seeders;

use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentRecordsTableSeeder extends Seeder
{
    /**
     * Seed exactly two clean, representative Indian scholars so the application
     * remains uncluttered while all automated testing suites retain valid target records.
     *
     * @return void
     */
    public function run()
    {
        DB::table('student_records')->delete();

        $class10 = MyClass::withoutGlobalScopes()->where('name', 'Class 10')->first()
            ?: MyClass::withoutGlobalScopes()->find(13)
            ?: MyClass::withoutGlobalScopes()->first();

        $sectionA = Section::withoutGlobalScopes()->where('my_class_id', $class10->id)->first()
            ?: Section::withoutGlobalScopes()->first();

        $parent = User::where('user_type', 'parent')->first();
        $parentId = $parent ? $parent->id : null;
        $password = Hash::make('lumora123');

        $delhiState = \App\Models\State::where('name', 'Delhi')->first();
        $delhiStateId = $delhiState ? $delhiState->id : 32;
        $dwarkaLga = \App\Models\Lga::where('name', 'South West Delhi (Dwarka)')->first();
        $southDelhiLga = \App\Models\Lga::where('name', 'South Delhi')->first();

        // Scholar 1: Aarav Sharma (Primary testing scholar)
        $user1 = User::create([
            'name' => 'Aarav Sharma',
            'first_name' => 'Aarav',
            'last_name' => 'Sharma',
            'user_type' => 'student',
            'username' => 'student',
            'password' => $password,
            'email' => 'aarav.sharma@school.test',
            'phone' => '+91 98765 44001',
            'gender' => 'Male',
            'dob' => '2010-05-14',
            'address' => 'Flat 302, Palm Greens, Dwarka Sector 11',
            'city' => 'New Delhi',
            'state_id' => $delhiStateId,
            'lga_id' => $dwarkaLga ? $dwarkaLga->id : null,
            'nal_id' => 1, // Indian
            'school_id' => 1,
            'code' => 'STD-AARAV',
            'must_change_password' => false,
        ]);

        StudentRecord::create([
            'user_id' => $user1->id,
            'school_id' => 1,
            'my_class_id' => $class10->id,
            'section_id' => $sectionA->id,
            'my_parent_id' => $parentId,
            'adm_no' => 'DPA-2026-0001',
            'roll_number' => 1,
            'session' => '2026-2027',
            'year_admitted' => '2026',
            'admission_date' => '2026-04-01',
            'student_status' => 'active',
            'father_name' => 'Ramesh Sharma',
            'father_phone' => '+91 98765 11111',
            'mother_name' => 'Kavita Sharma',
            'mother_phone' => '+91 98765 22222',
            'emergency_contact_name' => 'Ramesh Sharma',
            'emergency_contact_phone' => '+91 98765 11111',
            'grad' => 0,
        ]);

        // Scholar 2: Ananya Patel (Secondary testing scholar)
        $user2 = User::create([
            'name' => 'Ananya Patel',
            'first_name' => 'Ananya',
            'last_name' => 'Patel',
            'user_type' => 'student',
            'username' => 'ananya',
            'password' => $password,
            'email' => 'ananya.patel@school.test',
            'phone' => '+91 98765 44002',
            'gender' => 'Female',
            'dob' => '2010-09-22',
            'address' => 'B-44, Gulmohar Enclave',
            'city' => 'New Delhi',
            'state_id' => $delhiStateId,
            'lga_id' => $southDelhiLga ? $southDelhiLga->id : null,
            'nal_id' => 1, // Indian
            'school_id' => 1,
            'code' => 'STD-ANANYA',
            'must_change_password' => false,
        ]);

        StudentRecord::create([
            'user_id' => $user2->id,
            'school_id' => 1,
            'my_class_id' => $class10->id,
            'section_id' => $sectionA->id,
            'my_parent_id' => $parentId,
            'adm_no' => 'DPA-2026-0002',
            'roll_number' => 2,
            'session' => '2026-2027',
            'year_admitted' => '2026',
            'admission_date' => '2026-04-01',
            'student_status' => 'active',
            'father_name' => 'Suresh Patel',
            'father_phone' => '+91 98765 33333',
            'mother_name' => 'Meena Patel',
            'mother_phone' => '+91 98765 44444',
            'emergency_contact_name' => 'Suresh Patel',
            'emergency_contact_phone' => '+91 98765 33333',
            'grad' => 0,
        ]);
    }
}
