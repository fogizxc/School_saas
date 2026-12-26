<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MyClassesTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian K-12 Classes.
     *
     * @return void
     */
    public function run()
    {
        DB::table('my_classes')->delete();

        $classes = [
            // Pre-Primary (class_type_id: 1)
            ['id' => 1,  'name' => 'Nursery',  'class_type_id' => 1, 'school_id' => 1, 'pipeline_order' => 1],
            ['id' => 2,  'name' => 'LKG',      'class_type_id' => 1, 'school_id' => 1, 'pipeline_order' => 2],
            ['id' => 3,  'name' => 'UKG',      'class_type_id' => 1, 'school_id' => 1, 'pipeline_order' => 3],

            // Primary School (class_type_id: 2)
            ['id' => 4,  'name' => 'Class 1',  'class_type_id' => 2, 'school_id' => 1, 'pipeline_order' => 4],
            ['id' => 5,  'name' => 'Class 2',  'class_type_id' => 2, 'school_id' => 1, 'pipeline_order' => 5],
            ['id' => 6,  'name' => 'Class 3',  'class_type_id' => 2, 'school_id' => 1, 'pipeline_order' => 6],
            ['id' => 7,  'name' => 'Class 4',  'class_type_id' => 2, 'school_id' => 1, 'pipeline_order' => 7],
            ['id' => 8,  'name' => 'Class 5',  'class_type_id' => 2, 'school_id' => 1, 'pipeline_order' => 8],

            // Middle School (class_type_id: 3)
            ['id' => 9,  'name' => 'Class 6',  'class_type_id' => 3, 'school_id' => 1, 'pipeline_order' => 9],
            ['id' => 10, 'name' => 'Class 7',  'class_type_id' => 3, 'school_id' => 1, 'pipeline_order' => 10],
            ['id' => 11, 'name' => 'Class 8',  'class_type_id' => 3, 'school_id' => 1, 'pipeline_order' => 11],

            // Secondary School (class_type_id: 4)
            ['id' => 12, 'name' => 'Class 9',  'class_type_id' => 4, 'school_id' => 1, 'pipeline_order' => 12],
            ['id' => 13, 'name' => 'Class 10', 'class_type_id' => 4, 'school_id' => 1, 'pipeline_order' => 13],

            // Senior Secondary (class_type_id: 5)
            ['id' => 14, 'name' => 'Class 11', 'class_type_id' => 5, 'school_id' => 1, 'pipeline_order' => 14],
            ['id' => 15, 'name' => 'Class 12', 'class_type_id' => 5, 'school_id' => 1, 'pipeline_order' => 15],
        ];

        DB::table('my_classes')->insert($classes);
    }
}
