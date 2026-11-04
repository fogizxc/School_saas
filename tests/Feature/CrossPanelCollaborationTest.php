<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Models\FeeAuditLog;
use App\Models\HomeroomThought;
use App\Models\ParentTeacherMessage;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CrossPanelCollaborationTest extends TestCase
{
    use DatabaseTransactions;

    protected $teacher;
    protected $student;
    protected $parent;
    protected $accountant;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::where('user_type', 'teacher')->first() ?? User::create([
            'name' => 'Teacher Sarah Davis',
            'email' => 'teacher.davis@lumora.edu',
            'username' => 'teacher_davis',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
            'school_id' => 1,
        ]);

        $this->parent = User::where('user_type', 'parent')->first() ?? User::create([
            'name' => 'Parent Sarah Jenkins',
            'email' => 'parent.jenkins@lumora.edu',
            'username' => 'parent_jenkins',
            'user_type' => 'parent',
            'password' => bcrypt('password'),
            'school_id' => 1,
        ]);

        $this->student = User::where('user_type', 'student')->first() ?? User::create([
            'name' => 'Student Leo Jenkins',
            'email' => 'student.leo@lumora.edu',
            'username' => 'student_leo',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => 1,
        ]);

        $this->accountant = User::where('user_type', 'accountant')->first() ?? User::create([
            'name' => 'School Bursar',
            'email' => 'bursar@lumora.edu',
            'username' => 'bursar',
            'user_type' => 'accountant',
            'password' => bcrypt('password'),
            'school_id' => 1,
        ]);

        $this->teacher->update(['school_id' => 1, 'must_change_password' => false]);
        $this->parent->update(['school_id' => 1, 'must_change_password' => false]);
        $this->student->update(['school_id' => 1, 'must_change_password' => false]);
        $this->accountant->update(['school_id' => 1, 'must_change_password' => false]);

        $classType = \App\Models\ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $class = \App\Models\MyClass::firstOrCreate(['id' => 1], ['name' => 'Grade 10 Test', 'class_type_id' => $classType->id, 'school_id' => 1]);
        $section = \App\Models\Section::firstOrCreate(['id' => 1], ['name' => 'Section A', 'my_class_id' => 1, 'active' => 1, 'teacher_id' => $this->teacher->id, 'school_id' => 1]);
        $section->update(['teacher_id' => $this->teacher->id, 'school_id' => 1]);

        $this->studentRecord = StudentRecord::where('user_id', $this->student->id)->first();
        if (!$this->studentRecord) {
            $this->studentRecord = StudentRecord::create([
                'user_id' => $this->student->id,
                'my_parent_id' => $this->parent->id,
                'my_class_id' => 1,
                'section_id' => 1,
                'adm_no' => 'LUM-TEST-001',
                'session' => '2026/2027',
                'year_admitted' => '2026',
                'school_id' => 1,
            ]);
        } else {
            $this->studentRecord->update(['my_class_id' => 1, 'section_id' => 1, 'school_id' => 1, 'my_parent_id' => $this->parent->id]);
        }
    }

    /**
     * Test 1: Teacher creates assignment -> Student submits -> Teacher grades -> Parent sees status
     */
    public function testAssignmentLifecycleAcrossTeacherStudentAndParent()
    {
        // 1. Teacher creates assignment
        $this->actingAs($this->teacher);
        $createResp = $this->post(route('teacher.assignments.create'), [
            'title' => 'Biology Photosynthesis Lab',
            'class' => 'Grade 5-B',
            'subject' => 'General Science',
            'due_date' => now()->addDays(4)->toDateString(),
            'total_marks' => 100,
            'desc' => 'Document chloroplast reactions under blue and red light.',
        ]);
        $createResp->assertSessionHas('flash_success');

        $assignment = Assignment::where('title', 'Biology Photosynthesis Lab')->first();
        $this->assertNotNull($assignment);

        // 2. Student views assignments and submits work
        $this->actingAs($this->student);
        $studentView = $this->get(route('student.assignments'));
        $studentView->assertStatus(200);
        $studentView->assertSee('Biology Photosynthesis Lab');

        $submitResp = $this->post(route('student.assignments.submit', $assignment->id), [
            'notes' => 'Completed experimental lab with all charts and wavelength graph.',
        ]);
        $submitResp->assertSessionHas('flash_success');

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $this->student->id)->first();
        $this->assertNotNull($submission);
        $this->assertEquals('submitted', $submission->status);

        // 3. Teacher views submission and grades it
        $this->actingAs($this->teacher);
        $gradeResp = $this->post(route('teacher.assignments.grade', $submission->id), [
            'score' => 96,
            'feedback' => 'Flawless hypothesis verification and neatly presented data graph!',
        ]);
        $gradeResp->assertSessionHas('flash_success');

        $submission->refresh();
        $this->assertEquals('graded', $submission->status);
        $this->assertEquals(96, $submission->score);
        $this->assertStringContainsString('A+', $submission->grade);

        // 4. Parent views child homework and sees evaluated score
        $this->actingAs($this->parent);
        $parentView = $this->get(route('parent.homework', ['child' => $this->studentRecord->id]));
        $parentView->assertStatus(200);
        $parentView->assertSee('Biology Photosynthesis Lab');
    }

    /**
     * Test 2: Parent sends message -> Teacher replies -> Persists in database
     */
    public function testParentTeacherMessagingLifecycle()
    {
        // Parent sends message
        $this->actingAs($this->parent);
        $msgResp = $this->post(route('parent.communication.send'), [
            'recipient' => 'Mrs. Davis (Science Teacher)',
            'subject' => 'Need help with lab equipment',
            'message' => 'Hello Mrs. Davis, does Leo need special safety goggles for Thursday?',
        ]);
        $msgResp->assertSessionHas('flash_success');

        $msg = ParentTeacherMessage::where('subject', 'Need help with lab equipment')->first();
        $this->assertNotNull($msg);
        $this->assertEquals('pending', $msg->status);

        // Teacher replies
        $this->actingAs($this->teacher);
        $replyResp = $this->post(route('teacher.communications.reply'), [
            'msg_id' => (string) $msg->id,
            'reply' => 'Standard laboratory safety goggles are provided by the school!',
        ]);
        $replyResp->assertSessionHas('flash_success');

        $msg->refresh();
        $this->assertEquals('replied', $msg->status);
        $this->assertStringContainsString('Standard laboratory safety goggles', $msg->reply);
    }

    /**
     * Test 3: Parent/Student submits absence excuse -> Teacher approves
     */
    public function testAttendanceExcuseLifecycle()
    {
        $this->actingAs($this->parent);
        $excuseResp = $this->post(route('parent.attendance.excuse'), [
            'student_id' => $this->student->id,
            'excuse_date' => now()->addDays(2)->toDateString(),
            'reason' => 'Annual dental checkup',
            'remarks' => 'Appointment scheduled at 10 AM, will return for afternoon classes.',
        ]);
        $excuseResp->assertSessionHas('flash_success');

        $excuse = AttendanceExcuse::where('student_id', $this->student->id)->where('reason', 'Annual dental checkup')->first();
        $this->assertNotNull($excuse);
        $this->assertEquals('pending', $excuse->status);

        // Teacher reviews and approves
        $this->actingAs($this->teacher);
        $handleResp = $this->post(route('teacher.attendance.excuse_action', $excuse->id), [
            'action' => 'approve',
        ]);
        $handleResp->assertSessionHas('flash_success');

        $excuse->refresh();
        $this->assertEquals('approved', $excuse->status);
    }

    /**
     * Test 4: Accountant toggles Examination Hall Ticket Clearance
     */
    public function testAccountantExamClearanceToggle()
    {
        $payment = Payment::first() ?? Payment::create([
            'title' => 'Term 1 Tuition Fee',
            'amount' => 1500,
            'my_class_id' => 1,
            'year' => Qs::getCurrentSession(),
            'ref_no' => 'PAY-CLEAR-' . rand(1000, 9999),
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'amt_paid' => 500,
            'balance' => 1000,
            'paid' => 0,
            'exam_cleared' => false,
            'year' => Qs::getCurrentSession(),
            'school_id' => 1,
            'ref_no' => 'PR-CLEAR-' . rand(1000, 9999),
        ]);

        $this->actingAs($this->accountant);
        $toggleResp = $this->post(route('accountant.toggle_exam_clearance', $pr->id));
        $toggleResp->assertSessionHas('flash_success');

        $pr->refresh();
        $this->assertTrue((bool) $pr->exam_cleared);
        $this->assertEquals($this->accountant->id, $pr->exam_cleared_by);

        // Audit log created
        $this->assertDatabaseHas('fee_audit_logs', [
            'payment_record_id' => $pr->id,
            'action' => 'exam_clearance_granted',
        ]);
    }

    /**
     * Test 5: End-to-end: Student submits offline slip -> Accountant verifies -> Balance 0 -> Admit card cleared on Student & Parent portals
     */
    public function testFullFinancialLifecycleOfflinePaymentToExamAdmitCardRelease()
    {
        $session = Qs::getCurrentSession();

        // Clear any prior records for clean state in this test
        PaymentRecord::where('student_id', $this->student->id)->delete();

        $payment = Payment::create([
            'title' => 'First Term Academic Instruction',
            'amount' => 1200,
            'my_class_id' => $this->studentRecord->my_class_id,
            'year' => $session,
            'school_id' => 1,
            'ref_no' => 'PAY-E2E-' . rand(1000, 9999),
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'amt_paid' => 0,
            'balance' => 1200,
            'paid' => 0,
            'exam_cleared' => false,
            'year' => $session,
            'school_id' => 1,
            'ref_no' => 'PR-E2E-' . rand(1000, 9999),
        ]);

        // Step 1: Student visits fees page — initially withheld
        $this->actingAs($this->student);
        $studentFeesInitial = $this->get(route('student.fees'));
        $studentFeesInitial->assertStatus(200);
        $studentFeesInitial->assertSee('Withheld');

        // Step 2: Student submits offline payment counterfoil for $1200
        $offlineResp = $this->post(route('student.fees.submit_offline'), [
            'pr_id' => $pr->id,
            'amount' => 1200,
            'bank_name' => 'Zenith Bank Campus Branch',
            'reference_no' => 'TX-E2E-BANK-9988',
        ]);
        $offlineResp->assertSessionHas('flash_success');

        $receipt = Receipt::where('transaction_reference', 'TX-E2E-BANK-9988')->first();
        $this->assertNotNull($receipt);
        $this->assertEquals('pending_verification', $receipt->status);

        // Step 3: Accountant views verification queue and approves the slip
        $this->actingAs($this->accountant);
        $queueResp = $this->get(route('accountant.verifications'));
        $queueResp->assertStatus(200);
        $queueResp->assertSee('TX-E2E-BANK-9988');

        $verifyResp = $this->post(route('accountant.verify', $receipt->id), [
            'notes' => 'Confirmed in bank counter register',
        ]);
        $verifyResp->assertSessionHas('flash_success');

        $receipt->refresh();
        $this->assertEquals('issued', $receipt->status);

        $pr->refresh();
        $this->assertEquals(0, (float) $pr->balance);
        $this->assertEquals(1200, (float) $pr->amt_paid);
        $this->assertEquals(1, $pr->paid);

        // Step 4: Student checks fee page — Admit Card is now Cleared & Authorized
        $this->actingAs($this->student);
        $studentFeesAfter = $this->get(route('student.fees'));
        $studentFeesAfter->assertStatus(200);
        $studentFeesAfter->assertSee('Cleared');
        $studentFeesAfter->assertSee('Authorized');

        // Step 5: Parent checks child fees page — Admit Card is also Cleared & Authorized
        $this->actingAs($this->parent);
        $parentFeesAfter = $this->get(route('parent.fees', ['child' => $this->studentRecord->id]));
        $parentFeesAfter->assertStatus(200);
        $parentFeesAfter->assertSee('Cleared');
        $parentFeesAfter->assertSee('Authorized');
    }

    /**
     * Test 6: Teacher publishes Homeroom Thought -> Broadcasts to Student and Parent dashboards
     */
    public function testDailyHomeroomThoughtPublishAndBroadcast()
    {
        $uniqueQuote = 'Perseverance is the secret of all triumphs — E2E Test ' . rand(100, 999);

        // 1. Teacher stores thought
        $this->actingAs($this->teacher);
        $thoughtResp = $this->post(route('teacher.thoughts.store'), [
            'quote' => $uniqueQuote,
            'reflection' => 'Daily perseverance is how scientific breakthroughs happen in mathematics and science.',
            'quote_author' => 'Marie Curie',
            'title' => 'Curiosity & Resilience',
            'category' => 'Intellectual Curiosity',
        ]);
        $thoughtResp->assertSessionHas('flash_success');

        $thought = HomeroomThought::where('quote', $uniqueQuote)->first();
        $this->assertNotNull($thought);

        // Activate it
        $this->post(route('teacher.thoughts.activate', $thought->id));
        $thought->refresh();
        $this->assertTrue((bool) $thought->is_active);

        // 2. Student dashboard displays the thought
        $this->actingAs($this->student);
        $studentDash = $this->get(route('student.dashboard'));
        $studentDash->assertStatus(200);
        $studentDash->assertSee($uniqueQuote);
        $studentDash->assertSee('Marie Curie');

        // 3. Parent dashboard displays the thought
        $this->actingAs($this->parent);
        $parentDash = $this->get(route('parent.dashboard'));
        $parentDash->assertStatus(200);
        $parentDash->assertSee($uniqueQuote);
    }

    /**
     * Test 7: Teacher Gradebook DB Sync and Principal Outlier Radar live update
     */
    public function testTeacherGradebookSyncsToDatabaseAndOutlierRadar()
    {
        $this->actingAs($this->teacher);

        $postData = [
            'marks' => [
                $this->student->id => [
                    'ca1' => 20,
                    'ca2' => 20,
                    'exam' => 58,
                    'remarks' => 'Exceptional performance in laboratory chemistry',
                ]
            ]
        ];

        $resp = $this->post(route('teacher.gradebook.save'), $postData);
        $resp->assertSessionHas('flash_success');

        // Verify mark written into DB marks table
        $mark = \App\Models\Mark::where('student_id', $this->studentRecord->id)->first();
        $this->assertNotNull($mark);
        $this->assertEquals(20, $mark->t1);
        $this->assertEquals(20, $mark->t2);
        $this->assertEquals(58, $mark->exm);
        $this->assertEquals(98, $mark->tex1);

        // Verify Principal Universal Performance Data reflects the updated score
        $perfData = \App\Services\PrincipalCollaborationService::getUniversalPerformanceData();
        $this->assertNotEmpty($perfData['dossiers']);
    }

    /**
     * Test 8: Teacher Daily Attendance DB Persistence
     */
    public function testTeacherDailyAttendancePersistsAndUpdatesPortal()
    {
        $this->actingAs($this->teacher);

        $today = date('Y-m-d');
        $resp = $this->post(route('teacher.attendance.mark'), [
            'status' => [
                $this->student->id => 'present',
            ]
        ]);
        $resp->assertSessionHas('flash_success');

        $record = \App\Models\StudentDailyAttendance::where('student_id', $this->student->id)
            ->where('attendance_date', $today)
            ->first();
        $this->assertNotNull($record);
        $this->assertEquals('present', $record->status);

        // Verify AttendanceDataService reflects the live roll call
        $data = \App\Services\AttendanceDataService::getStudentAttendanceData($this->student->name);
        $this->assertNotNull($data['dailyLogs']);
    }

    /**
     * Test 9: Parent and Student Helpdesk Tickets Persist to ParentPrincipalInquiry & HelpdeskTicket
     */
    public function testParentAndStudentHelpdeskTicketsPersistToDatabase()
    {
        // 1. Parent submits ticket
        $this->actingAs($this->parent);
        $pResp = $this->post(route('parent.support.ticket'), [
            'subject' => 'Billing Clarification Term 1',
            'category' => 'fees',
            'message' => 'Please confirm if sports kit fee is included in composite invoice.',
        ]);
        $pResp->assertSessionHas('flash_success');

        $inquiryParent = \App\Models\ParentPrincipalInquiry::where('parent_id', $this->parent->id)
            ->where('subject', 'LIKE', '%Billing Clarification Term 1%')
            ->first();
        $this->assertNotNull($inquiryParent);

        $ticketParent = \App\Models\HelpdeskTicket::where('user_id', $this->parent->id)
            ->where('user_type', 'parent')
            ->where('subject', 'Billing Clarification Term 1')
            ->first();
        $this->assertNotNull($ticketParent);

        // 2. Student submits ticket
        $this->actingAs($this->student);
        $sResp = $this->post(route('student.support.ticket'), [
            'subject' => 'Locker Combination Reset',
            'category' => 'academic',
            'message' => 'I cannot open locker 42-B in the science corridor.',
        ]);
        $sResp->assertSessionHas('flash_success');

        $inquiryStudent = \App\Models\ParentPrincipalInquiry::where('student_id', $this->student->id)
            ->where('subject', 'LIKE', '%Locker Combination Reset%')
            ->first();
        $this->assertNotNull($inquiryStudent);

        $ticketStudent = \App\Models\HelpdeskTicket::where('user_id', $this->student->id)
            ->where('user_type', 'student')
            ->where('subject', 'Locker Combination Reset')
            ->first();
        $this->assertNotNull($ticketStudent);
    }

    /**
     * Test 9b: Teacher Lesson Plan Database Persistence
     */
    public function testTeacherLessonPlanDatabasePersistence()
    {
        $this->actingAs($this->teacher);

        $resp = $this->post(route('teacher.planner.add'), [
            'week' => 'Week 6',
            'unit' => 'Unit 4: Thermodynamics',
            'subject' => 'General Science',
            'objectives' => 'Understand heat transfer through conduction, convection, radiation.',
            'activities' => 'Calorimetry lab experiment with water and copper blocks.',
            'materials' => 'Thermometers, insulated beakers, heat sources.',
            'status' => 'Scheduled',
        ]);
        $resp->assertSessionHas('flash_success');

        $plan = \App\Models\TeacherLessonPlan::where('teacher_id', $this->teacher->id)
            ->where('week', 'Week 6')
            ->first();
        $this->assertNotNull($plan);
        $this->assertEquals('Unit 4: Thermodynamics', $plan->unit);
    }

    /**
     * Test 9c: Parent Marks Homework Done Persists to AssignmentSubmission in DB
     */
    public function testParentHomeworkMarkDonePersistsToDatabase()
    {
        $this->actingAs($this->teacher);
        $assignment = Assignment::create([
            'school_id' => 1,
            'teacher_id' => $this->teacher->id,
            'title' => 'Parent Verification Homework Test',
            'subject_name' => 'General Science',
            'category' => 'Homework',
            'instructions' => 'Review chapter 5.',
        ]);

        $this->actingAs($this->parent);
        $resp = $this->post(route('parent.homework.complete', $assignment->id));
        $resp->assertSessionHas('flash_success');

        $sub = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $this->student->id)
            ->first();
        $this->assertNotNull($sub);
        $this->assertEquals('submitted', $sub->status);
    }

    /**
     * Test 9d: Principal Replies to Inquiry and Synchronizes to HelpdeskTicket
     */
    public function testPrincipalReplySyncsToHelpdeskTicket()
    {
        $principal = User::where('user_type', 'super_admin')->first();
        if (!$principal) {
            $principal = User::factory()->create(['user_type' => 'super_admin']);
        }
        $principal->must_change_password = false;
        $principal->save();

        $this->actingAs($this->parent);
        $this->post(route('parent.support.ticket'), [
            'subject' => 'Bus Route 7 Inquiry',
            'category' => 'Transport',
            'message' => 'Will Bus 7 pick up at North Gate?',
        ]);

        $inquiry = \App\Models\ParentPrincipalInquiry::where('parent_id', $this->parent->id)
            ->where('subject', 'LIKE', '%Bus Route 7%')
            ->first();
        $this->assertNotNull($inquiry);

        $this->actingAs($principal);
        $replyResp = $this->post(route('principal.inquiries.reply', $inquiry->id), [
            'reply' => 'Yes, Bus 7 will arrive at North Gate at 7:35 AM.',
        ]);
        $replyResp->assertSessionHas('flash_success');

        $ticket = \App\Models\HelpdeskTicket::where('user_id', $this->parent->id)
            ->where('subject', 'Bus Route 7 Inquiry')
            ->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('resolved', $ticket->status);
        $this->assertStringContainsString('North Gate', $ticket->reply);
    }

    /**
     * Test 10: Accountant Campus-Wide Batch WhatsApp Fee Reminders
     */
    public function testAccountantBatchCampusWideFeeReminders()
    {
        $this->actingAs($this->accountant);

        $session = Qs::getCurrentSession();
        $payment = Payment::first() ?? Payment::create([
            'title' => 'Term 1 Bulk Remind Fee',
            'amount' => 1500,
            'my_class_id' => 1,
            'year' => $session,
            'ref_no' => 'PAY-BULK-' . rand(1000, 9999),
        ]);

        PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'amt_paid' => 0,
            'balance' => 1500,
            'paid' => 0,
            'year' => $session,
            'school_id' => 1,
            'ref_no' => 'PR-BULK-' . rand(1000, 9999),
        ]);
        $this->parent->update(['phone' => '0987654321']);

        $resp = $this->post(route('accountant.send_bulk_reminders'), [
            'my_class_id' => 'all',
        ]);
        $resp->assertSessionHas('flash_success');

        $notif = \App\Models\WhatsAppNotification::where('template_name', 'fee_due_reminder')->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('official fee reminder', $notif->message_body);
    }

    /**
     * Test 11: Real RFC-5545 .ics Calendar File Download for Parent Portal
     */
    public function testParentCalendarExportIcs()
    {
        $this->actingAs($this->parent);

        $resp = $this->get(route('parent.calendar.export_ics'));
        $resp->assertStatus(200);
        $resp->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->assertStringContainsString('BEGIN:VCALENDAR', $resp->getContent());
        $this->assertStringContainsString('END:VCALENDAR', $resp->getContent());
    }

    /**
     * Test 12: Dedicated Parent Reports Tab displays all records and dashboard is clean
     */
    public function testParentReportsTabAndCleanDashboard()
    {
        $this->actingAs($this->parent);

        \App\Models\PrincipalAnnouncement::firstOrCreate([
            'title' => 'Important Term Circular',
            'audience' => 'parents',
            'is_active' => true,
        ], [
            'school_id' => 1,
            'author_id' => 1,
            'author_name' => 'Principal',
            'message' => 'Official circular message.',
            'priority' => 'directive',
        ]);

        // 1. Check Reports tab
        $repResp = $this->get(route('parent.reports'));
        $repResp->assertStatus(200);
        $repResp->assertSee('Official Reports & Records', false);
        $repResp->assertSee('Head of School Circular');
        $repResp->assertSee("Principal's Golden Distinction", false);
        $repResp->assertSee('Disciplinary Record');

        // 2. Check Dashboard - reports blocks are removed
        $dashResp = $this->get(route('parent.dashboard'));
        $dashResp->assertStatus(200);
        $dashResp->assertDontSee('Sanction Fine Imposed:');
        $dashResp->assertDontSee('Verified by Head of School');
    }
}

