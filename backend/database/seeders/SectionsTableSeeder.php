<?php

namespace Database\Seeders;

use App\Models\MyClass;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SectionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian School Sections (A & B for each class).
     *
     * @return void
     */
    public function run()
    {
        DB::table('sections')->delete();

        $classes = MyClass::withoutGlobalScopes()->where('school_id', 1)->orderBy('pipeline_order')->get();
        if ($classes->isEmpty()) {
            $classes = MyClass::withoutGlobalScopes()->get();
        }

        $sections = [];
        $secId = 1;

        foreach ($classes as $c) {
            $sections[] = [
                'id' => $secId++,
                'name' => 'A',
                'my_class_id' => $c->id,
                'active' => 1,
                'school_id' => 1,
            ];
            $sections[] = [
                'id' => $secId++,
                'name' => 'B',
                'my_class_id' => $c->id,
                'active' => 1,
                'school_id' => 1,
            ];
        }

        DB::table('sections')->insert($sections);
    }
}
