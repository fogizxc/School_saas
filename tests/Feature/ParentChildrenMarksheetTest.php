<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ParentChildrenMarksheetTest extends TestCase
{
    use DatabaseTransactions;

    protected $parent;
    protected $student1;
    protected $student2;
    protected $studentRecord1;
    protected $studentRecord2;

    protected function setUp(): void
    {
        parent::setUp();

        // Find or create parent
        $this->parent = User::where('user_type', 'parent')->first();
        if (!$this->parent) {
            $this->parent = User::factory()->create(['user_type' => 'parent']);
        }

        // Ensure class and section exist
        $classType = \App\Models\ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $class = MyClass::first() ?: MyClass::create(['name' => 'Class 1', 'class_type_id' => $classType->id]);
        $section = Section::first() ?: Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1]);

        $schoolId = $this->parent->school_id ?: 1;
        \App\Services\TenantContext::setSchoolId($schoolId);

        // Ensure canonical child records exist for this test
        StudentRecord::where('my_parent_id', $this->parent->id)->delete();

        $u1 = User::factory()->create(['user_type' => 'student', 'name' => 'Student Rohan', 'school_id' => $schoolId]);
        $this->studentRecord1 = StudentRecord::create([
            'user_id' => $u1->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'my_parent_id' => $this->parent->id,
            'adm_no' => 'ADM-001',
            'session' => '2026-2027',
            'school_id' => $schoolId,
        ]);

        $u2 = User::factory()->create(['user_type' => 'student', 'name' => 'Lillian Crooks', 'school_id' => $schoolId]);
        $this->studentRecord2 = StudentRecord::create([
            'user_id' => $u2->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'my_parent_id' => $this->parent->id,
            'adm_no' => 'ADM-002',
            'session' => '2026-2027',
            'school_id' => $schoolId,
        ]);
    }

    public function test_my_children_page_renders_with_enhanced_cards_and_registry()
    {
        $this->actingAs($this->parent);

        $res = $this->get(route('my_children'));
        $res->assertStatus(200);
        $res->assertSee('My Children');
        $res->assertSee('Enrolled Children Registry');
        $res->assertSee('Marksheet & Whole Year Results', false);
        $res->assertSee('Child Dashboard');
        $res->assertSee('Student Profile');
        $res->assertSee(route('parent.grades', ['child' => $this->studentRecord1->id]));
    }

    public function test_marksheet_loads_with_whole_year_and_term_results()
    {
        $this->actingAs($this->parent);

        // Open marksheet for child 1
        $res = $this->get(route('parent.grades', ['child' => $this->studentRecord1->id]));
        $res->assertStatus(200);
        $res->assertSee('Academics & Performance Marksheets', false);
        $res->assertSee('Whole Year Results');
        $res->assertSee('Subject Assessment Marksheet');
        $res->assertSee('First Term Marksheet');
        $res->assertSee('Second Term Marksheet');
        $res->assertSee('Third Term Marksheet');

        // Open marksheet for child 2
        $res2 = $this->get(route('parent.grades', ['child' => $this->studentRecord2->id]));
        $res2->assertStatus(200);
        $res2->assertSee($this->studentRecord2->user->name);
    }

    public function test_marks_year_selector_redirects_parent_smoothly_without_student_not_found_error()
    {
        $this->actingAs($this->parent);

        // Access year_selector with hashed user_id
        $res = $this->get(route('marks.year_selector', Qs::hash($this->studentRecord1->user_id)));
        $res->assertRedirect(route('parent.grades', ['child' => $this->studentRecord1->id]));

        // Access year_selector with hashed student_record id
        $res2 = $this->get(route('marks.year_selector', Qs::hash($this->studentRecord1->id)));
        $res2->assertRedirect(route('parent.grades', ['child' => $this->studentRecord1->id]));
    }

    public function test_parent_marksheet_pdf_and_print_generation()
    {
        $this->actingAs($this->parent);

        // Test standalone printable A4 view
        $printRes = $this->get(route('parent.grades.print', ['child' => $this->studentRecord1->id, 'term' => 'annual']));
        $printRes->assertStatus(200);
        $printRes->assertSee('OFFICE OF THE REGISTRAR');
        $printRes->assertSee('Cumulative GPA');
        $printRes->assertSee('pdf-watermark');

        // Test binary PDF download
        $pdfRes = $this->get(route('parent.grades.pdf', ['child' => $this->studentRecord1->id, 'term' => 'annual']));
        $pdfRes->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfRes->headers->get('content-type'));
        $this->assertGreaterThan(5000, strlen($pdfRes->getContent()));
    }
}
