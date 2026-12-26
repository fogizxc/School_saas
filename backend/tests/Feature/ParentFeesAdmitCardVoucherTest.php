<?php

namespace Tests\Feature;

use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ParentFeesAdmitCardVoucherTest extends TestCase
{
    use DatabaseTransactions;

    protected $parent;
    protected $student;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parent = User::where('user_type', 'parent')->first();
        if (!$this->parent) {
            $this->parent = User::factory()->create([
                'user_type' => 'parent',
                'name' => 'Parent Kaba',
                'username' => 'parent_test',
                'school_id' => 1,
            ]);
        }

        $schoolId = $this->parent->school_id ?: 1;
        TenantContext::setSchoolId($schoolId);

        $this->studentRecord = StudentRecord::where('my_parent_id', $this->parent->id)->first();
        if (!$this->studentRecord) {
            $classType = \App\Models\ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
            $class = \App\Models\MyClass::firstOrCreate(['name' => 'Grade 10 Test', 'class_type_id' => $classType->id]);
            $section = \App\Models\Section::firstOrCreate(['name' => 'Section A', 'my_class_id' => $class->id], ['active' => 1]);
            $student = User::factory()->create(['user_type' => 'student', 'name' => 'Test Student', 'school_id' => $schoolId]);
            $this->studentRecord = StudentRecord::create([
                'user_id' => $student->id,
                'my_class_id' => $class->id,
                'section_id' => $section->id,
                'my_parent_id' => $this->parent->id,
                'adm_no' => 'ADM-TEST-99',
                'session' => '2026-2027',
                'school_id' => $schoolId,
            ]);
        }

        $this->student = $this->studentRecord->user;

        $structure = \App\Models\ClassFeeStructure::create([
            'school_id'        => $schoolId,
            'my_class_id'      => $this->studentRecord->my_class_id,
            'year'             => '2026-2027',
            'version'          => 1,
            'status'           => 'published',
            'instalment_count' => 4,
            'recurring_total'  => 6000,
            'annual_total'     => 0,
            'total_annual_fee' => 6000,
            'published_at'     => now(),
        ]);

        foreach ([1 => '1st Installment', 2 => '2nd Installment', 3 => '3rd Installment', 4 => '4th Installment'] as $num => $title) {
            \App\Models\FeeStructureInstalment::create([
                'class_fee_structure_id' => $structure->id,
                'instalment_number'      => $num,
                'title'                  => $title,
                'recurring_amount'       => 1500,
                'annual_amount'          => 0,
                'total_amount'           => 1500,
                'status'                 => $num <= 2 ? 'published' : 'draft',
                'due_date'               => now()->addMonths(($num - 1) * 3)->toDateString(),
            ]);
        }

        $payment = \App\Models\Payment::create([
            'school_id'   => $schoolId,
            'title'       => '1st Installment Tuition',
            'amount'      => 1500,
            'my_class_id' => $this->studentRecord->my_class_id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-FEE-' . uniqid(),
        ]);

        $pr = PaymentRecord::create([
            'school_id'  => $schoolId,
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'amt_paid'   => 1500,
            'balance'    => 0,
            'paid'       => true,
            'year'       => '2026-2027',
            'ref_no'     => 'PR-FEE-' . uniqid(),
        ]);

        Receipt::create([
            'pr_id'          => $pr->id,
            'school_id'      => $schoolId,
            'receipt_no'     => 'LUM-FEE-REC-' . uniqid(),
            'amt_paid'       => 1500,
            'balance'        => 0,
            'year'           => '2026-2027',
            'status'         => 'verified',
            'payment_method' => 'bank_transfer',
        ]);
    }

    public function test_parent_fees_page_renders_whole_year_schedule_with_blurred_future_installments()
    {
        $this->actingAs($this->parent);

        $res = $this->get(route('parent.fees', ['child' => $this->studentRecord->id]));

        $res->assertStatus(200);
        $res->assertSee('School Fees & Financial Standing', false);
        $res->assertSee('Outstanding Balance Due');
        $res->assertSee('Itemized Class Fee Schedule');

        // 1st Installment (Paid)
        $res->assertSee('1st Installment');
        $res->assertSee('Paid in Full');

        // 2nd Installment (Current)
        $res->assertSee('2nd Installment');

        // 3rd & 4th Installment (Future & Blurred)
        $res->assertSee('3rd Installment');
        $res->assertSee('4th Installment');
        $res->assertSee('future-installment-row');
        $res->assertSee('Locked');

        // Print Admit Card Button & Receipt Voucher Button
        $res->assertSee('Print Admit Card');
        $res->assertSee('View Voucher');
    }

    public function test_parent_can_access_receipt_voucher_without_403_or_login_redirect()
    {
        $this->actingAs($this->parent);

        $payment = \App\Models\Payment::firstOrCreate([
            'title' => 'Tuition Fee 2026',
            'amount' => 1500,
            'year' => '2026-2027',
            'my_class_id' => $this->studentRecord->my_class_id,
        ], [
            'ref_no' => 'PAY-REF-TEST-' . uniqid(),
        ]);

        $pr = PaymentRecord::firstOrCreate([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
        ], [
            'amt_paid' => 1500,
            'balance' => 0,
            'paid' => 1,
            'year' => '2026-2027',
        ]);

        $receipt = Receipt::firstOrCreate([
            'pr_id' => $pr->id,
        ], [
            'receipt_no' => 'LUM-TEST-REC-' . uniqid(),
            'amt_paid' => 1500,
            'balance' => 0,
            'year' => '2026-2027',
            'status' => 'verified',
            'payment_method' => 'bank_transfer',
        ]);

        $res = $this->get(route('accountant.receipt_voucher', $receipt->id));

        $res->assertStatus(200);
        $res->assertSee('Official Fee Receipt');
        $res->assertSee($receipt->receipt_no);
    }
}
