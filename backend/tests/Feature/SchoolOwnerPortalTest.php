<?php

namespace Tests\Feature;

use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SchoolOwnerPortalTest extends TestCase
{
    use DatabaseTransactions;

    protected $owner;
    protected $student;
    protected $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::where('user_type', 'school_owner')->first();
        if (!$this->owner) {
            $this->owner = User::create([
                'name' => 'Sir Arthur Sterling',
                'username' => 'owner',
                'email' => 'owner@lumora.edu',
                'user_type' => 'school_owner',
                'password' => bcrypt('owner'),
                'school_id' => 1,
                'code' => 'OWN-001',
                'gender' => 'Male'
            ]);
        }

        $this->student = User::where('user_type', 'student')->first();
        $this->superAdmin = User::where('user_type', 'super_admin')->first();

        \App\Services\TenantContext::setSchoolId(1);

        if (!PaymentRecord::exists()) {
            $classType = \App\Models\ClassType::firstOrCreate(['name' => 'College', 'code' => 'COL']);
            $class = \App\Models\MyClass::firstOrCreate(['name' => 'Class 1', 'class_type_id' => $classType->id]);
            $section = \App\Models\Section::firstOrCreate(['name' => 'Gold', 'my_class_id' => $class->id], ['active' => 1]);
            $studentUser = User::firstOrCreate(['username' => 'test_owner_st'], [
                'name' => 'Test Student', 'user_type' => 'student', 'password' => bcrypt('secret'), 'school_id' => 1, 'code' => 'TST-ST-01', 'gender' => 'Male'
            ]);
            \App\Models\StudentRecord::firstOrCreate(['user_id' => $studentUser->id], [
                'my_class_id' => $class->id, 'section_id' => $section->id, 'school_id' => 1, 'adm_no' => 'ADM-OWN-01', 'session' => '2026-2027'
            ]);
            $payment = \App\Models\Payment::firstOrCreate(['title' => 'Tuition Fee 2026'], [
                'my_class_id' => $class->id, 'amount' => 1500, 'year' => '2026-2027', 'ref_no' => 'PAY-REF-01', 'school_id' => 1
            ]);
            PaymentRecord::firstOrCreate(['payment_id' => $payment->id, 'student_id' => $studentUser->id], [
                'amt_paid' => 500, 'balance' => 1000, 'year' => '2026-2027', 'school_id' => 1, 'paid' => 0
            ]);
        }
    }

    public function test_school_owner_dashboard_loads_with_executive_metrics()
    {
        $this->actingAs($this->owner);

        $response = $this->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Office of the Chancellor');
        $response->assertSee('Annual Tuition Realization');
        $response->assertSee('Student Body');
        $response->assertSee('Faculty & Staff Ratio');
        $response->assertSee('Institution Academic Index');
        $response->assertSee('Executive School Leadership');
        $response->assertSee('Cross-Panel Supervisory');
    }

    public function test_school_owner_all_subpages_render_cleanly()
    {
        $this->actingAs($this->owner);

        $routes = [
            'owner.finances',
            'owner.faculty',
            'owner.academics',
            'owner.campus',
            'owner.export_dossier',
            'owner.directives',
            'owner.audit_ledger',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $this->assertEquals(200, $response->getStatusCode(), "School Owner route [{$route}] failed with status " . $response->getStatusCode());
        }
    }

    public function test_school_owner_can_publish_and_toggle_chancellor_directive()
    {
        $this->actingAs($this->owner);

        // 1. Publish Directive
        $response = $this->post(route('owner.directives.store'), [
            'title' => 'Term 3 Strategic Academic Rigor Protocols',
            'message' => 'All departmental chairs must complete midterm evaluations by Friday.',
            'audience' => 'teachers',
            'priority' => 'high',
            'require_acknowledgement' => '1',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('principal_announcements', [
            'author_id' => $this->owner->id,
            'audience' => 'teachers',
            'priority' => 'high',
            'is_active' => true,
        ]);

        $directive = PrincipalAnnouncement::where('author_id', $this->owner->id)->latest()->first();
        $this->assertStringContainsString('CHANCELLOR DIRECTIVE', $directive->title);

        // 2. Toggle Directive to Archive
        $toggleRes = $this->post(route('owner.directives.toggle', $directive->id));
        $toggleRes->assertStatus(302);
        $this->assertFalse((bool) $directive->fresh()->is_active);

        // 3. Reactivate
        $this->post(route('owner.directives.toggle', $directive->id));
        $this->assertTrue((bool) $directive->fresh()->is_active);
    }

    public function test_school_owner_can_authorize_and_revoke_fee_concession()
    {
        $this->actingAs($this->owner);

        $pr = PaymentRecord::first();
        if (!$pr) {
            $this->markTestSkipped('No payment record available.');
        }

        $pr->update([
            'concession_amount' => 500,
            'concession_status' => 'pending',
            'concession_reason' => 'Chancellor Board Scholarship'
        ]);

        // 1. Authorize
        $authRes = $this->post(route('owner.concessions.authorize', $pr->id));
        $authRes->assertStatus(302);
        $this->assertEquals('approved', $pr->fresh()->concession_status);
        $this->assertEquals($this->owner->id, $pr->fresh()->concession_approved_by);

        // 2. Revoke
        $revokeRes = $this->post(route('owner.concessions.revoke', $pr->id));
        $revokeRes->assertStatus(302);
        $this->assertEquals('rejected', $pr->fresh()->concession_status);
    }

    public function test_school_owner_can_broadcast_emergency_decree()
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('owner.broadcast_emergency'), [
            'alert_title' => 'Severe Weather Early Dismissal',
            'alert_message' => 'All campus buses depart at 1:30 PM due to weather warnings.',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('principal_announcements', [
            'author_id' => $this->owner->id,
            'priority' => 'urgent',
            'audience' => 'all',
            'is_active' => true,
        ]);
    }

    public function test_school_owner_can_access_cross_panel_supervisory_routes()
    {
        $this->actingAs($this->owner);

        // School Owner has supervisory clearance across accountant and principal desks
        $resAccountant = $this->get(route('accountant.daily_report'));
        $this->assertEquals(200, $resAccountant->getStatusCode());

        $resAudit = $this->get(route('accountant.audit_trail'));
        $this->assertEquals(200, $resAudit->getStatusCode());

        $resPrincipal = $this->get(route('principal.dashboard'));
        $this->assertEquals(200, $resPrincipal->getStatusCode());
    }

    public function test_super_admin_can_access_school_owner_dashboard()
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('owner.dashboard'));
        $response->assertStatus(200);
    }

    public function test_student_cannot_access_school_owner_portal()
    {
        $this->actingAs($this->student);

        $response = $this->get(route('owner.dashboard'));
        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
    }

    public function test_school_owner_can_send_direct_executive_memo()
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('owner.send_memo'), [
            'recipient' => 'principal',
            'subject' => 'Midterm Academic Review Strategy',
            'message' => 'Please provide comprehensive report by Friday evening.',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('principal_announcements', [
            'author_name' => 'Sir Arthur Sterling (Chancellor Desk)',
            'priority' => 'urgent',
            'is_active' => true,
        ]);
    }

    public function test_school_owner_can_grant_grace_period_and_dispatch_board_notice()
    {
        $this->actingAs($this->owner);

        $pr = PaymentRecord::first();
        if (!$pr) {
            $this->markTestSkipped('No payment record available.');
        }

        // Grant Grace Period
        $resGrace = $this->post(route('owner.grant_grace_period', $pr->id));
        $resGrace->assertStatus(302);
        $this->assertTrue((bool)$pr->fresh()->exam_cleared);

        // Dispatch Board Notice
        $resNotice = $this->post(route('owner.dispatch_board_notice', $pr->id));
        $resNotice->assertStatus(302);
        $this->assertDatabaseHas('fee_audit_logs', [
            'action' => 'chancellor_board_notice_dispatched',
            'payment_record_id' => $pr->id,
        ]);
    }

    public function test_school_owner_can_toggle_academic_result_gate()
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('owner.toggle_result_gate'));
        $response->assertStatus(302);

        $session = \App\Helpers\Qs::getCurrentSession() ?: '2026-2027';
        $this->assertDatabaseHas('term_result_releases', [
            'session' => $session,
        ]);
    }

    public function test_school_owner_can_grant_direct_scholarship_and_log_audit()
    {
        $this->actingAs($this->owner);

        $pr = PaymentRecord::first();
        if (!$pr) {
            $this->markTestSkipped('No payment record available.');
        }

        $pr->update(['balance' => 1200, 'concession_amount' => 0]);

        $response = $this->post(route('owner.concessions.grant_scholarship'), [
            'payment_record_id' => $pr->id,
            'scholarship_title' => 'Chancellor Board Distinction Award',
            'amount' => 450,
            'reason' => 'Outstanding academic olympiad performance',
        ]);

        $response->assertStatus(302);
        $fresh = $pr->fresh();
        $this->assertEquals(450, (float)$fresh->concession_amount);
        $this->assertEquals(750, (float)$fresh->balance);
        $this->assertEquals('approved', $fresh->concession_status);

        $this->assertDatabaseHas('fee_audit_logs', [
            'action' => 'chancellor_scholarship_granted',
            'payment_record_id' => $pr->id,
        ]);
    }

    public function test_school_owner_can_batch_authorize_pending_concessions()
    {
        $this->actingAs($this->owner);

        $pr = PaymentRecord::first();
        if (!$pr) {
            $this->markTestSkipped('No payment record available.');
        }

        $pr->update([
            'concession_status' => 'pending',
            'concession_amount' => 200,
        ]);

        $response = $this->post(route('owner.concessions.batch_authorize'));
        $response->assertStatus(302);
        $this->assertEquals('approved', $pr->fresh()->concession_status);

        $this->assertDatabaseHas('fee_audit_logs', [
            'action' => 'chancellor_concession_batch_approved',
            'payment_record_id' => $pr->id,
        ]);
    }

    public function test_school_owner_can_waive_late_penalty_fee()
    {
        $this->actingAs($this->owner);

        $pr = PaymentRecord::first();
        if (!$pr) {
            $this->markTestSkipped('No payment record available.');
        }

        $pr->update(['balance' => 500]);

        $response = $this->post(route('owner.defaulters.waive_penalty', $pr->id));
        $response->assertStatus(302);
        $this->assertEquals(350, (float)$pr->fresh()->balance);

        $this->assertDatabaseHas('fee_audit_logs', [
            'action' => 'chancellor_penalty_waived',
            'payment_record_id' => $pr->id,
        ]);
    }

    public function test_school_owner_can_dispatch_batch_board_delinquency_summons()
    {
        $this->actingAs($this->owner);

        $pr = PaymentRecord::first();
        if (!$pr) {
            $student = User::where('user_type', 'student')->first();
            $pr = PaymentRecord::create([
                'payment_id' => 1,
                'student_id' => $student ? $student->id : 1,
                'amt_paid' => 100,
                'balance' => 1000,
                'paid' => 0,
                'year' => '2026-2027',
                'ref_no' => 'PR-TEST-BATCH-01',
                'school_id' => $this->owner->school_id ?: 1,
            ]);
        } else {
            $pr->update(['balance' => 1000]);
        }

        $response = $this->post(route('owner.defaulters.batch_notice'));
        $response->assertStatus(302);

        $this->assertDatabaseHas('fee_audit_logs', [
            'action' => 'chancellor_board_notice_dispatched',
        ]);
    }

    public function test_school_owner_can_confer_faculty_commendation()
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('owner.faculty.commendation'), [
            'teacher_name' => 'Dr. Marcus Vance',
            'commendation_title' => 'Excellence in STEM Innovation & Robotics',
            'commendation_body' => 'Awarded for mentoring students to victory at the National Science Fair.',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('principal_announcements', [
            'author_name' => 'Sir Arthur Sterling (Office of the Chancellor)',
            'priority' => 'high',
            'audience' => 'teachers',
        ]);
    }
}
