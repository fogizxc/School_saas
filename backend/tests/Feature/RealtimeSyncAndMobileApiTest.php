<?php

namespace Tests\Feature;

use App\Events\CampusRealtimeUpdated;
use App\Models\ClassType;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Notice;
use App\Models\ParentTeacherMessage;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PushSubscription;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\TermResultRelease;
use App\Services\RealtimeSyncService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RealtimeSyncAndMobileApiTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected MyClass $classA;
    protected Section $sectionA;
    protected User $teacherA;
    protected User $parentA;
    protected User $studentUserA;
    protected StudentRecord $studentRecordA;
    protected User $otherSchoolParentB;
    protected string $parentTokenA;
    protected string $teacherTokenA;
    protected string $parentTokenB;

    protected function setUp(): void
    {
        parent::setUp();

        $uid = uniqid('rt_');

        $this->schoolA = School::create([
            'name' => 'Realtime Campus A ' . $uid,
            'code' => 'RTA' . strtoupper(substr($uid, -4)),
            'email' => "admina_{$uid}@rt.test",
            'phone' => '9810000001',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'current_session' => '2026-2027',
        ]);

        $this->schoolB = School::create([
            'name' => 'Realtime Campus B ' . $uid,
            'code' => 'RTB' . strtoupper(substr($uid, -4)),
            'email' => "adminb_{$uid}@rt.test",
            'phone' => '9810000002',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'current_session' => '2026-2027',
        ]);

        $classType = ClassType::firstOrCreate(['name' => 'Primary', 'code' => 'PRI']);

        $this->classA = MyClass::withoutGlobalScopes()->create([
            'name' => 'Class 7 ' . $uid,
            'class_type_id' => $classType->id,
            'school_id' => $this->schoolA->id,
        ]);

        $this->teacherA = User::create([
            'name' => 'Teacher A',
            'email' => "ta_{$uid}@rt.test",
            'username' => "ta_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'teacher',
            'code' => 'TCH' . strtoupper(substr($uid, -5)),
            'school_id' => $this->schoolA->id,
            'status' => 'active',
        ]);

        $this->sectionA = Section::withoutGlobalScopes()->create([
            'name' => 'A',
            'my_class_id' => $this->classA->id,
            'teacher_id' => $this->teacherA->id,
            'active' => 1,
            'school_id' => $this->schoolA->id,
        ]);

        $this->parentA = User::create([
            'name' => 'Parent A',
            'email' => "pa_{$uid}@rt.test",
            'username' => "pa_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'parent',
            'code' => 'PAR' . strtoupper(substr($uid, -5)),
            'school_id' => $this->schoolA->id,
            'status' => 'active',
        ]);

        $this->studentUserA = User::create([
            'name' => 'Student A',
            'email' => "sa_{$uid}@rt.test",
            'username' => "sa_{$uid}",
            'password' => Hash::make('15052014'),
            'user_type' => 'student',
            'code' => 'STU' . strtoupper(substr($uid, -5)),
            'school_id' => $this->schoolA->id,
            'status' => 'active',
        ]);

        $this->studentRecordA = StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentUserA->id,
            'my_parent_id' => $this->parentA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'RT-' . strtoupper(substr($uid, -6)),
            'session' => '2026-2027',
            'school_id' => $this->schoolA->id,
            'student_status' => 'active',
            'grad' => false,
        ]);

        $this->otherSchoolParentB = User::create([
            'name' => 'Parent B',
            'email' => "pb_{$uid}@rt.test",
            'username' => "pb_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'parent',
            'code' => 'PRB' . strtoupper(substr($uid, -5)),
            'school_id' => $this->schoolB->id,
            'status' => 'active',
        ]);

        $this->parentTokenA = $this->postJson('/api/v1/auth/login', [
            'login' => $this->parentA->email,
            'password' => 'Password@123!',
            'device_name' => 'iOS Test',
        ])->json('token');

        $this->teacherTokenA = $this->postJson('/api/v1/auth/login', [
            'login' => $this->teacherA->email,
            'password' => 'Password@123!',
            'device_name' => 'Android Test',
        ])->json('token');

        $this->parentTokenB = $this->postJson('/api/v1/auth/login', [
            'login' => $this->otherSchoolParentB->email,
            'password' => 'Password@123!',
            'device_name' => 'iOS Other',
        ])->json('token');
    }

    public function test_observer_emits_realtime_events_on_attendance_and_ptm_mutations()
    {
        Event::fake([CampusRealtimeUpdated::class]);
        RealtimeSyncService::resetRequestDeduplication();

        StudentDailyAttendance::create([
            'school_id' => $this->schoolA->id,
            'student_id' => $this->studentUserA->id,
            'student_record_id' => $this->studentRecordA->id,
            'attendance_date' => '2026-12-19',
            'status' => 'present',
            'marked_by' => $this->teacherA->id,
        ]);

        ParentTeacherMessage::create([
            'school_id' => $this->schoolA->id,
            'parent_id' => $this->parentA->id,
            'teacher_id' => $this->teacherA->id,
            'student_id' => $this->studentUserA->id,
            'subject' => 'Exam Prep',
            'message' => 'Please review maths notes.',
            'status' => 'open',
        ]);

        Event::assertDispatched(CampusRealtimeUpdated::class, function (CampusRealtimeUpdated $e) {
            return $e->domain === 'attendance' && $e->channelName === 'student.' . $this->studentRecordA->id;
        });

        Event::assertDispatched(CampusRealtimeUpdated::class, function (CampusRealtimeUpdated $e) {
            return $e->domain === 'ptm' && $e->channelName === 'user.' . $this->teacherA->id;
        });
    }

    public function test_mobile_realtime_config_and_multi_entity_sync_respect_tenant_and_result_gate()
    {
        Notice::create([
            'school_id' => $this->schoolA->id,
            'title' => 'School A Notice',
            'content' => 'Parents meet on Saturday',
            'audience' => 'parents',
            'is_active' => true,
        ]);

        StudentDailyAttendance::create([
            'school_id' => $this->schoolA->id,
            'student_id' => $this->studentUserA->id,
            'student_record_id' => $this->studentRecordA->id,
            'attendance_date' => '2026-12-19',
            'status' => 'present',
            'marked_by' => $this->teacherA->id,
        ]);

        $payment = Payment::withoutGlobalScopes()->create([
            'title' => 'Term 1 Fee',
            'amount' => 5000,
            'ref_no' => 'REF-' . uniqid(),
            'method' => 'Online',
            'my_class_id' => $this->classA->id,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        PaymentRecord::withoutGlobalScopes()->create([
            'payment_id' => $payment->id,
            'student_id' => $this->studentUserA->id,
            'ref_no' => 'PR-' . uniqid(),
            'amt_paid' => 1500,
            'balance' => 3500,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        Mark::withoutGlobalScopes()->create([
            'student_id' => $this->studentUserA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'subject_id' => 1,
            'exam_id' => 1,
            'tex1' => 92,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        auth()->forgetGuards();
        $cfgRes = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->getJson('/api/v1/realtime/config');
        $cfgRes->assertStatus(200)->assertJson(['ok' => true]);
        $channels = $cfgRes->json('realtime.channels');
        $this->assertContains('private-user.' . $this->parentA->id, $channels);
        $this->assertContains('private-school.' . $this->schoolA->id, $channels);
        $this->assertContains('private-student.' . $this->studentRecordA->id, $channels);

        // Before result release gate (locked): marks must stay hidden in mobile/sync
        $gate = TermResultRelease::withoutGlobalScopes()->create([
            'school_id' => $this->schoolA->id,
            'session' => '2026-2027',
            'exam_id' => 1,
            'exam_name' => 'Midterm Exam',
            'is_released' => false,
            'released_by' => $this->teacherA->id,
        ]);

        auth()->forgetGuards();
        $syncLocked = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->getJson('/api/v1/mobile/sync');
        $syncLocked->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'attendance_summary' => ['present' => 1, 'rate' => 100],
                'fee_summary' => ['total_due' => 3500, 'total_paid' => 1500, 'unpaid_count' => 1],
            ]);
        $this->assertEmpty($syncLocked->json('recent_marks'));

        // After Principal releases session results: marks appear in mobile/sync
        $gate->update([
            'is_released' => true,
            'released_at' => now(),
        ]);

        auth()->forgetGuards();
        $syncReleased = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->getJson('/api/v1/mobile/sync');
        $syncReleased->assertStatus(200);
        $this->assertNotEmpty($syncReleased->json('recent_marks'));

        // Cross-tenant parent cannot see School A notices/data
        auth()->forgetGuards();
        $otherSync = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenB)
            ->getJson('/api/v1/mobile/sync');
        $otherSync->assertStatus(200);
        $this->assertEmpty($otherSync->json('recent_broadcasts'));
    }

    public function test_mobile_push_token_registration_and_broadcast_channel_isolation()
    {
        auth()->forgetGuards();
        $pushRes = $this->withHeader('Authorization', 'Bearer ' . $this->teacherTokenA)
            ->postJson('/api/v1/devices/push-token', [
                'token' => 'ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]',
                'platform' => 'android',
            ]);
        $pushRes->assertStatus(200)->assertJson(['ok' => true, 'platform' => 'android']);

        $this->assertTrue(PushSubscription::where('user_id', $this->teacherA->id)->exists());

        // Broadcasting channel callbacks: Parent B MUST be blocked from School A and Student A channels
        config(['broadcasting.default' => 'reverb']);
        app(\Illuminate\Contracts\Broadcasting\Factory::class)->forgetDrivers();
        RealtimeSyncService::ensureChannelsRegistered();

        auth()->forgetGuards();
        $deniedSchool = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenB)
            ->postJson('/api/v1/broadcasting/auth', [
                'socket_id' => '12345.67890',
                'channel_name' => 'private-school.' . $this->schoolA->id,
            ]);
        $this->assertTrue(in_array($deniedSchool->getStatusCode(), [403, 401], true));

        auth()->forgetGuards();
        $allowedSchool = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->postJson('/api/v1/broadcasting/auth', [
                'socket_id' => '12345.67890',
                'channel_name' => 'private-school.' . $this->schoolA->id,
            ]);
        $allowedSchool->assertStatus(200)->assertJsonStructure(['auth']);
    }

    public function test_mobile_offline_fee_submission_and_ptm_messaging_sync_in_realtime()
    {
        Event::fake([CampusRealtimeUpdated::class]);

        $payment = Payment::withoutGlobalScopes()->create([
            'title' => 'Lab Fee',
            'amount' => 2500,
            'ref_no' => 'PAY-' . uniqid(),
            'method' => 'Cash',
            'my_class_id' => $this->classA->id,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        $pr = PaymentRecord::withoutGlobalScopes()->create([
            'payment_id' => $payment->id,
            'student_id' => $this->studentUserA->id,
            'ref_no' => 'PR-' . uniqid(),
            'amt_paid' => 0,
            'balance' => 2500,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        $rawCode = strtoupper(substr(uniqid(), -8));
        $utr = 'UTR-' . $rawCode;

        // Cross-tenant parent cannot submit offline slip for School A student
        auth()->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenB)
            ->postJson('/api/v1/payments/offline', [
                'payment_record_id' => $pr->id,
                'amt_paid' => 2500,
                'payment_method' => 'upi',
                'transaction_reference' => $utr,
            ])
            ->assertStatus(403);

        // Authorized parent submits offline payment
        auth()->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->postJson('/api/v1/payments/offline', [
                'payment_record_id' => $pr->id,
                'amt_paid' => 2500,
                'payment_method' => 'upi',
                'transaction_reference' => $utr,
                'notes' => 'Paid via mobile UPI app',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'data' => ['status' => 'pending_verification']]);

        // Formatted canonical replay with distinct Idempotency-Key must be rejected with 409
        auth()->forgetGuards();
        $this->withHeaders([
            'Authorization'   => 'Bearer ' . $this->parentTokenA,
            'Idempotency-Key' => 'retry_canonical_' . $rawCode,
        ])
            ->postJson('/api/v1/payments/offline', [
                'payment_record_id' => $pr->id,
                'amt_paid' => 2500,
                'payment_method' => 'upi',
                'transaction_reference' => 'UTR:' . $rawCode,
            ])
            ->assertStatus(409);

        // Parent resolves child teachers and sends PTM message -> Teacher replies
        auth()->forgetGuards();
        $teachersRes = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->getJson('/api/v1/ptm/teachers');
        $teachersRes->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertNotEmpty($teachersRes->json('data.teachers'));

        auth()->forgetGuards();
        $msgRes = $this->withHeader('Authorization', 'Bearer ' . $this->parentTokenA)
            ->postJson('/api/v1/ptm/messages', [
                'student_id' => $this->studentUserA->id,
                'teacher_id' => $this->teacherA->id,
                'subject' => 'Science lab progress check',
                'message' => 'Could we review this week experiment scores?',
            ]);
        $msgRes->assertStatus(201)->assertJson(['ok' => true]);
        $msgId = $msgRes->json('data.id');

        auth()->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->teacherTokenA)
            ->postJson("/api/v1/ptm/messages/{$msgId}/reply", [
                'reply' => 'Reviewed — scoring 92% and ready for term assessment.',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'data' => ['status' => 'replied']]);

        Event::assertDispatched(CampusRealtimeUpdated::class, fn ($e) => $e->domain === 'fees');
        Event::assertDispatched(CampusRealtimeUpdated::class, fn ($e) => $e->domain === 'ptm');
    }
}
