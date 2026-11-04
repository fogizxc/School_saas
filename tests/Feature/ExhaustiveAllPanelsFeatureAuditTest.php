<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\ClassType;
use App\Models\Dorm;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\HelpdeskTicket;
use App\Models\HomeroomThought;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\StaffLeaveRequest;
use App\Models\StudentDailyAttendance;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Models\Subject;
use App\Models\SubscriptionInvoice;
use App\Models\TeacherLessonPlan;
use App\Models\TermResultRelease;
use App\Models\TimeTableRecord;
use App\Models\WhatsAppNotification;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExhaustiveAllPanelsFeatureAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $softwareOwner;
    protected User $accountManager;
    protected User $schoolOwner;
    protected User $principal;
    protected User $teacher;
    protected User $accountant;
    protected User $librarian;
    protected User $student;
    protected User $parent;
    protected StudentRecord $studentRecord;
    protected MyClass $class;
    protected Section $section;
    protected Subject $subject;
    protected Payment $payment;
    protected PaymentRecord $paymentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Institution
        $this->school = School::firstOrCreate(
            ['slug' => 'exhaustive-audit-school'],
            [
                'name'                    => 'Exhaustive Audit Academy',
                'status'                  => 'active',
                'subscription_plan'       => 'enterprise',
                'subscription_status'     => 'active',
                'subscription_expires_at' => Carbon::now()->addYear(),
                'result_gate_released'    => false,
            ]
        );

        // 2. Platform Software Owner
        $this->softwareOwner = User::firstOrCreate(
            ['email' => 'swo_audit@lumora.test'],
            [
                'name'      => 'SaaS Sovereign Owner',
                'user_type' => 'super_admin',
                'password'  => bcrypt('secret'),
                'username'  => 'swo_audit',
                'code'      => 'SWO_AUDIT',
            ]
        );

        // 3. Account Manager
        $this->accountManager = User::firstOrCreate(
            ['email' => 'acm_audit@lumora.test'],
            [
                'name'      => 'Account Manager Lead',
                'user_type' => 'account_manager',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'acm_audit',
                'code'      => 'ACM_AUDIT',
            ]
        );

        // 4. School Owner
        $this->schoolOwner = User::firstOrCreate(
            ['email' => 'owner_audit@lumora.test'],
            [
                'name'      => 'Chancellor Sterling Audit',
                'user_type' => 'school_owner',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'owner_audit',
                'code'      => 'OWNER_AUDIT',
            ]
        );

        // 5. Principal
        $this->principal = User::firstOrCreate(
            ['email' => 'principal_audit@lumora.test'],
            [
                'name'      => 'Dr. Eleanor Vance (Principal)',
                'user_type' => 'principal',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'prin_audit',
                'code'      => 'PRIN_AUDIT',
            ]
        );

        // 6. Teacher
        $this->teacher = User::firstOrCreate(
            ['email' => 'teacher_audit@lumora.test'],
            [
                'name'      => 'Professor Chike Audit',
                'user_type' => 'teacher',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'teach_audit',
                'code'      => 'TEACH_AUDIT',
            ]
        );

        // 7. Accountant
        $this->accountant = User::firstOrCreate(
            ['email' => 'accountant_audit@lumora.test'],
            [
                'name'      => 'Bursar Jeff Audit',
                'user_type' => 'accountant',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'acct_audit',
                'code'      => 'ACCT_AUDIT',
            ]
        );

        // 8. Librarian
        $this->librarian = User::firstOrCreate(
            ['email' => 'librarian_audit@lumora.test'],
            [
                'name'      => 'Chief Librarian Fox',
                'user_type' => 'librarian',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'lib_audit',
                'code'      => 'LIB_AUDIT',
            ]
        );

        // 9. Parent
        $this->parent = User::firstOrCreate(
            ['email' => 'parent_audit@lumora.test'],
            [
                'name'      => 'Lord Kaba Audit',
                'user_type' => 'parent',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'parent_audit',
                'code'      => 'PAR_AUDIT',
            ]
        );

        // 10. Student
        $this->student = User::firstOrCreate(
            ['email' => 'student_audit@lumora.test'],
            [
                'name'      => 'Scholar Alexander Audit',
                'user_type' => 'student',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'stud_audit',
                'code'      => 'STUD_AUDIT',
            ]
        );

        // Academic setup
        $classType = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->class = MyClass::firstOrCreate(
            ['name' => 'Grade 10 Audit', 'class_type_id' => $classType->id],
            ['school_id' => $this->school->id]
        );
        $this->section = Section::firstOrCreate(
            ['name' => 'Section Alpha', 'my_class_id' => $this->class->id],
            ['active' => 1, 'teacher_id' => $this->teacher->id, 'school_id' => $this->school->id]
        );
        $this->subject = Subject::firstOrCreate(
            ['name' => 'Mathematics Audit', 'slug' => 'math-audit', 'my_class_id' => $this->class->id],
            ['teacher_id' => $this->teacher->id, 'school_id' => $this->school->id]
        );

        $this->studentRecord = StudentRecord::firstOrCreate(
            ['user_id' => $this->student->id],
            [
                'my_class_id'        => $this->class->id,
                'section_id'         => $this->section->id,
                'my_parent_id'       => $this->parent->id,
                'adm_no'             => 'ADM-AUDIT-999',
                'year_admitted'      => '2026',
                'session'            => '2026-2027',
                'admit_card_unlocked'=> 0,
                'school_id'          => $this->school->id,
            ]
        );
        $this->studentRecord->school_id = $this->school->id;
        $this->studentRecord->save();

        $this->payment = Payment::firstOrCreate(
            ['title' => 'Term 1 Tuition Audit', 'my_class_id' => $this->class->id],
            [
                'amount'      => 45000,
                'ref_no'      => 'PAY-AUDIT-' . time(),
                'year'        => '2026-2027',
                'term'        => 1,
                'school_id'   => $this->school->id,
            ]
        );
        $this->payment->school_id = $this->school->id;
        $this->payment->save();

        $this->paymentRecord = PaymentRecord::firstOrCreate(
            ['payment_id' => $this->payment->id, 'student_id' => $this->student->id],
            [
                'amt_paid'    => 0,
                'balance'     => 45000,
                'paid'        => 0,
                'year'        => '2026-2027',
                'ref_no'      => 'PR-AUDIT-' . time(),
                'school_id'   => $this->school->id,
            ]
        );
        $this->paymentRecord->school_id = $this->school->id;
        $this->paymentRecord->save();
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 1: SOFTWARE OWNER (Master SaaS Sovereignty & Multi-Tenancy)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_1_software_owner_complete_feature_suite()
    {
        $this->actingAs($this->softwareOwner);

        // 1. Dashboard
        $dash = $this->get(route('software_owner.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Platform Command Centre');

        // 2. Organizations Directory & Search
        $orgs = $this->get(route('software_owner.organizations'));
        $orgs->assertStatus(200);
        $orgs->assertSee($this->school->name);

        // 3. Subscriptions & Invoicing Desk
        $subs = $this->get(route('software_owner.subscriptions'));
        $subs->assertStatus(200);

        // Create official platform invoice
        $invRes = $this->post(route('software_owner.subscriptions.invoice'), [
            'school_id'            => $this->school->id,
            'plan'                 => 'enterprise',
            'months'               => 12,
            'payment_method'       => 'bank_transfer',
            'transaction_ref'      => 'TXN-SWO-AUDIT-100',
            'billing_period_start' => now()->toDateString(),
            'notes'                => 'Annual enterprise license audit fee',
        ]);
        $invRes->assertSessionHas('flash_success');

        $invoice = SubscriptionInvoice::where('transaction_ref', 'TXN-SWO-AUDIT-100')->first();
        $this->assertNotNull($invoice);

        // Mark paid
        $paidRes = $this->post(route('software_owner.subscriptions.paid', $invoice->id));
        $paidRes->assertSessionHas('flash_success');
        $this->assertEquals('paid', $invoice->fresh()->status);

        // 4. Access & Credentials Console (School Owners & Account Managers)
        $accessDesk = $this->get(route('software_owner.account_managers'));
        $accessDesk->assertStatus(200);
        $accessDesk->assertSee('Platform Access & Credentials');

        // Create School Owner
        $soEmail = 'proprietor_audit_' . time() . '@institution.test';
        $soCreate = $this->post(route('software_owner.school_owners.create'), [
            'name'                  => 'Sir Arthur Proprietor',
            'email'                 => $soEmail,
            'phone'                 => '9876543210',
            'school_id'             => $this->school->id,
            'password'              => 'soSecretPass123',
            'password_confirmation' => 'soSecretPass123',
        ]);
        $soCreate->assertSessionHas('flash_success');
        $createdSO = User::where('email', $soEmail)->first();
        $this->assertNotNull($createdSO);

        // Reset School Owner Password
        $soReset = $this->post(route('software_owner.school_owners.reset_password', $createdSO->id), [
            'password'              => 'soNewPassword999',
            'password_confirmation' => 'soNewPassword999',
        ]);
        $soReset->assertSessionHas('flash_success');

        // Create Account Manager
        $amEmail = 'acm_audit_' . time() . '@lumora.test';
        $amCreate = $this->post(route('software_owner.account_managers.create'), [
            'name'                  => 'Operations Officer Sarah',
            'email'                 => $amEmail,
            'phone'                 => '9876543211',
            'school_id'             => $this->school->id,
            'password'              => 'amSecretPass123',
            'password_confirmation' => 'amSecretPass123',
        ]);
        $amCreate->assertSessionHas('flash_success');
        $createdAM = User::where('email', $amEmail)->first();
        $this->assertNotNull($createdAM);

        // Reset Account Manager Password
        $amReset = $this->post(route('software_owner.account_managers.reset_password', $createdAM->id), [
            'password'              => 'amNewPassword999',
            'password_confirmation' => 'amNewPassword999',
        ]);
        $amReset->assertSessionHas('flash_success');

        // 5. School Suspend & Activate
        $sus = $this->post(route('software_owner.schools.suspend', $this->school->id));
        $sus->assertSessionHas('flash_success');
        $this->assertEquals('suspended', $this->school->fresh()->status);

        $act = $this->post(route('software_owner.schools.activate', $this->school->id));
        $act->assertSessionHas('flash_success');
        $this->assertEquals('active', $this->school->fresh()->status);

        // 6. Context Switcher
        $switchRes = $this->get(route('super_admin.schools.switch', $this->school->id));
        $switchRes->assertRedirect();
        $this->assertEquals($this->school->id, session()->get('lumora_active_school_id'));

        $exitRes = $this->get(route('super_admin.schools.exit_switch'));
        $exitRes->assertRedirect();
        $this->assertNull(session()->get('lumora_active_school_id'));

        // 7. Revenue Analytics & Platform Audit Log
        $this->get(route('software_owner.revenue'))->assertStatus(200);
        $this->get(route('software_owner.audit_log'))->assertStatus(200);

        // 8. Platform Global Settings
        $this->get(route('settings'))->assertStatus(200);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 2: ACCOUNT MANAGER (Campus Credential Provisioning & Census)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_2_account_manager_complete_feature_suite()
    {
        $this->actingAs($this->accountManager);

        // 1. Dashboard & Census
        $dash = $this->get(route('account_manager.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Credential Dashboard');

        // 2. Manage Credentials Table
        $creds = $this->get(route('account_manager.credentials'));
        $creds->assertStatus(200);
        $creds->assertSee('Manage Credentials');

        // 3. Provision Teacher Credential
        $teachEmail = 'new_teacher_acm_' . time() . '@school.test';
        $createRes = $this->post(route('account_manager.credentials.create'), [
            'school_id'             => $this->school->id,
            'user_type'             => 'teacher',
            'name'                  => 'Faculty Marcus Aurelius',
            'email'                 => $teachEmail,
            'phone'                 => '9911223344',
            'password'              => 'tempTeacherPass123',
            'password_confirmation' => 'tempTeacherPass123',
        ]);
        $createRes->assertSessionHas('flash_success');
        $newTeacher = User::where('email', $teachEmail)->first();
        $this->assertNotNull($newTeacher);
        $this->assertTrue((bool)$newTeacher->must_change_password);

        // 4. Force Reset Temp Password
        $forceRes = $this->post(route('account_manager.credentials.force_reset', $newTeacher->id));
        $forceRes->assertJson(['ok' => true]);

        // 5. Bulk Generation (Batch of 4 Students)
        $bulkRes = $this->post(route('account_manager.credentials.bulk_create'), [
            'school_id'   => $this->school->id,
            'user_type'   => 'student',
            'count'       => 4,
            'name_prefix' => 'Batch Student Alpha',
        ]);
        $bulkRes->assertJson(['ok' => true]);
        $this->assertCount(4, $bulkRes->json('created'));

        // 6. Security Boundary: Account Manager CANNOT reset School Owner or Software Owner
        $hijackSO = $this->post(route('account_manager.credentials.reset_password', $this->schoolOwner->id), [
            'password'              => 'hijackAttempt999',
            'password_confirmation' => 'hijackAttempt999',
        ]);
        $hijackSO->assertSessionHas('flash_danger');

        $hijackSWO = $this->post(route('account_manager.credentials.reset_password', $this->softwareOwner->id), [
            'password'              => 'hijackAttempt999',
            'password_confirmation' => 'hijackAttempt999',
        ]);
        $hijackSWO->assertSessionHas('flash_danger');
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 3: SCHOOL OWNER (Institutional Cockpit & Campus Administration)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_3_school_owner_complete_feature_suite()
    {
        $this->actingAs($this->schoolOwner);

        // 1. Executive Cockpit
        $cockpit = $this->get(route('owner.dashboard'));
        $cockpit->assertStatus(200);
        $cockpit->assertSee('Executive Cockpit');

        // 2. Strategic Decrees
        $this->get(route('owner.directives'))->assertStatus(200);
        $storeDec = $this->post(route('owner.directives.store'), [
            'title'    => 'Mandatory Term Examination Moderation',
            'message'  => 'All continuous assessment grades must be uploaded 7 days prior to board review.',
            'audience' => 'teachers',
            'priority' => 'high',
        ]);
        $storeDec->assertSessionHas('flash_success');

        // 3. Financial Health & Concessions
        $fin = $this->get(route('owner.finances'));
        $fin->assertStatus(200);

        // Direct Scholarship Grant
        $scholRes = $this->post(route('owner.concessions.grant_scholarship'), [
            'payment_record_id' => $this->paymentRecord->id,
            'scholarship_title' => 'Merit Board Fellowship',
            'amount'            => 50,
            'reason'            => 'Top ranking scholar concession',
        ]);
        $scholRes->assertSessionHas('flash_success');

        // Late Penalty Waiver
        $waiveRes = $this->post(route('owner.defaulters.waive_penalty', ['id' => $this->paymentRecord->id]));
        $waiveRes->assertSessionHas('flash_success');

        // 4. Emergency Decree Broadcast
        $decreeRes = $this->post(route('owner.broadcast_emergency'), [
            'alert_title'   => 'Campus Health Protocol Phase 2',
            'alert_message' => 'Classes transition to hybrid model for tomorrow.',
        ]);
        $decreeRes->assertSessionHas('flash_success');

        // 5. Delinquency Summons & Board Notices
        $summonsRes = $this->post(route('owner.defaulters.batch_notice'));
        $summonsRes->assertSessionHas('flash_success');

        // 6. Master Academic Result Gate
        $gateRes = $this->post(route('owner.toggle_result_gate'));
        $gateRes->assertSessionHas('flash_success');

        // 7. Faculty Commendation
        $commRes = $this->post(route('owner.faculty.commendation'), [
            'teacher_name'       => $this->teacher->name,
            'commendation_title' => 'Outstanding Instructional Leadership',
            'commendation_body'  => 'Outstanding instructional leadership in mathematics and physics.',
        ]);
        $commRes->assertSessionHas('flash_success');

        // 8. Ledger, Faculty, Campus Profile, Dossier, Subscription
        $this->get(route('owner.audit_ledger'))->assertStatus(200);
        $this->get(route('owner.faculty'))->assertStatus(200);
        $this->get(route('owner.academics'))->assertStatus(200);
        $this->get(route('owner.campus'))->assertStatus(200);
        $this->get(route('owner.export_dossier'))->assertStatus(200);
        $this->get(route('owner.subscription'))->assertStatus(200);

        // 9. Absorbed Campus Admin Suite
        $this->get(route('students.create'))->assertStatus(200);
        $this->get(route('students.list', $this->class->id))->assertStatus(200);
        $this->get(route('students.import.index'))->assertStatus(200);
        $this->get(route('classes.index'))->assertStatus(200);
        $this->get(route('sections.index'))->assertStatus(200);
        $this->get(route('subjects.index'))->assertStatus(200);
        $this->get(route('tt.index'))->assertStatus(200);
        $this->get(route('exams.index'))->assertStatus(200);
        $this->get(route('grades.index'))->assertStatus(200);
        $this->get(route('dorms.index'))->assertStatus(200);
        $this->get(route('users.index'))->assertStatus(200);
        $this->get(route('school.settings'))->assertStatus(200);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 4: PRINCIPAL (Pedagogy, Outlier Radar & Certificates)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_4_principal_complete_feature_suite()
    {
        $this->actingAs($this->principal);

        // 1. Cockpit & Outlier Radar
        $this->get(route('principal.dashboard'))->assertStatus(200);
        $this->get(route('principal.performance'))->assertStatus(200);

        // 2. Disciplinary Misconduct Strike & Restitution Fine
        $discRes = $this->post(route('principal.discipline.store'), [
            'student_id'       => $this->student->id,
            'offense_title'    => 'Unauthorized laboratory entry',
            'offense_category' => 'misconduct',
            'severity'         => 'high',
            'description'      => 'Unauthorized entry into physical chemistry lab',
            'action_taken'     => 'fine',
            'fine_amount'      => 1200,
            'incident_date'    => now()->toDateString(),
        ]);
        $discRes->assertSessionHas('flash_success');

        $rec = StudentDisciplinaryRecord::where('student_id', $this->student->id)->latest()->first();
        $this->assertNotNull($rec);

        // Waive Fine
        $waiveFine = $this->post(route('principal.discipline.waive', $rec->id));
        $waiveFine->assertSessionHas('flash_success');

        // 3. Issue Tamper-Proof Transfer & Character Certificate
        $certRes = $this->post(route('principal.certificates.generate'), [
            'student_id'         => $this->studentRecord->id,
            'certificate_type'   => 'transfer_certificate',
            'conduct_rating'     => 'exemplary',
            'reason_for_leaving' => 'Relocation to Oxford Collegiate Academy',
            'principal_remarks'  => 'Outstanding academic standing and integrity',
        ]);
        $certRes->assertSessionHas('flash_success');

        $cert = StudentTransferCertificate::where('student_id', $this->studentRecord->id)->latest()->first();
        $this->assertNotNull($cert);

        // Verify Certificate public check
        $verifyCert = $this->get(route('principal.certificates.verify', $cert->verification_code));
        $verifyCert->assertStatus(200);

        // 4. Honor Roll Award
        $honorRes = $this->post(route('principal.academics.award_honor'), [
            'student_id' => $this->student->id,
            'title'      => 'Golden Seal of Academic Excellence',
            'category'   => 'academic',
            'citation'   => 'First in Class distinction across Mathematics & Physics',
        ]);
        $honorRes->assertSessionHas('flash_success');

        // 5. Approvals Desk (Faculty Leave)
        $leave = StaffLeaveRequest::create([
            'teacher_id'              => $this->teacher->id,
            'leave_type'              => 'medical',
            'start_date'              => now()->addDays(2),
            'end_date'                => now()->addDays(4),
            'reason'                  => 'Conference duty',
            'status'                  => 'pending',
            'school_id'               => $this->school->id,
            'teacher_name'            => $this->teacher->name,
            'substitute_teacher_name' => 'Dr. Eleanor Vance',
        ]);

        $apprRes = $this->post(route('principal.approvals.leave', $leave->id), [
            'action'                => 'approve',
            'substitute_teacher_id' => $this->teacher->id,
            'remarks'               => 'Approved with instructional coverage',
        ]);
        $apprRes->assertSessionHas('flash_success');

        // 6. Emergency Red Alert
        $alertRes = $this->post(route('principal.announcements.emergency'), [
            'title'   => 'Inclement Weather Advisory',
            'message' => 'Early dismissal for all day scholars at 14:00.',
        ]);
        $alertRes->assertSessionHas('flash_success');
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 5: TEACHER (Roll Call, CA Gradebook & Digital Coursework)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_5_teacher_complete_feature_suite()
    {
        $this->actingAs($this->teacher);

        // 1. Dashboard, Classes & Rosters
        $this->get(route('teacher.dashboard'))->assertStatus(200);
        $this->get(route('teacher.classes'))->assertStatus(200);
        $this->get(route('teacher.students'))->assertStatus(200);

        // 2. Daily Homeroom Attendance Roll Call
        $attRes = $this->post(route('teacher.attendance.mark'), [
            'status' => [
                $this->student->id => 'present',
            ],
        ]);
        $attRes->assertSessionHas('flash_success');

        // 3. Continuous Assessment Gradebook (CA1: 20, CA2: 20, Exam: 60)
        $gbRes = $this->post(route('teacher.gradebook.save'), [
            'marks' => [
                $this->student->id => [
                    'ca1'  => 18,
                    'ca2'  => 19,
                    'exam' => 54,
                ],
            ],
        ]);
        $gbRes->assertSessionHas('flash_success');

        // 4. Create Homework Assignment
        $asgRes = $this->post(route('teacher.assignments.create'), [
            'title'       => 'Trigonometric Identities Problem Set',
            'subject'     => 'Mathematics',
            'class'       => 'Grade 10 Audit',
            'due_date'    => now()->addDays(5)->toDateString(),
            'total_marks' => 100,
            'desc'        => 'Complete proofs 1 through 10 from Chapter 4.',
        ]);
        $asgRes->assertSessionHas('flash_success');

        // 5. Daily Homeroom Thought Broadcast
        $thoughtRes = $this->post(route('teacher.thoughts.store'), [
            'title'        => 'Discipline and Character',
            'quote'        => 'Self-discipline is the bridge between goals and accomplishment.',
            'reflection'   => 'Focusing daily attention on persistent incremental growth.',
            'quote_author' => 'Jim Rohn',
            'category'     => 'Growth Mindset & Resilience',
        ]);
        $thoughtRes->assertSessionHas('flash_success');

        // 6. Lesson Planner
        $planRes = $this->post(route('teacher.planner.add'), [
            'week'       => 'Week 3',
            'unit'       => 'Differential Calculus',
            'subject'    => 'Mathematics',
            'objectives' => 'Limits, continuity, and the derivative definition.',
        ]);
        $planRes->assertSessionHas('flash_success');

        // 7. Staff Leave Request
        $leaveRes = $this->post(route('teacher.leave_request'), [
            'leave_type' => 'academic_conference',
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date'   => now()->addDays(11)->toDateString(),
            'reason'     => 'International Mathematics Olympiad Conference',
        ]);
        $leaveRes->assertSessionHas('flash_success');
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 6: STUDENT (Academic Hub, Admit Card & Coursework Submissions)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_6_student_complete_feature_suite()
    {
        $this->actingAs($this->student);

        // 1. Dashboard, Schedule, Classes, Attendance, Grades, Fees
        $this->get(route('student.dashboard'))->assertStatus(200);
        $this->get(route('student.schedule'))->assertStatus(200);
        $this->get(route('student.classes'))->assertStatus(200);
        $this->get(route('student.attendance'))->assertStatus(200);
        $this->get(route('student.grades'))->assertStatus(200);
        $this->get(route('student.fees'))->assertStatus(200);

        // 2. Assignments & Coursework Submission
        $this->get(route('student.assignments'))->assertStatus(200);

        $assignment = Assignment::create([
            'school_id'    => $this->school->id,
            'teacher_id'   => $this->teacher->id,
            'class_name'   => 'Grade 10 Audit',
            'subject_name' => 'Mathematics',
            'title'        => 'Physics Lab Report',
            'instructions' => 'Pendulum period measurement',
            'due_date'     => now()->addDays(4)->toDateString(),
            'points'       => 100,
            'status'       => 'active',
        ]);

        $subRes = $this->post(route('student.assignments.submit', $assignment->id), [
            'notes' => 'Submitted completed calculation graphs.',
        ]);
        $subRes->assertSessionHas('flash_success');

        // 3. Digital Library Catalog & Book Hold
        $this->get(route('student.library'))->assertStatus(200);

        $book = Book::firstOrCreate(
            ['name' => 'Feynman Lectures on Physics (Vol 1)'],
            [
                'author'        => 'Richard Feynman',
                'book_type'     => 'Physics Reference',
                'location'      => 'Shelf P-04',
                'total_copies'  => 5,
                'issued_copies' => 0,
            ]
        );

        $holdRes = $this->post(route('student.library.reserve', $book->id));
        $holdRes->assertSessionHas('flash_success');

        // 4. Offline Tuition Slip Submission
        $slipRes = $this->post(route('student.fees.submit_offline'), [
            'pr_id'        => $this->paymentRecord->id,
            'amount'       => 45000,
            'bank_name'    => 'Standard Chartered Bank',
            'reference_no' => 'STU-OFFLINE-' . time(),
        ]);
        $slipRes->assertSessionHas('flash_success');

        // 5. Extracurricular Clubs
        $this->get(route('student.activities'))->assertStatus(200);
        $clubJoin = $this->post(route('student.activities.toggle_club', 'Robotics & STEM'));
        $clubJoin->assertSessionHas('flash_success');

        // 6. Helpdesk Support
        $this->get(route('student.support'))->assertStatus(200);
        $ticketRes = $this->post(route('student.support.ticket'), [
            'subject'  => 'Lab Locker Access Card',
            'category' => 'facilities',
            'message'  => 'Need barcode card replacement.',
        ]);
        $ticketRes->assertSessionHas('flash_success');

        // 7. Student Dossier Report
        $this->get(route('student.reports'))->assertStatus(200);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 7: PARENT (Family Portal, Multi-Ward Switcher & Inquiries)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_7_parent_complete_feature_suite()
    {
        $this->actingAs($this->parent);

        // 1. Dashboard & Multi-Ward Switcher
        $dash = $this->get(route('parent.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Parents Portal');

        $switchChild = $this->get(route('parent.dashboard', ['child' => $this->studentRecord->id]));
        $switchChild->assertStatus(200);

        // 2. My Children & Attendance Excuse
        $this->get(route('my_children'))->assertStatus(200);
        $this->get(route('parent.attendance'))->assertStatus(200);

        $excuseRes = $this->post(route('parent.attendance.excuse'), [
            'student_id'  => $this->studentRecord->id,
            'excuse_date' => now()->toDateString(),
            'reason'      => 'Medical appointment',
            'remarks'     => 'Dental surgery appointment',
        ]);
        $excuseRes->assertSessionHas('flash_success');

        // 3. Academics, Report Cards & Homework
        $this->get(route('parent.grades'))->assertStatus(200);
        $this->get(route('parent.homework'))->assertStatus(200);

        // 4. Fees, Offline Payment & Printable Receipt Voucher
        $this->get(route('parent.fees'))->assertStatus(200);

        $receipt = Receipt::create([
            'pr_id'                 => $this->paymentRecord->id,
            'receipt_no'            => 'REC-' . strtoupper(substr(md5(uniqid()), 0, 8)),
            'transaction_reference' => 'REF-VOUCHER-TEST',
            'payment_method'        => 'bank_transfer',
            'amt_paid'              => 45000,
            'balance'               => 0,
            'year'                  => '2026-2027',
            'status'                => 'verified',
            'school_id'             => $this->school->id,
        ]);

        $voucher = $this->get(route('receipt.voucher', $receipt->id));
        $voucher->assertStatus(200);
        $voucher->assertSee('Official Fee Receipt');

        // 5. Communications with Teacher & Principal Consultation
        $this->get(route('parent.communication'))->assertStatus(200);

        $inqRes = $this->post(route('parent.communication.principal_inquiry'), [
            'student_id' => $this->student->id,
            'subject'    => 'Honor roll scholarship consultation',
            'message'    => 'Would like to inquire about Cambridge Olympiad sponsorship.',
        ]);
        $inqRes->assertSessionHas('flash_success');

        // 6. Academic Calendar RFC-5545 Export
        $calExport = $this->get(route('parent.calendar.export_ics'));
        $calExport->assertStatus(200);
        $this->assertStringContainsString('BEGIN:VCALENDAR', $calExport->getContent());

        // 7. Reports Dossier
        $this->get(route('parent.reports'))->assertStatus(200);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 8: ACCOUNTANT (Cashier Desk, Slip Verification & Audit Trail)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_8_accountant_complete_feature_suite()
    {
        $this->actingAs($this->accountant);

        // 1. Dashboard
        $dash = $this->get(route('accountant.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Bursar');

        // 2. Student Search JSON API
        $search = $this->get(route('accountant.search_students', ['q' => 'Alexander']));
        $search->assertStatus(200);
        $search->assertJsonFragment(['name' => $this->student->name]);

        // 3. Counter Payment Collection (Cash/Card/POS)
        $collectRes = $this->post(route('accountant.collect_payment'), [
            'student_id'     => $this->student->id,
            'payment_id'     => $this->payment->id,
            'amt_paid'       => 1500,
            'payment_method' => 'cash',
            'notes'          => 'Counter installment cash deposit',
        ]);
        $collectRes->assertSessionHas('flash_success');

        // 4. Verification Queue & 1-Click Approval
        $this->get(route('accountant.verifications'))->assertStatus(200);

        $pendingSlip = Receipt::create([
            'pr_id'                 => $this->paymentRecord->id,
            'receipt_no'            => 'REC-PENDING-01',
            'transaction_reference' => 'REF-PENDING-SLIP-01',
            'payment_method'        => 'bank_transfer',
            'amt_paid'              => 3000,
            'balance'               => 1500,
            'year'                  => '2026-2027',
            'status'                => 'pending_verification',
            'school_id'             => $this->school->id,
        ]);

        $apprSlip = $this->post(route('accountant.verify', $pendingSlip->id));
        $apprSlip->assertSessionHas('flash_success');
        $this->assertEquals('issued', $pendingSlip->fresh()->status);

        // 5. Hardship Exam Clearance Override (discretionary limit <= 5000)
        $this->paymentRecord->balance = 3000;
        $this->paymentRecord->save();

        $clearanceRes = $this->post(route('accountant.toggle_exam_clearance', $this->paymentRecord->id));
        $clearanceRes->assertSessionHas('flash_success');

        // 6. WhatsApp Payment Reminder
        $waSingle = $this->post(route('accountant.send_single_reminder', $this->paymentRecord->id));
        $waSingle->assertSessionHas('flash_success');

        // 7. Daily Reconciliation Report & Audit Trail
        $this->get(route('accountant.daily_report'))->assertStatus(200);
        $this->get(route('accountant.audit_trail'))->assertStatus(200);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PANEL 9: LIBRARIAN (ISBN Catalog, Reservations & Circulation Counter)
    // ═════════════════════════════════════════════════════════════════════════
    public function test_panel_9_librarian_complete_feature_suite()
    {
        $this->actingAs($this->librarian);

        // 1. Dashboard
        $dash = $this->get(route('librarian.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Library & Media Desk');

        // 2. Books Catalog
        $catalog = $this->get(route('librarian.books'));
        $catalog->assertStatus(200);

        // 3. Add New Book
        $storeBook = $this->post(route('librarian.books.store'), [
            'name'         => 'Pure Mathematics: Analysis & Topology',
            'author'       => 'Dr. Walter Rudin',
            'book_type'    => 'Academic Reference',
            'location'     => 'Shelf M-09',
            'total_copies' => 8,
        ]);
        $storeBook->assertSessionHas('flash_success');

        $book = Book::where('name', 'Pure Mathematics: Analysis & Topology')->first();
        $this->assertNotNull($book);

        // 4. Update Book Details
        $updateBook = $this->post(route('librarian.books.update', $book->id), [
            'name'         => 'Pure Mathematics: Principles of Mathematical Analysis',
            'author'       => 'Dr. Walter Rudin',
            'book_type'    => 'Academic Reference',
            'location'     => 'Shelf M-10',
            'total_copies' => 12,
        ]);
        $updateBook->assertSessionHas('flash_success');
        $this->assertEquals(12, $book->fresh()->total_copies);

        // 5. Circulation Counter Checkout
        $this->get(route('librarian.circulation'))->assertStatus(200);

        $issueRes = $this->post(route('librarian.circulation.issue'), [
            'book_id'       => $book->id,
            'user_id'       => $this->student->id,
            'duration_days' => 14,
        ]);
        $issueRes->assertSessionHas('flash_success');

        $loan = BookRequest::where('book_id', $book->id)->where('user_id', $this->student->id)->latest()->first();
        $this->assertNotNull($loan);
        $this->assertEquals(0, $loan->returned);

        // 6. Return Book (Restores copy count)
        $returnRes = $this->post(route('librarian.circulation.return', $loan->id));
        $returnRes->assertSessionHas('flash_success');
        $this->assertEquals(1, $loan->fresh()->returned);

        // 7. Process & Approve Pending Student Hold
        $hold = BookRequest::create([
            'book_id'    => $book->id,
            'user_id'    => $this->student->id,
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDays(14)->toDateString(),
            'returned'   => 0,
            'status'     => 'reserved',
            'school_id'  => $this->school->id,
        ]);

        $apprHold = $this->post(route('librarian.reservations.approve', $hold->id));
        $apprHold->assertSessionHas('flash_success');
        $this->assertEquals('issued', $hold->fresh()->status);
    }
}
