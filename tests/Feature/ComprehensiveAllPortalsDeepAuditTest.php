<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ComprehensiveAllPortalsDeepAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected $superAdmin;
    protected $principal;
    protected $teacher;
    protected $accountant;
    protected $parent;
    protected $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::where('user_type', 'super_admin')->first() ?: User::factory()->create(['user_type' => 'super_admin']);
        $this->teacher = User::where('user_type', 'teacher')->first() ?: User::factory()->create(['user_type' => 'teacher']);
        $this->accountant = User::where('user_type', 'accountant')->first() ?: User::factory()->create(['user_type' => 'accountant']);
        $this->parent = User::where('user_type', 'parent')->first() ?: User::factory()->create(['user_type' => 'parent']);
        $this->student = User::where('user_type', 'student')->first() ?: User::factory()->create(['user_type' => 'student']);
        $this->principal = User::where('user_type', 'admin')->first() ?: $this->superAdmin;

        $classType = \App\Models\ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $class = \App\Models\MyClass::first() ?: \App\Models\MyClass::create(['name' => 'Class 1', 'class_type_id' => $classType->id]);
        $section = \App\Models\Section::first() ?: \App\Models\Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1, 'teacher_id' => $this->teacher->id]);
        $section->update(['teacher_id' => $this->teacher->id]);

        $sr = \App\Models\StudentRecord::where('user_id', $this->student->id)->first();
        if (!$sr) {
            \App\Models\StudentRecord::create([
                'user_id' => $this->student->id,
                'my_parent_id' => $this->parent->id,
                'my_class_id' => $class->id,
                'section_id' => $section->id,
                'adm_no' => 'ADM-COMP-01',
                'session' => '2026-2027',
                'school_id' => 1,
            ]);
        } else {
            $sr->update(['my_parent_id' => $this->parent->id, 'my_class_id' => $class->id, 'section_id' => $section->id]);
        }
    }

    public function test_parent_portal_all_pages_render_without_flaws()
    {
        $this->actingAs($this->parent);

        $routes = [
            'parent.dashboard',
            'parent.attendance',
            'parent.grades',
            'parent.reports',
            'parent.fees',
            'parent.homework',
            'parent.communication',
            'parent.calendar',
            'parent.support',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $this->assertEquals(200, $response->getStatusCode(), "Parent route [{$route}] failed with status " . $response->getStatusCode());
        }
    }

    public function test_student_portal_all_pages_render_without_flaws()
    {
        $this->actingAs($this->student);

        $routes = [
            'student.dashboard',
            'student.classes',
            'student.assignments',
            'student.grades',
            'student.reports',
            'student.attendance',
            'student.schedule',
            'student.fees',
            'student.activities',
            'student.library',
            'student.support',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $this->assertEquals(200, $response->getStatusCode(), "Student route [{$route}] failed with status " . $response->getStatusCode());
        }
    }

    public function test_teacher_portal_core_pages_render_without_flaws()
    {
        $this->actingAs($this->teacher);
        session(['teacher_is_class_teacher' => true]);

        $routes = [
            'teacher.dashboard',
            'teacher.classes',
            'teacher.students',
            'teacher.attendance',
            'teacher.gradebook',
            'teacher.assignments',
            'teacher.planner',
            'teacher.communications',
            'teacher.noticeboard',
            'teacher.thoughts',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $this->assertEquals(200, $response->getStatusCode(), "Teacher route [{$route}] failed with status " . $response->getStatusCode());
        }
    }

    public function test_accountant_portal_core_pages_render_without_flaws()
    {
        $this->actingAs($this->accountant);

        $routes = [
            'accountant.dashboard',
            'accountant.verifications',
            'accountant.daily_report',
            'accountant.audit_trail',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $this->assertEquals(200, $response->getStatusCode(), "Accountant route [{$route}] failed with status " . $response->getStatusCode());
        }
    }

    public function test_principal_portal_core_pages_render_without_flaws()
    {
        $this->actingAs($this->superAdmin);

        $routes = [
            'principal.dashboard',
            'principal.communications',
            'principal.faculty',
            'principal.performance',
            'principal.discipline',
            'principal.academics',
            'principal.certificates',
            'principal.approvals',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $this->assertEquals(200, $response->getStatusCode(), "Principal route [{$route}] failed with status " . $response->getStatusCode());
        }
    }
}
