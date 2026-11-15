<?php

namespace Tests\Feature;

use App\Models\ApiDeviceToken;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassType;
use App\Models\FeeAuditLog;
use App\Models\GatewayOrder;
use App\Models\MyClass;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class DecoupledApiRemediationAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $student;
    protected User $teacher;
    protected User $schoolOwner;
    protected MyClass $class;
    protected Section $section;
    protected StudentRecord $sr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'                   => 'Remediation Academy',
            'slug'                   => 'remed-academy-' . Str::random(6),
            'code'                   => 'REM-1',
            'status'                 => 'active',
            'razorpay_account_id'    => 'acc_remed_9921',
            'payment_payout_enabled' => 1,
        ]);

        TenantContext::setSchool($this->school->id);

        $classType = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->class = MyClass::create([
            'name'          => 'Grade 10 Remediation',
            'class_type_id' => $classType->id,
            'school_id'     => $this->school->id,
        ]);

        $this->section = Section::create([
            'name'        => 'Section R1',
            'my_class_id' => $this->class->id,
            'school_id'   => $this->school->id,
        ]);

        $this->student = User::create([
            'name'      => 'Student Remed',
            'username'  => 'stud_remed_' . Str::random(5),
            'email'     => 'stud_remed_' . Str::random(5) . '@test.com',
            'password'  => Hash::make('secret123'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'api_token' => Str::random(60),
        ]);

        $this->sr = StudentRecord::create([
            'user_id'     => $this->student->id,
            'my_class_id' => $this->class->id,
            'section_id'  => $this->section->id,
            'school_id'   => $this->school->id,
            'session'     => '2026-2027',
            'adm_no'      => 'ADM-REM-' . Str::random(4),
        ]);

        $this->teacher = User::create([
            'name'      => 'Teacher Remed',
            'username'  => 'teach_remed_' . Str::random(5),
            'email'     => 'teach_remed_' . Str::random(5) . '@test.com',
            'password'  => Hash::make('secret123'),
            'user_type' => 'teacher',
            'school_id' => $this->school->id,
            'api_token' => Str::random(60),
        ]);

        $this->schoolOwner = User::create([
            'name'      => 'Owner Remed',
            'username'  => 'owner_remed_' . Str::random(5),
            'email'     => 'owner_remed_' . Str::random(5) . '@test.com',
            'password'  => Hash::make('secret123'),
            'user_type' => 'school_owner',
            'school_id' => $this->school->id,
            'api_token' => Str::random(60),
        ]);
    }

    /**
     * 1. Student Assignments Real Persistence Test (No Fake Success)
     */
    public function test_student_assignment_real_persistence_and_queries()
    {
        $assignment = Assignment::create([
            'school_id'    => $this->school->id,
            'teacher_id'   => $this->teacher->id,
            'my_class_id'  => $this->class->id,
            'section_id'   => $this->section->id,
            'title'        => 'Physics Quantum Mechanics Homework',
            'instructions' => 'Solve problems 1-10 on page 50.',
            'due_date'     => now()->addDays(4),
            'points'       => 100,
        ]);

        // Student lists assignments
        auth()->forgetGuards();
        $listRes = $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->getJson('/api/v1/student/assignments');

        $listRes->assertStatus(200);
        $listRes->assertJsonFragment(['title' => 'Physics Quantum Mechanics Homework']);

        // Student submits homework
        auth()->forgetGuards();
        $subRes = $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->postJson('/api/v1/student/assignments/submit', [
                'assignment_id' => $assignment->id,
                'notes'         => 'Completed all 10 problems with derivations.',
            ]);

        $subRes->assertStatus(200);
        $subRes->assertJson(['ok' => true, 'message' => 'Assignment submitted successfully.']);

        // Verify real database record
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $this->student->id)
            ->first();

        $this->assertNotNull($submission);
        $this->assertEquals('Completed all 10 problems with derivations.', $submission->notes);
        $this->assertEquals('submitted', $submission->status);
        $this->assertEquals($this->school->id, $submission->school_id);
    }

    /**
     * 2. Teacher Daily Attendance Real Persistence
     */
    public function test_teacher_mark_attendance_persists_to_database()
    {
        $date = now()->toDateString();

        auth()->forgetGuards();
        $resp = $this->withHeader('Authorization', 'Bearer ' . $this->teacher->api_token)
            ->postJson('/api/v1/teacher/attendance', [
                'class_id'   => $this->class->id,
                'section_id' => $this->section->id,
                'date'       => $date,
                'records'    => [
                    [
                        'student_id' => $this->student->id,
                        'status'     => 'Present',
                        'remarks'    => 'Arrived on time',
                    ],
                ],
            ]);

        $resp->assertStatus(200);
        $resp->assertJson(['ok' => true, 'total_students_marked' => 1]);

        // Verify database persistence
        $att = StudentDailyAttendance::where('student_id', $this->student->id)
            ->where('attendance_date', $date)
            ->first();

        $this->assertNotNull($att);
        $this->assertEquals('Present', $att->status);
        $this->assertEquals($this->school->id, $att->school_id);
        $this->assertEquals($this->teacher->id, $att->marked_by);
    }

    /**
     * 3. Payment Order Creation: Never Trust Client Amount, Recalculate Balance
     */
    public function test_payment_order_recalculates_balance_and_prevents_arbitrary_amounts()
    {
        $payment = Payment::create([
            'title'     => 'Term 2 Tuition Fee',
            'amount'    => 5000,
            'ref_no'    => 'PAY-REM-' . Str::random(4),
            'school_id' => $this->school->id,
            'year'      => '2026-2027',
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'year'       => '2026-2027',
            'amt_paid'   => 2000,
            'balance'    => 3000,
            'paid'       => 0,
            'school_id'  => $this->school->id,
            'ref_no'     => 'REC-REM-' . Str::random(4),
        ]);

        auth()->forgetGuards();
        // Attempting to send client-manipulated amount of 999999 is capped to remaining balance (3000)
        $resp = $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->postJson('/api/v1/payments/create-order', [
                'payment_record_id' => $pr->id,
                'amount'            => 999999,
            ]);

        $resp->assertStatus(200);
        $this->assertEquals(3000, $resp->json('data.amount'));

        // Gateway Order created with 3000
        $order = GatewayOrder::where('payment_record_id', $pr->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals(3000, (float) $order->amount);
    }

    /**
     * 4. Multi-Device Token Registry and Revocation
     */
    public function test_multi_device_tokens_and_logout_all()
    {
        // 1. Login Device 1 (Android)
        $login1 = $this->postJson('/api/v1/auth/login', [
            'login'       => $this->student->username,
            'password'    => 'secret123',
            'device_name' => 'Android Samsung Galaxy',
        ]);
        $login1->assertStatus(200);
        $token1 = $login1->json('token');

        // 2. Login Device 2 (Web Client)
        $login2 = $this->postJson('/api/v1/auth/login', [
            'login'       => $this->student->username,
            'password'    => 'secret123',
            'device_name' => 'Chrome MacOS',
        ]);
        $login2->assertStatus(200);
        $token2 = $login2->json('token');

        $this->assertNotEquals($token1, $token2);

        // Verify two tokens registered
        $deviceCount = ApiDeviceToken::where('user_id', $this->student->id)->count();
        $this->assertGreaterThanOrEqual(2, $deviceCount);

        // 3. Logout All
        $logoutAll = $this->withHeader('Authorization', 'Bearer ' . $token2)
            ->postJson('/api/v1/auth/logout-all');

        $logoutAll->assertStatus(200);
        $logoutAll->assertJson(['ok' => true]);

        // All device tokens revoked
        $this->assertEquals(0, ApiDeviceToken::where('user_id', $this->student->id)->count());
    }

    /**
     * 5. Mobile Sync: Requires Authentication and Returns Incremental Cursors
     */
    public function test_mobile_sync_requires_auth_and_provides_incremental_cursors()
    {
        // Public attempt fails (401)
        $unauth = $this->getJson('/api/v1/mobile/sync');
        $unauth->assertStatus(401);

        Notice::create([
            'school_id' => $this->school->id,
            'title'     => 'Annual Sports Day 2026',
            'content'   => 'Track and field competition this Friday.',
        ]);

        // Authenticated attempt succeeds
        auth()->forgetGuards();
        $authRes = $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->getJson('/api/v1/mobile/sync');

        $authRes->assertStatus(200);
        $this->assertTrue($authRes->json('ok'));
        $this->assertNotNull($authRes->json('sync_cursor'));
        $this->assertGreaterThanOrEqual(1, $authRes->json('changes_count'));
    }

    /**
     * 6. School Owner API: No School ID 1 Fallback & Uses Real FeeAuditLog
     */
    public function test_school_owner_uses_real_audit_log_and_has_no_school_1_fallback()
    {
        FeeAuditLog::create([
            'school_id'  => $this->school->id,
            'user_id'    => $this->schoolOwner->id,
            'action'     => 'settings_update',
            'details'    => 'Bank settlement credentials refreshed',
            'ip_address' => '127.0.0.1',
        ]);

        auth()->forgetGuards();
        $auditRes = $this->withHeader('Authorization', 'Bearer ' . $this->schoolOwner->api_token)
            ->getJson('/api/v1/school-owner/audit-ledger');

        $auditRes->assertStatus(200);
        $auditRes->assertJsonFragment(['action' => 'settings_update']);
    }
}
