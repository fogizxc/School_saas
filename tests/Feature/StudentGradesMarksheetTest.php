<?php

namespace Tests\Feature;

use App\Models\StudentRecord;
use App\Models\TermResultRelease;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentGradesMarksheetTest extends TestCase
{
    use DatabaseTransactions;

    protected $studentUser;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->studentUser = User::where('user_type', 'student')->first();
        if (!$this->studentUser) {
            $this->studentUser = User::factory()->create([
                'user_type' => 'student',
                'name' => 'Student Rohan',
                'username' => 'student_rohan_test',
            ]);
        }

        $this->studentRecord = StudentRecord::where('user_id', $this->studentUser->id)->first();
    }

    public function test_student_grades_page_renders_examination_results_carousel_and_marksheets()
    {
        $this->actingAs($this->studentUser);

        $session = \App\Helpers\Qs::getCurrentSession() ?: '2026/2027';
        $release = TermResultRelease::firstOrNew(['session' => $session]);
        $release->is_released = true;
        $release->exam_name = 'First Term Examination';
        $release->term = 'Term 1';
        $release->save();

        $res = $this->get(route('student.grades'));

        $res->assertStatus(200);
        $res->assertSee('Grades & Academic Standing');
        $res->assertSee('Examination Results Carousel');
        $res->assertSee('Whole Year Results');
        $res->assertSee('First Term Marksheet');
        $res->assertSee('Second Term Marksheet');
        $res->assertSee('Third Term Marksheet');
        $res->assertSee('See Result & Download', false);
        $res->assertSee('Continuous Assessment');
        $res->assertSee('Subject Assessment Marksheet');
        $res->assertSee('Official Student Transcript & Whole Year Results', false);
    }

    public function test_student_grades_respects_principal_moderation_lock()
    {
        $this->actingAs($this->studentUser);

        $session = \App\Helpers\Qs::getCurrentSession() ?: '2026/2027';
        TermResultRelease::where(function($q) use ($session) {
            $q->where('session', $session)
              ->orWhere('session', str_replace('-', '/', $session))
              ->orWhere('session', str_replace('/', '-', $session));
        })->update(['is_released' => false]);

        $release = TermResultRelease::firstOrNew(['session' => $session]);
        $release->is_released = false;
        $release->exam_name = 'First Term Examination';
        $release->term = 'Term 1';
        $release->save();

        $res = $this->get(route('student.grades'));

        $res->assertStatus(200);
        $res->assertSee('Term Examination Results Locked');
        $res->assertSee('Executive Moderation Underway');
    }

    public function test_student_marksheet_pdf_and_print_generation()
    {
        $this->actingAs($this->studentUser);

        // Test standalone printable A4 view
        $printRes = $this->get(route('student.grades.print', ['term' => 'annual']));
        $printRes->assertStatus(200);
        $printRes->assertSee('OFFICE OF THE REGISTRAR');
        $printRes->assertSee('Cumulative GPA');
        $printRes->assertSee('pdf-watermark');

        // Test binary PDF download
        $pdfRes = $this->get(route('student.grades.pdf', ['term' => 'annual']));
        $pdfRes->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfRes->headers->get('content-type'));
        $this->assertGreaterThan(5000, strlen($pdfRes->getContent()));
    }
}
