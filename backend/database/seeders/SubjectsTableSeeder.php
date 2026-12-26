<?php

namespace Database\Seeders;

use App\Models\MyClass;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubjectsTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian Curriculum Subjects.
     *
     * @return void
     */
    public function run()
    {
        DB::table('subjects')->delete();

        $teacher = User::where('user_type', 'teacher')->first();
        $teacherId = $teacher ? $teacher->id : null;

        $subjectsTemplate = [
            ['name' => 'English Language & Literature', 'slug' => 'Eng'],
            ['name' => 'Hindi / Vernacular Language',    'slug' => 'Hin'],
            ['name' => 'Mathematics',                   'slug' => 'Math'],
            ['name' => 'General Science & EVS',          'slug' => 'Sci'],
            ['name' => 'Social Science',                 'slug' => 'SSt'],
            ['name' => 'Computer Science & IT',         'slug' => 'CS'],
        ];

        $classes = MyClass::withoutGlobalScopes()->where('school_id', 1)->get();
        if ($classes->isEmpty()) {
            $classes = MyClass::withoutGlobalScopes()->get();
        }

        $records = [];
        $subId = 1;

        foreach ($classes as $c) {
            foreach ($subjectsTemplate as $sub) {
                $records[] = [
                    'id' => $subId++,
                    'name' => $sub['name'],
                    'slug' => $sub['slug'],
                    'my_class_id' => $c->id,
                    'teacher_id' => $teacherId,
                    'school_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('subjects')->insert($records);
    }
}
