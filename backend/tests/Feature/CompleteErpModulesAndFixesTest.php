<?php

namespace Tests\Feature;

use App\Helpers\BarcodeSvg;
use App\Models\AdmissionEnquiry;
use App\Models\ClassType;
use App\Models\Dorm;
use App\Models\InventoryItem;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\SchoolExpense;
use App\Models\Section;
use App\Models\StaffPayslip;
use App\Models\State;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Models\TeacherAttendance;
use App\Models\TransportAllocation;
use App\Models\TransportRoute;
use App\Models\VisitorLog;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompleteErpModulesAndFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $ownerA;
    protected User $accountManagerA;
    protected User $principalA;
    protected User $accountantA;
    protected User $teacherA;
    protected User $parentA;
    protected User $studentA;
    protected User $studentA2;
    protected User $ownerB;

    protected MyClass $classA;
    protected Section $sectionA;
    protected StudentRecord $srA;
    protected StudentRecord $srA2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');

        $this->schoolA = School::create([
            'name'                 => 'Alpha Heritage Academy',
            'code'                 => 'AHA_' . strtoupper(Str::random(4)),
            'slug'                 => 'alpha-' . strtolower(Str::random(5)),
            'status'               => 'active',
            'subscription_plan'    => 'enterprise',
            'subscription_status'  => 'active',
            'subscription_ends_at' => now()->addYear(),
            'address'              => '12 Park Street, Bengaluru',
            'phone'                => '+91 9811100001',
            'email'                => 'office@alphaheritage.edu.in',
        ]);

        $this->schoolB = School::create([
            'name'                 => 'Beta Crest Academy',
            'code'                 => 'BCA_' . strtoupper(Str::random(4)),
            'slug'                 => 'beta-' . strtolower(Str::random(5)),
            'status'               => 'active',
            'subscription_plan'    => 'enterprise',
            'subscription_status'  => 'active',
            'subscription_ends_at' => now()->addYear(),
        ]);

        TenantContext::setSchool($this->schoolA);

        $mkUser = function (string $role, int $schoolId) {
            return User::create([
                'name'      => ucfirst(str_replace('_', ' ', $role)) . ' ' . strtoupper(Str::random(3)),
                'username'  => $role . '_' . strtolower(Str::random(6)),
                'email'     => $role . '_' . strtolower(Str::random(6)) . '@erp.test',
                'password'  => Hash::make('StrongPass@123'),
                'user_type' => $role,
                'school_id' => $schoolId,
                'code'      => strtoupper(substr($role, 0, 3)) . rand(100, 999),
                'phone'     => '98' . rand(10000000, 99999999),
            ]);
        };

        $this->ownerA          = $mkUser('school_owner', $this->schoolA->id);
        $this->accountManagerA = $mkUser('account_manager', $this->schoolA->id);
        $this->principalA      = $mkUser('principal', $this->schoolA->id);
        $this->accountantA     = $mkUser('accountant', $this->schoolA->id);
        $this->teacherA        = $mkUser('teacher', $this->schoolA->id);
        $this->parentA         = $mkUser('parent', $this->schoolA->id);
        $this->studentA        = $mkUser('student', $this->schoolA->id);
        $this->studentA2       = $mkUser('student', $this->schoolA->id);
        $this->ownerB          = $mkUser('school_owner', $this->schoolB->id);

        $ct = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->classA = MyClass::create([
            'name'          => 'Class 8',
            'class_type_id' => $ct->id,
            'school_id'     => $this->schoolA->id,
        ]);
        $this->sectionA = Section::create([
            'name'        => 'A',
            'my_class_id' => $this->classA->id,
            'teacher_id'  => $this->teacherA->id,
            'active'      => 1,
            'school_id'   => $this->schoolA->id,
        ]);

        $this->srA = StudentRecord::create([
            'user_id'      => $this->studentA->id,
            'my_parent_id' => $this->parentA->id,
            'my_class_id'  => $this->classA->id,
            'section_id'   => $this->sectionA->id,
            'adm_no'       => 'AHA-2026-001',
            'session'      => '2026-2027',
            'school_id'    => $this->schoolA->id,
        ]);

        $this->srA2 = StudentRecord::create([
            'user_id'      => $this->studentA2->id,
            'my_parent_id' => $this->parentA->id,
            'my_class_id'  => $this->classA->id,
            'section_id'   => $this->sectionA->id,
            'adm_no'       => 'AHA-2026-002',
            'session'      => '2026-2027',
            'school_id'    => $this->schoolA->id,
        ]);
    }

    public function test_scannable_barcodes_render_and_embed_across_passes_certificates_and_id_cards()
    {
        $svg = BarcodeSvg::render('LUM-PASS-TEST');
        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('<rect ', $svg);

        $uri = BarcodeSvg::toDataUri('AHA-2026-001');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);

        // Parent pickup pass HTML & PDF contain data URI barcode
        $passHtml = $this->actingAs($this->parentA)->get(route('parent.pickup_pass', $this->srA->id));
        $passHtml->assertStatus(200);
        $passHtml->assertSee('data:image/svg+xml;base64,', false);

        $passPdf = $this->actingAs($this->parentA)->get(route('parent.pickup_pass.pdf', $this->srA->id));
        $passPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $passPdf->getContent());

        // Single ID Card HTML & PDF (no fake pipe barcodes)
        $idHtml = $this->actingAs($this->accountManagerA)->get(route('school.id_cards.student', $this->srA->id));
        $idHtml->assertStatus(200);
        $idHtml->assertSee('data:image/svg+xml;base64,', false);
        $idHtml->assertDontSee('||| | ||||');

        $idPdf = $this->actingAs($this->accountManagerA)->get(route('school.id_cards.student.pdf', $this->srA->id));
        $idPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $idPdf->getContent());

        // Certificate verification HTML & PDF
        $cert = StudentTransferCertificate::create([
            'school_id'          => $this->schoolA->id,
            'student_id'         => $this->srA->id,
            'certificate_no'     => 'TC-2026-' . rand(100, 999),
            'certificate_type'   => 'bonafide',
            'conduct_rating'     => 'Excellent',
            'library_cleared'    => true,
            'fees_cleared'       => true,
            'issued_date'        => now()->toDateString(),
            'verification_code'  => 'VER-' . strtoupper(Str::random(8)),
            'reason_for_leaving' => 'Academic certification',
        ]);

        $certHtml = $this->actingAs($this->principalA)->get(route('principal.certificates.verify', $cert->verification_code));
        $certHtml->assertStatus(200);
        $certHtml->assertSee('data:image/svg+xml;base64,', false);

        $certPdf = $this->actingAs($this->principalA)->get(route('principal.certificates.pdf', $cert->verification_code));
        $certPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $certPdf->getContent());
    }

    public function test_visitor_gate_check_in_checkout_pass_verification_and_tenant_isolation()
    {
        // Unauthorized roles blocked
        $this->actingAs($this->teacherA)->get(route('erp.visitors.index'))->assertStatus(403);

        // Account manager checks in a visitor
        $res = $this->actingAs($this->accountManagerA)->post(route('erp.visitors.store'), [
            'visitor_name'    => 'Ramesh Kulkarni',
            'phone'           => '9822211223',
            'purpose'         => 'Parent Teacher Consultation',
            'visiting_person' => 'Principal',
            'id_proof'        => 'DL-1234',
        ]);
        $res->assertRedirect(route('erp.visitors.index'));

        $visitor = VisitorLog::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->latest('id')->first();
        $this->assertNotNull($visitor);
        $this->assertStringStartsWith('VIS-', $visitor->pass_code);
        $this->assertNull($visitor->checked_out_at);

        // Printable visitor pass renders SVG barcode
        $passView = $this->actingAs($this->principalA)->get(route('erp.visitors.pass', $visitor->id));
        $passView->assertStatus(200);
        $passView->assertSee($visitor->pass_code);
        $passView->assertSee('data:image/svg+xml;base64,', false);

        // Verify valid parent daily pickup token at gate
        $today = date('Ymd');
        $pickupToken = \App\Helpers\Qs::generateDailyPickupToken((int) $this->srA->id, (int) $this->parentA->id);
        $verifyRes = $this->actingAs($this->accountManagerA)->get(route('erp.visitors.index', ['verify_token' => $pickupToken]));
        $verifyRes->assertStatus(200);
        $verifyRes->assertSee('Student Pickup Pass');
        $verifyRes->assertSee($this->studentA->name);

        // Reject invalid pickup token
        $badVerify = $this->actingAs($this->accountManagerA)->get(route('erp.visitors.index', ['verify_token' => 'LUM-PASS-INVALID']));
        $badVerify->assertStatus(200);
        $badVerify->assertSee('REJECTED');

        // Checkout visitor
        $this->actingAs($this->accountManagerA)
            ->post(route('erp.visitors.checkout', $visitor->id))
            ->assertRedirect(route('erp.visitors.index'));
        $visitor->refresh();
        $this->assertNotNull($visitor->checked_out_at);

        // Cross-tenant School B owner gets 404
        TenantContext::setSchool($this->schoolB);
        $this->actingAs($this->ownerB)->get(route('erp.visitors.pass', $visitor->id))->assertStatus(404);
        $this->actingAs($this->ownerB)->post(route('erp.visitors.checkout', $visitor->id))->assertStatus(404);
    }

    public function test_admission_enquiries_pipeline_conversion_and_tenant_isolation()
    {
        $this->actingAs($this->teacherA)->get(route('erp.enquiries.index'))->assertStatus(403);

        $this->actingAs($this->accountManagerA)->post(route('erp.enquiries.store'), [
            'student_name'  => 'Ananya Rao',
            'parent_name'   => 'Mohan Rao',
            'phone'         => '9844012345',
            'email'         => 'mohan.rao@example.com',
            'class_applied' => 'Class 8',
            'source'        => 'walk_in',
        ])->assertRedirect(route('erp.enquiries.index'));

        $enquiry = AdmissionEnquiry::withoutGlobalScopes()
            ->where('school_id', $this->schoolA->id)
            ->where('student_name', 'Ananya Rao')
            ->first();
        $this->assertNotNull($enquiry);
        $this->assertEquals('new', $enquiry->status);

        // Update pipeline stage
        $this->actingAs($this->principalA)->post(route('erp.enquiries.status', $enquiry->id), [
            'status' => 'test_scheduled',
            'notes'  => 'Scheduled entrance test on Monday.',
        ])->assertRedirect(route('erp.enquiries.index'));
        $this->assertEquals('test_scheduled', $enquiry->fresh()->status);

        // Convert to Admission hands off with prefill
        $convertRes = $this->actingAs($this->accountManagerA)->post(route('erp.enquiries.convert', $enquiry->id));
        $convertRes->assertRedirect(route('account_manager.student_management', ['enquiry_id' => $enquiry->id]));

        $prefillPage = $this->actingAs($this->accountManagerA)
            ->get(route('account_manager.student_management', ['enquiry_id' => $enquiry->id]));
        $prefillPage->assertStatus(200);
        $prefillPage->assertSee('Ananya Rao');

        // Submitting single student with enquiry_id completes conversion to admitted
        $storeRes = $this->actingAs($this->accountManagerA)->postJson(route('account_manager.student_management.store'), [
            'first_name'    => 'Ananya',
            'last_name'     => 'Rao',
            'gender'        => 'Female',
            'my_class_id'   => $this->classA->id,
            'section_id'    => $this->sectionA->id,
            'father_name'   => 'Mohan Rao',
            'father_phone'  => '9844012345',
            'father_email'  => 'mohan.rao@example.com',
            'enquiry_id'    => $enquiry->id,
        ]);
        $storeRes->assertStatus(200)->assertJson(['ok' => true]);

        $enquiry->refresh();
        $this->assertEquals('admitted', $enquiry->status);
        $this->assertNotNull($enquiry->converted_student_id);

        // Cross-tenant isolation
        TenantContext::setSchool($this->schoolB);
        $this->actingAs($this->ownerB)->post(route('erp.enquiries.status', $enquiry->id), ['status' => 'closed'])->assertStatus(404);
        $this->actingAs($this->ownerB)->delete(route('erp.enquiries.destroy', $enquiry->id))->assertStatus(404);
    }

    public function test_transport_fleet_capacity_student_assignment_and_portal_visibility()
    {
        $this->actingAs($this->studentA)->get(route('erp.transport.index'))->assertStatus(403);

        // Create 1-seat bus route to verify capacity check
        $this->actingAs($this->ownerA)->post(route('erp.transport.routes.store'), [
            'route_name'   => 'Route Alpha - South',
            'vehicle_no'   => 'ka-01-f-9988',
            'driver_name'  => 'Vikram Singh',
            'driver_phone' => '9811155566',
            'stops'        => 'Jayanagar, JP Nagar',
            'monthly_fee'  => 1800,
            'capacity'     => 1,
        ])->assertRedirect(route('erp.transport.index'));

        $route = TransportRoute::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->first();
        $this->assertNotNull($route);
        $this->assertEquals('KA-01-F-9988', $route->vehicle_no);

        // Assign student 1 -> succeeds & syncs StudentRecord
        $this->actingAs($this->accountManagerA)->post(route('erp.transport.assign'), [
            'student_record_id'  => $this->srA->id,
            'transport_route_id' => $route->id,
            'pickup_stop'        => 'Jayanagar 4th Block',
        ])->assertRedirect(route('erp.transport.index'));

        $this->srA->refresh();
        $this->assertTrue((bool) $this->srA->transport_required);
        $this->assertStringContainsString('Route Alpha - South', $this->srA->transport_route);

        // Assign student 2 -> rejected because route capacity is 1
        $overRes = $this->actingAs($this->accountManagerA)->post(route('erp.transport.assign'), [
            'student_record_id'  => $this->srA2->id,
            'transport_route_id' => $route->id,
            'pickup_stop'        => 'JP Nagar',
        ]);
        $overRes->assertSessionHas('flash_danger');
        $this->assertDatabaseMissing('transport_allocations', ['student_record_id' => $this->srA2->id]);

        // Visible on Student & Parent Dashboards
        $this->actingAs($this->studentA)->get(route('student.dashboard'))
            ->assertStatus(200)
            ->assertSee('Route Alpha - South');
        $this->actingAs($this->parentA)->get(route('parent.dashboard'))
            ->assertStatus(200)
            ->assertSee('Route Alpha - South');

        // Deleting route with active students fails cleanly
        $this->actingAs($this->ownerA)->delete(route('erp.transport.routes.destroy', $route->id))
            ->assertSessionHas('flash_danger');

        // Unassign then delete succeeds
        $alloc = TransportAllocation::withoutGlobalScopes()->where('student_record_id', $this->srA->id)->first();
        $this->actingAs($this->ownerA)->delete(route('erp.transport.unassign', $alloc->id));
        $this->actingAs($this->ownerA)->delete(route('erp.transport.routes.destroy', $route->id))
            ->assertSessionHas('flash_success');

        // Cross-tenant isolation
        TenantContext::setSchool($this->schoolB);
        $this->actingAs($this->ownerB)->post(route('erp.transport.assign'), [
            'student_record_id'  => $this->srA->id,
            'transport_route_id' => $route->id,
        ])->assertStatus(404);
    }

    public function test_payroll_calculation_attendance_deduction_expense_sync_and_pdf_payslip()
    {
        $this->actingAs($this->teacherA)->get(route('erp.payroll.index'))->assertStatus(403);

        // Save salary structure for teacherA: gross = 30000 + 6000 + 2000 + 1000 = 39000; fixed deductions = 1800 + 200 = 2000
        $this->actingAs($this->accountantA)->post(route('erp.payroll.structure.save'), [
            'user_id'         => $this->teacherA->id,
            'basic_salary'    => 30000,
            'hra'             => 6000,
            'da'              => 2000,
            'ta'              => 1000,
            'pf_deduction'    => 1800,
            'tds_deduction'   => 200,
            'bank_account_no' => 'XXXX7890',
            'ifsc_code'       => 'sbin0004321',
        ])->assertRedirect(route('erp.payroll.index'));

        // Record 2 absent days in 2026-12 (2/26 * 39000 = 3000 absence deduction)
        TeacherAttendance::create([
            'school_id'       => $this->schoolA->id,
            'teacher_id'      => $this->teacherA->id,
            'attendance_date' => '2026-12-03',
            'status'          => 'absent',
            'marked_by'       => $this->principalA->id,
        ]);
        TeacherAttendance::create([
            'school_id'       => $this->schoolA->id,
            'teacher_id'      => $this->teacherA->id,
            'attendance_date' => '2026-12-10',
            'status'          => 'absent',
            'marked_by'       => $this->principalA->id,
        ]);

        // Generate payroll
        $this->actingAs($this->accountantA)->post(route('erp.payroll.generate'), [
            'month_year'   => '2026-12',
            'working_days' => 26,
        ])->assertRedirect(route('erp.payroll.index', ['month_year' => '2026-12']));

        $payslip = StaffPayslip::withoutGlobalScopes()
            ->where('school_id', $this->schoolA->id)
            ->where('user_id', $this->teacherA->id)
            ->where('month_year', '2026-12')
            ->first();

        $this->assertNotNull($payslip);
        $this->assertEquals(2, $payslip->absent_days);
        $this->assertEquals(5000.00, (float) $payslip->deductions);
        $this->assertEquals(34000.00, (float) $payslip->net_salary);

        // Re-running payroll for same month skips without creating duplicates
        $this->actingAs($this->accountantA)->post(route('erp.payroll.generate'), [
            'month_year'   => '2026-12',
            'working_days' => 26,
        ]);
        $this->assertEquals(1, StaffPayslip::withoutGlobalScopes()
            ->where('school_id', $this->schoolA->id)
            ->where('user_id', $this->teacherA->id)
            ->where('month_year', '2026-12')
            ->count());

        // Mark paid records expense once
        $this->actingAs($this->accountantA)->post(route('erp.payroll.mark_paid', $payslip->id), [
            'payment_mode' => 'NEFT',
        ])->assertRedirect(route('erp.payroll.index', ['month_year' => '2026-12']));

        $this->assertEquals('paid', $payslip->fresh()->payment_status);
        $this->assertEquals(1, SchoolExpense::withoutGlobalScopes()
            ->where('school_id', $this->schoolA->id)
            ->where('reference_no', $payslip->payslip_no)
            ->where('amount', 34000)
            ->count());

        // Binary A4 PDF payslip download
        $pdfRes = $this->actingAs($this->accountantA)->get(route('erp.payroll.payslip.pdf', $payslip->id));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Cross-tenant isolation
        TenantContext::setSchool($this->schoolB);
        $this->actingAs($this->ownerB)->get(route('erp.payroll.payslip.pdf', $payslip->id))->assertStatus(404);
    }

    public function test_inventory_stock_adjustments_and_dorm_capacity_tracking()
    {
        $this->actingAs($this->accountantA)->post(route('erp.inventory.store'), [
            'sku'           => 'UNI-001',
            'name'          => 'Winter School Blazer (Medium)',
            'category'      => 'uniforms',
            'quantity'      => 20,
            'unit_price'    => 950,
            'reorder_level' => 8,
            'location'      => 'Store Room B',
        ])->assertRedirect(route('erp.inventory.index'));

        $item = InventoryItem::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->first();
        $this->assertNotNull($item);

        // Issue 15 -> 5 left (low stock!)
        $this->actingAs($this->accountantA)->post(route('erp.inventory.adjust', $item->id), [
            'adjustment_type' => 'issue',
            'delta'           => 15,
        ])->assertRedirect(route('erp.inventory.index'));
        $this->assertEquals(5, $item->fresh()->quantity);
        $this->assertTrue($item->fresh()->isLowStock());

        // Cannot issue more than available stock (5)
        $this->actingAs($this->accountantA)->post(route('erp.inventory.adjust', $item->id), [
            'adjustment_type' => 'issue',
            'delta'           => 10,
        ])->assertSessionHas('flash_danger');
        $this->assertEquals(5, $item->fresh()->quantity);

        // Dorm capacity, warden & fee tracking
        $this->actingAs($this->ownerA)->post(route('dorms.store'), [
            'name'        => 'Tagore Boys Hostel',
            'description' => 'Senior wing block',
            'capacity'    => 60,
            'warden_name' => 'Mr. Arvind Sharma',
            'monthly_fee' => 4500,
        ])->assertStatus(200);

        $dorm = Dorm::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->where('name', 'Tagore Boys Hostel')->first();
        $this->assertNotNull($dorm);
        $this->assertEquals(60, (int) $dorm->capacity);
        $this->assertEquals('Mr. Arvind Sharma', $dorm->warden_name);

        $this->actingAs($this->ownerA)->get(route('dorms.index'))
            ->assertStatus(200)
            ->assertSee('0 / 60 beds')
            ->assertSee('Mr. Arvind Sharma');
    }

    public function test_security_hardening_password_min8_fail_closed_challan_and_readiness_command()
    {
        // Password shorter than 8 characters is rejected by UserRequest
        $state = State::first() ?: State::create(['name' => 'Karnataka']);
        $userRes = $this->actingAs($this->ownerA)->post(route('users.store'), [
            'name'      => 'Short Pass Staff User',
            'user_type' => 'teacher',
            'gender'    => 'Male',
            'address'   => '123 Campus Road, City',
            'state_id'  => $state->id,
            'email'     => 'shortpass_' . strtolower(Str::random(5)) . '@erp.test',
            'password'  => '123',
        ]);
        $userRes->assertSessionHasErrors('password');

        // Fail-closed fee challan aborts 404 when a student record has no school_id instead of falling back to School::first()
        $orphanStudentUser = User::create([
            'name'      => 'Orphan Student',
            'username'  => 'orphan_' . strtolower(Str::random(5)),
            'email'     => 'orphan_' . strtolower(Str::random(5)) . '@erp.test',
            'password'  => Hash::make('StrongPass@123'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code'      => 'ORP' . rand(100, 999),
        ]);
        $orphanSr = StudentRecord::withoutGlobalScopes()->create([
            'user_id'     => $orphanStudentUser->id,
            'my_class_id' => $this->classA->id,
            'section_id'  => $this->sectionA->id,
            'session'     => '2026-2027',
            'school_id'   => $this->schoolA->id,
        ]);
        // Clear school_id via query builder to bypass trait auto-fill
        \DB::table('student_records')->where('id', $orphanSr->id)->update(['school_id' => null]);

        $payment = Payment::create([
            'title'       => 'Term 1 Tuition',
            'amount'      => 15000,
            'ref_no'      => 'PAY-' . rand(1000, 9999),
            'my_class_id' => $this->classA->id,
            'year'        => '2026-2027',
            'school_id'   => $this->schoolA->id,
        ]);
        PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $orphanStudentUser->id,
            'ref_no'     => 'PR-' . rand(1000, 9999),
            'amt_paid'   => 0,
            'balance'    => 15000,
            'paid'       => 0,
            'year'       => '2026-2027',
            'school_id'  => $this->schoolA->id,
        ]);

        $this->actingAs($this->accountantA)
            ->get(route('fees.challan', $orphanStudentUser->id))
            ->assertStatus(403);

        // Even when the orphan student accesses their own challan, null school_id fails closed (404) rather than falling back to School::first()
        $this->actingAs($orphanStudentUser)
            ->get(route('fees.challan', $orphanStudentUser->id))
            ->assertStatus(404);

        // Production readiness artisan command executes cleanly
        $this->artisan('lumora:production-check')
            ->assertExitCode(0);
    }
}
