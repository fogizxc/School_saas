<?php

namespace Tests\Feature;

use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentReportsTabTest extends TestCase
{
    use DatabaseTransactions;

    protected $student;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::where('user_type', 'student')->first();
        $this->studentRecord = StudentRecord::where('user_id', $this->student->id)->first();
    }

    public function test_student_reports_tab_loads_successfully_with_dossier_data()
    {
        $this->actingAs($this->student);

        $response = $this->get(route('student.reports'));

        $response->assertStatus(200);
        $response->assertSee('Official Reports & Dossier');
        $response->assertSee('All Reports');
        $response->assertSee('Circulars');
        $response->assertSee('Honors & Distinctions');
        $response->assertSee('Official Documents');
        $response->assertSee('Disciplinary Records');
        $response->assertSee('Print Dossier');
    }

    public function test_student_dashboard_has_clean_link_to_reports_tab()
    {
        $this->actingAs($this->student);

        $response = $this->get(route('student.dashboard'));

        $response->assertStatus(200);
        $response->assertSee(route('student.reports'));
        $response->assertSee('Reports');
    }
}
