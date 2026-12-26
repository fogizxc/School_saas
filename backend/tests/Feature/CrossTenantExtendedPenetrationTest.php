<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CrossTenantExtendedPenetrationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $accountantA;
    protected User $accountantB;
    protected User $studentA;
    protected User $studentB;
    protected Receipt $receiptA;
    protected Receipt $receiptB;
    protected PaymentRecord $prA;
    protected PaymentRecord $prB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::create([
            'name' => 'Extended Tenant Academy A',
            'slug' => 'ext-acad-a-' . Str::random(4),
            'code' => 'ETA-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);

        $this->schoolB = School::create([
            'name' => 'Extended Tenant Academy B',
            'slug' => 'ext-acad-b-' . Str::random(4),
            'code' => 'ETB-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);

        $this->accountantA = User::create([
            'name' => 'Bursar A',
            'email' => 'bursar_a_' . Str::random(6) . '@schoola.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'accountant',
            'school_id' => $this->schoolA->id,
            'code' => 'BUA-' . Str::random(6),
        ]);

        $this->accountantB = User::create([
            'name' => 'Bursar B',
            'email' => 'bursar_b_' . Str::random(6) . '@schoolb.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'accountant',
            'school_id' => $this->schoolB->id,
            'code' => 'BUB-' . Str::random(6),
        ]);

        $this->studentA = User::create([
            'name' => 'Student A',
            'email' => 'student_a_' . Str::random(6) . '@schoola.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'STA-' . Str::random(6),
        ]);

        $this->studentB = User::create([
            'name' => 'Student B',
            'email' => 'student_b_' . Str::random(6) . '@schoolb.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolB->id,
            'code' => 'STB-' . Str::random(6),
        ]);

        $classType = ClassType::firstOrCreate(['code' => 'SEC'], ['name' => 'Secondary']);

        $classA = MyClass::create(['name' => 'Class 10A', 'class_type_id' => $classType->id, 'school_id' => $this->schoolA->id]);
        $classB = MyClass::create(['name' => 'Class 10B', 'class_type_id' => $classType->id, 'school_id' => $this->schoolB->id]);

        $secA = Section::create(['name' => 'A1', 'my_class_id' => $classA->id, 'school_id' => $this->schoolA->id]);
        $secB = Section::create(['name' => 'B1', 'my_class_id' => $classB->id, 'school_id' => $this->schoolB->id]);

        StudentRecord::create([
            'school_id' => $this->schoolA->id,
            'user_id' => $this->studentA->id,
            'my_class_id' => $classA->id,
            'section_id' => $secA->id,
            'adm_no' => 'ADM-A-' . Str::random(4),
            'session' => '2026-2027',
            'grad' => 0,
        ]);

        StudentRecord::create([
            'school_id' => $this->schoolB->id,
            'user_id' => $this->studentB->id,
            'my_class_id' => $classB->id,
            'section_id' => $secB->id,
            'adm_no' => 'ADM-B-' . Str::random(4),
            'session' => '2026-2027',
            'grad' => 0,
        ]);

        $payA = Payment::create([
            'school_id' => $this->schoolA->id,
            'title' => 'Tuition A',
            'amount' => 5000,
            'my_class_id' => $classA->id,
            'description' => 'Tuition Fee A',
            'year' => '2026-2027',
            'ref_no' => 'PAY-A-' . strtoupper(Str::random(8)),
            'fee_head' => 'Term 1',
        ]);

        $payB = Payment::create([
            'school_id' => $this->schoolB->id,
            'title' => 'Tuition B',
            'amount' => 5000,
            'my_class_id' => $classB->id,
            'description' => 'Tuition Fee B',
            'year' => '2026-2027',
            'ref_no' => 'PAY-B-' . strtoupper(Str::random(8)),
            'fee_head' => 'Term 1',
        ]);

        $this->prA = PaymentRecord::create([
            'school_id' => $this->schoolA->id,
            'payment_id' => $payA->id,
            'student_id' => $this->studentA->id,
            'amt_paid' => 5000.00,
            'balance' => 0.00,
            'paid' => 1,
            'year' => '2026-2027',
            'ref_no' => 'PR-A-' . strtoupper(Str::random(8)),
            'status' => 'paid',
        ]);

        $this->prB = PaymentRecord::create([
            'school_id' => $this->schoolB->id,
            'payment_id' => $payB->id,
            'student_id' => $this->studentB->id,
            'amt_paid' => 5000.00,
            'balance' => 0.00,
            'paid' => 1,
            'year' => '2026-2027',
            'ref_no' => 'PR-B-' . strtoupper(Str::random(8)),
            'status' => 'paid',
        ]);

        $this->receiptA = Receipt::create([
            'school_id' => $this->schoolA->id,
            'pr_id' => $this->prA->id,
            'amt_paid' => 5000.00,
            'balance' => 0.00,
            'year' => '2026-2027',
            'receipt_no' => 'REC-A-' . strtoupper(Str::random(6)),
            'payment_method' => 'cash',
            'status' => 'issued',
        ]);

        $this->receiptB = Receipt::create([
            'school_id' => $this->schoolB->id,
            'pr_id' => $this->prB->id,
            'amt_paid' => 5000.00,
            'balance' => 0.00,
            'year' => '2026-2027',
            'receipt_no' => 'REC-B-' . strtoupper(Str::random(6)),
            'payment_method' => 'cash',
            'status' => 'issued',
        ]);
    }

    public function test_cross_tenant_receipt_idor_download_blocked()
    {
        // Accountant A attempts to download/view Receipt from School B
        TenantContext::setSchool($this->schoolA);

        $response = $this->actingAs($this->accountantA)->get(route('accountant.receipt_voucher', $this->receiptB->id));

        // Must fail closed (404 Not Found or 403 Forbidden due to SchoolScope)
        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_background_worker_context_switching_isolation()
    {
        // Simulate Job 1 running in context of School A
        TenantContext::setSchool($this->schoolA);
        $recordsA = PaymentRecord::all();
        $this->assertTrue($recordsA->every(fn($r) => $r->school_id === $this->schoolA->id));
        $this->assertFalse($recordsA->contains('id', $this->prB->id));

        // Simulate Worker clearing context between jobs
        TenantContext::clearSchool();
        $this->assertNull(TenantContext::getSchoolId());

        // In fail-closed tenant architecture, queries without school context return empty (1=0)
        $unscopedRecords = PaymentRecord::all();
        $this->assertCount(0, $unscopedRecords);

        // Simulate Job 2 running in context of School B
        TenantContext::setSchool($this->schoolB);
        $recordsB = PaymentRecord::all();
        $this->assertTrue($recordsB->every(fn($r) => $r->school_id === $this->schoolB->id));
        $this->assertFalse($recordsB->contains('id', $this->prA->id));

        // Worker clears context again
        TenantContext::clearSchool();
        $this->assertNull(TenantContext::getSchoolId());
    }

    public function test_nested_eager_loading_cross_tenant_isolation()
    {
        TenantContext::setSchool($this->schoolA);

        $students = StudentRecord::with(['my_class', 'section', 'user'])->get();
        $this->assertGreaterThan(0, $students->count());

        foreach ($students as $sr) {
            $this->assertEquals($this->schoolA->id, $sr->school_id);
            $this->assertEquals($this->schoolA->id, $sr->my_class->school_id);
            $this->assertEquals($this->schoolA->id, $sr->section->school_id);
            $this->assertEquals($this->schoolA->id, $sr->user->school_id);
        }
    }

    public function test_raw_sql_queries_strict_school_enforcement()
    {
        // Direct DB raw query with school parameter
        $resultsA = DB::table('receipts')
            ->where('school_id', $this->schoolA->id)
            ->get();

        $this->assertGreaterThan(0, $resultsA->count());
        $this->assertTrue($resultsA->every(fn($r) => $r->school_id === $this->schoolA->id));
        $this->assertFalse($resultsA->contains('id', $this->receiptB->id));
    }

    public function test_cache_namespace_isolation()
    {
        $cacheKeyA = "school_{$this->schoolA->id}_financial_summary";
        $cacheKeyB = "school_{$this->schoolB->id}_financial_summary";

        Cache::put($cacheKeyA, ['total' => 5000, 'school' => 'A'], 60);
        Cache::put($cacheKeyB, ['total' => 99000, 'school' => 'B'], 60);

        $cachedA = Cache::get($cacheKeyA);
        $cachedB = Cache::get($cacheKeyB);

        $this->assertEquals('A', $cachedA['school']);
        $this->assertEquals(5000, $cachedA['total']);

        $this->assertEquals('B', $cachedB['school']);
        $this->assertEquals(99000, $cachedB['total']);
    }
}
