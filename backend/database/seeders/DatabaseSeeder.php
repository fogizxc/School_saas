<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * In Live / Production mode, this seeds ONLY foundational master tables and the SaaS Software Owner.
     * Zero dummy schools or dummy students are seeded.
     *
     * @return void
     */
    public function run()
    {
        // 1. Foundational System Master Configuration
        $this->call(BloodGroupsTableSeeder::class);
        $this->call(ClassTypesTableSeeder::class);
        $this->call(UserTypesTableSeeder::class);
        $this->call(GradesTableSeeder::class);
        $this->call(NationalitiesTableSeeder::class);
        $this->call(StatesTableSeeder::class);
        $this->call(LgasTableSeeder::class);
        $this->call(SettingsTableSeeder::class);
        $this->call(SkillsTableSeeder::class);

        // 2. Authoritative SaaS Platform Owner Account
        $this->call(SoftwareOwnerSeeder::class);

        // 3. Optional Demo / Testing School Data (Strictly disabled unless explicit SEED_DEMO_DATA=true)
        if (config('app.seed_demo_data', env('SEED_DEMO_DATA', false))) {
            $this->call(SchoolsTableSeeder::class);
            $this->call(DormsTableSeeder::class);
            $this->call(MyClassesTableSeeder::class);
            $this->call(UsersTableSeeder::class);
            $this->call(SubjectsTableSeeder::class);
            $this->call(SectionsTableSeeder::class);
            $this->call(StudentRecordsTableSeeder::class);
        }
    }
}
