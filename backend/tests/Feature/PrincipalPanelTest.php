<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\FeeAuditLog;
use App\Models\ParentPrincipalInquiry;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\PrincipalAppointment;
use App\Models\PrincipalHonor;
use App\Models\StaffLeaveRequest;
use App\Models\StudentRecord;
use App\Models\TermResultRelease;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PrincipalPanelTest extends TestCase
{
    use DatabaseTransactions;

    protected $principal;
    protected $teacher;
    protected $substituteTeacher;
    protected $parent;
    protected $student;
    protected $studentRecord;
    protected $exam;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Services\TenantContext::clearOverride();

        $this->principal = User::whereIn('user_type', ['admin', 'super_admin'])->first() ?? User::create([
            'name' => 'Dr. Eleanor Vance, Ph.D.',
            'email' => 'principal.vance@lumora.edu',
            'username' => 'principal_vance',
            'user_type' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::where('user_type', 'teacher')->first() ?? User::create([
            'name' => 'Prof. Marcus Vance',
            'email' => 'teacher.marcus@lumora.edu',
            'username' => 'teacher_marcus',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
        ]);

        $this->substituteTeacher = User::where('user_type', 'teacher')->where('id', '!=', $this->teacher->id)->first() ?? User::create([
            'name' => 'Dr. Alistair Finch',
            'email' => 'teacher.finch@lumora.edu',
            'username' => 'teacher_finch',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
        ]);

        $this->parent = User::where('user_type', 'parent')->first() ?? User::create([
            'name' => 'Lady Katherine Thorne',
            'email' => 'parent.thorne@lumora.edu',
            'username' => 'parent_thorne',
            'user_type' => 'parent',
            'password' => bcrypt('password'),
        ]);

        $this->student = User::where('user_type', 'student')->first() ?? User::create([
            'name' => 'Julian Thorne',
            'email' => 'student.julian@lumora.edu',
            'username' => 'student_julian',
            'user_type' => 'student',
            'password' => bcrypt('password'),
        ]);

        $this->principal->school_id = 1;
        $this->principal->must_change_password = false;
        $this->principal->save();
        $this->teacher->school_id = 1;
        $this->teacher->must_change_password = false;
        $this->teacher->save();
        $this->substituteTeacher->school_id = 1;
        $this->substituteTeacher->must_change_password = false;
        $this->substituteTeacher->save();
        $this->parent->school_id = 1;
        $this->parent->must_change_password = false;
        $this->parent->save();
        $this->student->school_id = 1;
        $this->student->must_change_password = false;
        $this->student->save();

        $session = Qs::getCurrentSession() ?: '2026/2027';

        $this->studentRecord = StudentRecord::withoutGlobalScopes()->where('user_id', $this->student->id)->first() ?? StudentRecord::create([
            'user_id' => $this->student->id,
            'my_class_id' => 1,
            'section_id' => 1,
            'adm_no' => 'LUM-EXEC-'.rand(1000, 9999),
            'my_parent_id' => $this->parent->id,
            'session' => $session,
        ]);
        $this->studentRecord->my_parent_id = $this->parent->id;
        $this->studentRecord->school_id = 1;
        $this->studentRecord->save();

        $this->exam = Exam::create([
            'name' => 'Michaelmas Term Examination '.rand(1000, 9999),
            'term' => 1,
            'year' => $session,
            'school_id' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        \App\Services\TenantContext::clearOverride();
        parent::tearDown();
    }

    /** @test */
    public function test_principal_cockpit_pages_are_accessible_by_leadership()
    {
        $this->actingAs($this->principal);

        $dash = $this->get(route('principal.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Head of School Cockpit');

        $comms = $this->get(route('principal.communications'));
        $comms->assertStatus(200);
        $comms->assertSee('Campus Directives');

        $academics = $this->get(route('principal.academics'));
        $academics->assertStatus(200);
        $academics->assertSee('Academic Oversight');

        $approvals = $this->get(route('principal.approvals'));
        $approvals->assertStatus(200);
        $approvals->assertSee('Institutional Authorization');
    }

    /** @test */
    public function test_principal_announcement_broadcast_is_reflected_across_segmented_portals()
    {
        $this->actingAs($this->principal);

        $response = $this->post(route('principal.announcements.store'), [
            'title' => 'Annual Founder Gala & Honors Symposium',
            'message' => 'All collegiate departments and parents are cordially invited to celebrate excellence.',
            'audience' => 'all',
            'priority' => 'urgent',
            'sign_off_title' => 'Headmistress & Provost',
        ]);

        $response->assertSessionHas('flash_success');

        $announcement = PrincipalAnnouncement::where('title', 'Annual Founder Gala & Honors Symposium')->first();
        $this->assertNotNull($announcement);
        $this->assertEquals('urgent', $announcement->priority);

        // Verify Student Directives Helper
        $studentDirectives = Qs::getPrincipalActiveDirectives('student');
        $this->assertTrue($studentDirectives->contains('id', $announcement->id));

        // Verify Teacher Directives Helper
        $teacherDirectives = Qs::getPrincipalActiveDirectives('teacher');
        $this->assertTrue($teacherDirectives->contains('id', $announcement->id));

        // Verify Parent Directives Helper
        $parentDirectives = Qs::getPrincipalActiveDirectives('parent');
        $this->assertTrue($parentDirectives->contains('id', $announcement->id));
    }

    /** @test */
    public function test_principal_can_toggle_term_result_release_gate()
    {
        $this->actingAs($this->principal);

        $session = Qs::getCurrentSession();

        // Check initial state before toggle
        $existing = TermResultRelease::where('session', $session)->where('exam_id', $this->exam->id)->first();
        $initialStatus = $existing ? (bool)$existing->is_released : false;

        $toggle = $this->post(route('principal.academics.toggle_release'), [
            'exam_id' => $this->exam->id,
            'term' => 'Term 1',
            'notes' => 'Signed and approved after Board of Examiners review.',
        ]);
        $toggle->assertSessionHas('flash_success');

        $release = TermResultRelease::where('session', $session)->where('exam_id', $this->exam->id)->first();
        $this->assertNotNull($release);
        $this->assertEquals(!$initialStatus, (bool)$release->is_released);
        $this->assertEquals($this->principal->id, $release->released_by);

        // Toggle again
        $toggleAgain = $this->post(route('principal.academics.toggle_release'), [
            'exam_id' => $this->exam->id,
            'term' => 'Term 1',
            'notes' => 'Temporarily locked for re-moderation.',
        ]);
        $toggleAgain->assertSessionHas('flash_success');
        $release->refresh();
        $this->assertEquals($initialStatus, (bool)$release->is_released);
    }

    /** @test */
    public function test_principal_can_award_golden_seal_honor_roll()
    {
        $this->actingAs($this->principal);

        $award = $this->post(route('principal.academics.award_honor'), [
            'student_id' => $this->student->id,
            'title' => 'Head of School Scholar Distinction',
            'category' => 'academic',
            'citation' => 'Awarded for exemplary academic scholarship and peer mentorship.',
        ]);
        $award->assertSessionHas('flash_success');

        $honor = PrincipalHonor::where('student_id', $this->student->id)->first();
        $this->assertNotNull($honor);
        $this->assertEquals('academic', $honor->category);

        // Verify helper retrieves it for Student & Parent portals
        $honors = Qs::getStudentPrincipalHonors($this->student->id);
        $this->assertTrue($honors->contains('id', $honor->id));
    }

    /** @test */
    public function test_teacher_can_request_leave_and_principal_authorizes_with_substitute()
    {
        $this->actingAs($this->teacher);

        $startDate = date('Y-m-d', strtotime('+7 days'));
        $endDate = date('Y-m-d', strtotime('+9 days'));

        $submit = $this->post(route('teacher.leave_request'), [
            'leave_type' => 'academic_conference',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => 'Delivering keynote at International STEM Educators Colloquium.',
            'substitute_teacher_id' => $this->substituteTeacher->id,
            'handover_notes' => 'Laboratory sessions and problem sets are pre-uploaded.',
        ]);
        $submit->assertSessionHas('flash_success');

        $leave = StaffLeaveRequest::where('teacher_id', $this->teacher->id)->latest('id')->first();
        $this->assertNotNull($leave);
        $this->assertEquals('pending', $leave->status);
        $this->assertEquals($this->substituteTeacher->id, $leave->substitute_teacher_id);

        // Principal authorizes
        $this->actingAs($this->principal);
        $approve = $this->post(route('principal.approvals.leave', $leave->id), [
            'action' => 'approve',
            'remarks' => 'Granted with honor. Dr. Finch will handle laboratory sessions.',
        ]);
        $approve->assertSessionHas('flash_success');

        $leave->refresh();
        $this->assertEquals('approved', $leave->status);
        $this->assertEquals($this->principal->id, $leave->approved_by);
    }

    /** @test */
    public function test_principal_can_authorize_and_reject_fee_concessions_with_audit_trail()
    {
        // Set up payment & payment record with pending concession
        $payment = Payment::create([
            'title' => 'Hilary Term Academic Tuition',
            'amount' => 5000,
            'ref_no' => 'PAY-TEST-'.rand(1000, 9999),
            'my_class_id' => 1,
            'description' => 'Standard Tuition',
            'year' => Qs::getCurrentSession(),
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no' => 'PR-TEST-'.rand(1000, 9999),
            'amt_paid' => 1000,
            'balance' => 3000,
            'paid' => 0,
            'year' => Qs::getCurrentSession(),
            'concession_amount' => 1000,
            'concession_status' => 'pending_approval',
            'concession_reason' => 'Provost Merit Scholarship Proposal: $1,000 allowance',
        ]);

        $this->actingAs($this->principal);

        // 1. Authorize concession
        $approve = $this->post(route('principal.approvals.concession', $pr->id), [
            'action' => 'approve',
            'remarks' => 'Concession approved pursuant to Lumora Merit Covenant.',
        ]);
        $approve->assertSessionHas('flash_success');

        $pr->refresh();
        $this->assertEquals('approved', $pr->concession_status);
        $this->assertEquals($this->principal->id, $pr->concession_approved_by);

        // Verify immutable audit log written
        $auditLog = FeeAuditLog::where('payment_record_id', $pr->id)->latest()->first();
        $this->assertNotNull($auditLog);
        $this->assertEquals('concession_approved', $auditLog->action);

        // 2. Reject concession on another record
        $pr2 = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no' => 'PR-REJ-'.rand(1000, 9999),
            'amt_paid' => 0,
            'balance' => 4500,
            'paid' => 0,
            'year' => Qs::getCurrentSession(),
            'concession_amount' => 500,
            'concession_status' => 'pending_approval',
            'concession_reason' => 'Extracurricular Travel Subsidy: $500 allowance',
        ]);

        $reject = $this->post(route('principal.approvals.concession', $pr2->id), [
            'action' => 'reject',
            'remarks' => 'External endowment funds must be utilized for travel subsidies.',
        ]);
        $reject->assertSessionHas('flash_success');

        $pr2->refresh();
        $this->assertEquals('rejected', $pr2->concession_status);
        $this->assertEquals($this->principal->id, $pr2->concession_approved_by);

        $rejLog = FeeAuditLog::where('payment_record_id', $pr2->id)->latest()->first();
        $this->assertNotNull($rejLog);
        $this->assertEquals('concession_rejected', $rejLog->action);
    }

    /**
     * Test faculty roll call, period substitution assignment, and reflection on Teacher Dashboard.
     */
    public function test_faculty_substitution_assignment_and_teacher_dashboard_reflection()
    {
        $this->actingAs($this->principal);

        // 1. Mark teacher absent
        $date = today()->toDateString();
        $this->post(route('principal.faculty.attendance'), [
            'teacher_id' => $this->teacher->id,
            'attendance_date' => $date,
            'status' => 'absent',
            'remarks' => 'Medical leave reported',
        ]);

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $this->teacher->id,
            'attendance_date' => $date,
            'status' => 'absent',
        ]);

        // 2. Assign substitute teacher for Period 1
        $assignRes = $this->post(route('principal.faculty.substitutes.assign'), [
            'substitution_date' => $date,
            'time_slot_id' => 1,
            'slot_label' => 'Period 1 (9:00 - 9:45 AM)',
            'my_class_id' => 1,
            'subject_id' => 1,
            'absent_teacher_id' => $this->teacher->id,
            'substitute_teacher_id' => $this->substituteTeacher->id,
            'notes' => 'Please cover Unit 3 introduction',
        ]);
        $assignRes->assertSessionHas('flash_success');

        $this->assertDatabaseHas('timetable_substitutions', [
            'substitution_date' => $date,
            'absent_teacher_id' => $this->teacher->id,
            'substitute_teacher_id' => $this->substituteTeacher->id,
            'status' => 'assigned',
        ]);

        // 3. Login as substitute teacher and assert cover duty is visible on dashboard
        $this->actingAs($this->substituteTeacher);
        $teacherDash = $this->get(route('teacher.dashboard'));
        $teacherDash->assertStatus(200);
        $teacherDash->assertSee('Assigned Period Cover Duty Today');
        $teacherDash->assertSee($this->teacher->name);
    }

    /**
     * Test student disciplinary fine lifecycle: Principal creates fine, Parent sees it, Accountant collects it.
     */
    public function test_disciplinary_fine_lifecycle_across_principal_parent_and_accountant()
    {
        $this->actingAs($this->principal);

        // 1. Principal issues disciplinary fine
        $postFine = $this->post(route('principal.discipline.store'), [
            'student_id' => $this->studentRecord->id,
            'offense_title' => 'Laboratory Equipment Disregard',
            'offense_category' => 'property_damage',
            'severity' => 'medium',
            'description' => 'Damaged analytical balance during physics practical.',
            'action_taken' => 'fine',
            'fine_amount' => 45.00,
            'incident_date' => today()->toDateString(),
        ]);
        $postFine->assertSessionHas('flash_success');

        $fine = \App\Models\StudentDisciplinaryRecord::where('student_id', $this->studentRecord->id)
            ->where('offense_title', 'Laboratory Equipment Disregard')
            ->first();
        $this->assertNotNull($fine);
        $this->assertEquals(45.00, (float) $fine->fine_amount);
        $this->assertEquals('pending', $fine->fine_status);

        // 2. Parent checks reports & fees - fine is clearly visible in reports portal
        $this->actingAs($this->parent);
        $parentReports = $this->get(route('parent.reports', ['child' => $this->studentRecord->id]));
        $parentReports->assertStatus(200);
        $parentReports->assertSee('Disciplinary Record');
        $parentReports->assertSee('Laboratory Equipment Disregard');

        $parentFees = $this->get(route('parent.fees', ['child' => $this->studentRecord->id]));
        $parentFees->assertStatus(200);
        $parentFees->assertSee('Principal Disciplinary Sanctions');
        $parentFees->assertSee('45.00');

        // 3. Accountant views verifications queue - fine appears in queue
        $accountant = User::where('user_type', 'accountant')->first() ?? User::create([
            'name' => 'Bursar John',
            'email' => 'accountant.john@lumora.edu',
            'username' => 'accountant_john',
            'user_type' => 'accountant',
            'password' => bcrypt('password'),
        ]);
        $accountant->school_id = 1;
        $accountant->must_change_password = false;
        $accountant->save();

        $this->actingAs($accountant);
        $queueView = $this->get(route('accountant.verifications'));
        $queueView->assertStatus(200);
        $queueView->assertSee('Principal Disciplinary Sanctions');
        $queueView->assertSee('Laboratory Equipment Disregard');

        // 4. Accountant collects fine
        $collectRes = $this->post(route('accountant.collect_fine', $fine->id));
        $collectRes->assertSessionHas('flash_success');

        $fine->refresh();
        $this->assertEquals('paid', $fine->fine_status);

        // Verify FeeAuditLog entry created
        $this->assertDatabaseHas('fee_audit_logs', [
            'action' => 'disciplinary_fine_collected',
            'amount' => 45.00,
            'reference' => 'FINE-' . $fine->id,
        ]);
    }

    /**
     * Test Emergency Red alert broadcast renders crisis banner across portals.
     */
    public function test_emergency_red_alert_broadcast_renders_in_portals()
    {
        $this->actingAs($this->principal);

        $alertRes = $this->post(route('principal.announcements.emergency'), [
            'title' => 'Flash Severe Weather Alert',
            'message' => 'Campus will dismiss early at 1:00 PM due to approaching thunderstorm.',
        ]);
        $alertRes->assertSessionHas('flash_success');

        $this->assertDatabaseHas('principal_announcements', [
            'priority' => 'urgent',
            'is_active' => true,
        ]);

        // Assert banner renders on Parent Portal
        $this->actingAs($this->parent);
        $parentRes = $this->get(route('parent.dashboard'));
        $parentRes->assertStatus(200);
        $parentRes->assertSee('HEAD OF SCHOOL DIRECTIVE');
        $parentRes->assertSee('Flash Severe Weather Alert');

        // Assert banner renders on Teacher Portal
        $this->actingAs($this->teacher);
        $teacherRes = $this->get(route('teacher.dashboard'));
        $teacherRes->assertStatus(200);
        $teacherRes->assertSee('HEAD OF SCHOOL DIRECTIVE');
        $teacherRes->assertSee('Flash Severe Weather Alert');
    }

    /**
     * Test Master Result Publication Gate locks and unlocks Student & Parent marksheets.
     */
    public function test_master_result_publication_gate_locks_and_unlocks_portals()
    {
        $this->actingAs($this->principal);
        $session = Qs::getCurrentSession() ?: '2026/2027';

        // 1. Ensure a locked state exists
        TermResultRelease::withoutGlobalScopes()->where('school_id', 1)->delete();
        $release = TermResultRelease::create([
            'session' => $session,
            'school_id' => 1,
            'is_released' => 0,
            'exam_id' => $this->exam->id,
            'exam_name' => $this->exam->name,
            'term' => 'Term 1',
        ]);

        // Check Parent grades - must show locked moderation banner
        $this->actingAs($this->parent);
        $parentGrades = $this->get(route('parent.grades', ['child' => $this->studentRecord->id]));
        $parentGrades->assertStatus(200);
        $parentGrades->assertSee('Term Results Under Executive Moderation');
        $parentGrades->assertSee('Principal Clearance Pending');

        // Check Student grades - must show locked banner
        $this->actingAs($this->student);
        $studentGrades = $this->get(route('student.grades'));
        $studentGrades->assertStatus(200);
        $studentGrades->assertSee('Term Examination Results Locked');

        // 2. Unlock results using the toggle endpoint
        $this->actingAs($this->principal);
        $toggleRes = $this->post(route('principal.academics.toggle_release'), [
            'exam_id' => $this->exam->id,
            'term' => 'Term 1',
            'notes' => 'Executive clearance signed for term release',
        ]);
        $toggleRes->assertSessionHas('flash_success');

        // Check Parent grades - marksheet table is now unlocked and visible
        $this->actingAs($this->parent);
        $parentGradesUnlocked = $this->get(route('parent.grades', ['child' => $this->studentRecord->id]));
        $parentGradesUnlocked->assertStatus(200);
        $parentGradesUnlocked->assertSee('Subject Assessment Marksheet');

        // Check Student grades - marksheet table is now unlocked
        $this->actingAs($this->student);
        $studentGradesUnlocked = $this->get(route('student.grades'));
        $studentGradesUnlocked->assertStatus(200);
        $studentGradesUnlocked->assertSee('Continuous Assessment');
    }

    /**
     * Test teacher curriculum progress synchronization with Principal Academics Cockpit.
     */
    public function test_teacher_curriculum_progress_update_synchronizes_with_principal_cockpit()
    {
        // 1. Seed or retrieve a syllabus tracker
        \App\Services\PrincipalCollaborationService::ensureBaselinePrincipalData();
        \App\Services\PrincipalCollaborationService::getCurriculumSyllabusData();

        $tracker = \App\Models\SyllabusTracker::firstOrCreate(
            ['school_id' => 1, 'my_class_id' => 1, 'subject_id' => 1],
            [
                'teacher_id' => $this->teacher->id,
                'total_units' => 10,
                'completed_units' => 5,
                'completion_percent' => 50,
                'term' => 'Term 1',
                'status' => 'behind',
            ]
        );
        $this->assertNotNull($tracker);

        // 2. Teacher updates unit progress from lesson planner
        $this->actingAs($this->teacher);
        $plannerView = $this->get(route('teacher.planner'));
        $plannerView->assertStatus(200);
        $plannerView->assertSee('Curriculum Pacing Inspection');

        $updateRes = $this->post(route('teacher.planner.progress'), [
            'tracker_id' => $tracker->id,
            'completed_units' => 9,
        ]);
        $updateRes->assertSessionHas('flash_success');

        $tracker->refresh();
        $this->assertEquals(9, $tracker->completed_units);
        $this->assertEquals(90, $tracker->completion_percent);
        $this->assertEquals('on_track', $tracker->status);

        // 3. Principal inspects syllabus in Academics workspace
        $this->actingAs($this->principal);
        $inspectRes = $this->post(route('principal.academics.syllabus.inspect'), [
            'tracker_id' => $tracker->id,
            'status' => 'completed',
            'principal_feedback' => 'Curriculum pacing thoroughly vetted and accredited.',
        ]);
        $inspectRes->assertSessionHas('flash_success');

        $tracker->refresh();
        $this->assertEquals('completed', $tracker->status);
        $this->assertEquals('Curriculum pacing thoroughly vetted and accredited.', $tracker->principal_feedback);
    }

    /**
     * Test certificate generation, student/parent dashboard reflection, and cryptographic verification view.
     */
    public function test_principal_certificate_generation_and_tamper_proof_verification_view()
    {
        // 1. Principal issues Transfer Certificate
        $this->actingAs($this->principal);
        $genRes = $this->post(route('principal.certificates.generate'), [
            'student_id' => $this->studentRecord->id,
            'certificate_type' => 'transfer_certificate',
            'conduct_rating' => 'exemplary',
            'reason_for_leaving' => 'Family relocation to international campus.',
            'principal_remarks' => 'Outstanding academic rigor, leadership, and integrity.',
        ]);
        $genRes->assertSessionHas('flash_success');

        $cert = \App\Models\StudentTransferCertificate::where('student_id', $this->studentRecord->id)->latest()->first();
        $this->assertNotNull($cert);
        $this->assertNotEmpty($cert->verification_code);

        // 2. Student dashboard reflects issued document
        $this->actingAs($this->student);
        $studentDash = $this->get(route('student.dashboard'));
        $studentDash->assertStatus(200);
        $studentDash->assertSee('TRANSFER CERTIFICATE');
        $studentDash->assertSee($cert->verification_code);

        // 3. Parent reports reflects child's issued document
        $this->actingAs($this->parent);
        $parentReports = $this->get(route('parent.reports'));
        $parentReports->assertStatus(200);
        $parentReports->assertSee('TRANSFER CERTIFICATE');
        $parentReports->assertSee($cert->verification_code);

        // 4. Verify and print certificate endpoint works with cryptographic code
        $verifyRes = $this->get(route('principal.certificates.verify', $cert->verification_code));
        $verifyRes->assertStatus(200);
        $verifyRes->assertSee('Lumora Academy of Excellence');
        $verifyRes->assertSee('OFFICE OF THE HEAD OF SCHOOL');
        $verifyRes->assertSee($this->student->name);
        $verifyRes->assertSee('EXEMPLARY');
        $verifyRes->assertSee('Dr. Arthur Vance');
        $verifyRes->assertSee($cert->verification_code);
    }
}
