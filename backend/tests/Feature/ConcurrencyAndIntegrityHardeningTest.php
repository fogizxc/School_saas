<?php

namespace Tests\Feature;

use App\Models\ApiDeviceToken;
use App\Models\ClassType;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConcurrencyAndIntegrityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    protected $schoolOwner;
    protected $accountant;
    protected $student;
    protected $myClass;
    protected $section;
    protected $subject;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolOwner = User::where('user_type', 'school_owner')->first();
        if (!$this->schoolOwner) {
            $this->schoolOwner = User::create([
                'name' => 'Test School Owner',
                'username' => 'test_owner_' . uniqid(),
                'email' => 'owner_' . uniqid() . '@school.test',
                'password' => bcrypt('lumora123'),
                'user_type' => 'school_owner',
                'code' => 'OWN01',
                'school_id' => 1,
            ]);
        }
        $this->schoolOwner->update(['school_id' => 1]);

        $this->accountant = User::where('user_type', 'accountant')->first();
        if (!$this->accountant) {
            $this->accountant = User::create([
                'name' => 'Test Accountant',
                'username' => 'test_acc_' . uniqid(),
                'email' => 'acc_' . uniqid() . '@school.test',
                'password' => bcrypt('lumora123'),
                'user_type' => 'accountant',
                'code' => 'ACC01',
                'school_id' => 1,
            ]);
        }
        $this->accountant->update(['school_id' => 1]);

        $this->student = User::where('user_type', 'student')->first();
        if (!$this->student) {
            $this->student = User::create([
                'name' => 'Test Student',
                'username' => 'test_stud_' . uniqid(),
                'email' => 'stud_' . uniqid() . '@school.test',
                'password' => bcrypt('lumora123'),
                'user_type' => 'student',
                'code' => 'STU01',
                'school_id' => 1,
            ]);
        }
        $this->student->update(['school_id' => 1]);

        $classType = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->myClass = MyClass::first() ?: MyClass::create(['name' => 'Grade 10', 'class_type_id' => $classType->id]);
        $this->section = Section::first() ?: Section::create(['name' => 'Gold', 'my_class_id' => $this->myClass->id, 'active' => 1]);

        $teacher = User::where('user_type', 'teacher')->first() ?: $this->schoolOwner;
        $this->subject = Subject::first() ?: Subject::create([
            'name' => 'Physics',
            'slug' => 'physics',
            'my_class_id' => $this->myClass->id,
            'teacher_id' => $teacher->id,
            'school_id' => 1,
        ]);

        $this->studentRecord = StudentRecord::where('user_id', $this->student->id)->first();
        if (!$this->studentRecord) {
            $this->studentRecord = StudentRecord::create([
                'user_id' => $this->student->id,
                'my_class_id' => $this->myClass->id,
                'section_id' => $this->section->id,
                'adm_no' => 'ADM-SEC-01',
                'session' => '2026-2027',
                'school_id' => 1,
                'grad' => 0,
            ]);
        } else {
            $this->studentRecord->update([
                'my_class_id' => $this->myClass->id,
                'section_id' => $this->section->id,
                'grad' => 0,
            ]);
        }

        \App\Services\TenantContext::setSchool(1);
    }

    /** @test */
    public function test_class_deletion_blocked_if_active_students_or_sections_exist()
    {
        // Class has active section and active student record
        $response = $this->actingAs($this->schoolOwner)->delete(route('classes.destroy', $this->myClass->id));
        $response->assertSessionHas('flash_danger');

        // Confirm class was not deleted
        $this->assertDatabaseHas('my_classes', ['id' => $this->myClass->id]);
    }

    /** @test */
    public function test_section_deletion_blocked_if_active_students_exist()
    {
        $response = $this->actingAs($this->schoolOwner)->delete(route('sections.destroy', $this->section->id));
        $this->assertDatabaseHas('sections', ['id' => $this->section->id]);
    }

    /** @test */
    public function test_subject_deletion_blocked_if_exam_marks_exist()
    {
        $exam = \App\Models\Exam::firstOrCreate([
            'name' => 'First Term Exam',
            'term' => 1,
            'year' => '2026-2027',
        ]);

        Mark::create([
            'student_id' => $this->student->id,
            'my_class_id' => $this->myClass->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_id' => $exam->id,
            't1' => 20,
            'exm' => 60,
            'tex1' => 80,
            'sub_pos' => 1,
            'year' => '2026-2027',
        ]);

        $response = $this->actingAs($this->schoolOwner)->delete(route('subjects.destroy', $this->subject->id));
        $response->assertSessionHas('flash_danger');
        $this->assertDatabaseHas('subjects', ['id' => $this->subject->id]);
    }

    /** @test */
    public function test_student_deletion_blocked_if_confirmed_fee_payments_exist()
    {
        $payment = Payment::firstOrCreate(
            ['title' => 'Tuition Term 1', 'my_class_id' => $this->myClass->id],
            [
                'amount' => 500,
                'ref_no' => 'PAY-' . uniqid(),
                'year' => '2026-2027',
                'school_id' => 1,
            ]
        );

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no' => 'PR-' . uniqid(),
            'amt_paid' => 250,
            'balance' => 250,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => 1,
        ]);

        Receipt::create([
            'pr_id' => $pr->id,
            'amt_paid' => 250,
            'balance' => 250,
            'receipt_no' => 'REC-' . uniqid(),
            'status' => 'issued',
            'payment_method' => 'cash',
            'year' => '2026-2027',
            'school_id' => 1,
        ]);

        $encodedId = \App\Helpers\Qs::hash($this->student->id);

        $response = $this->actingAs($this->schoolOwner)->delete(route('students.destroy', $encodedId));
        $response->assertSessionHas('flash_danger');

        // Confirm student record still exists in database
        $this->assertDatabaseHas('student_records', ['id' => $this->studentRecord->id]);
        $this->assertDatabaseHas('users', ['id' => $this->student->id]);
    }

    /** @test */
    public function test_password_change_revokes_api_device_tokens_and_resets_api_token()
    {
        $originalPassword = 'OldPassword123';
        $this->student->password = Hash::make($originalPassword);
        $this->student->api_token = 'api_token_' . Str::random(32);
        $this->student->save();

        ApiDeviceToken::create([
            'user_id' => $this->student->id,
            'device_name' => 'iPhone 15 Pro',
            'token_hash' => hash('sha256', uniqid('mock_token_', true)),
            'expires_at' => now()->addDays(30),
        ]);

        $this->assertGreaterThanOrEqual(1, ApiDeviceToken::where('user_id', $this->student->id)->count());

        $newPassword = 'NewPassword456';
        $response = $this->actingAs($this->student)->put(route('my_account.change_pass'), [
            'current_password' => $originalPassword,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertSessionHas('flash_success');

        $this->student->refresh();
        $this->assertTrue(Hash::check($newPassword, $this->student->password));
        $this->assertNull($this->student->api_token, 'api_token must be cleared on password reset');
        $this->assertEquals(0, ApiDeviceToken::where('user_id', $this->student->id)->count(), 'All mobile device tokens must be revoked');
    }

    /** @test */
    public function test_accountant_verify_with_locking()
    {
        $payment = Payment::firstOrCreate(
            ['title' => 'Science Lab Fee', 'my_class_id' => $this->myClass->id],
            [
                'amount' => 150,
                'ref_no' => 'PAY-LAB-' . uniqid(),
                'year' => '2026-2027',
                'school_id' => 1,
            ]
        );

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no' => 'PR-LAB-' . uniqid(),
            'amt_paid' => 0,
            'balance' => 150,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => 1,
        ]);

        $receipt = Receipt::create([
            'pr_id' => $pr->id,
            'amt_paid' => 150,
            'balance' => 0,
            'status' => 'pending',
            'payment_method' => 'cash',
            'year' => '2026-2027',
            'school_id' => 1,
        ]);

        $response = $this->actingAs($this->accountant)->post(route('accountant.verify', $receipt->id), [
            'notes' => 'Verified in audit test',
        ]);

        $response->assertSessionHas('flash_success');
        $receipt->refresh();
        $this->assertContains($receipt->status, ['verified', 'issued']);
    }

    /** @test */
    public function test_transfer_certificate_generation_auto_archives_student_and_reinstatement_restores_active_status()
    {
        $principal = User::where('user_type', 'principal')->first();
        if (!$principal) {
            $principal = User::create([
                'name' => 'Test Principal',
                'username' => 'test_princ_' . uniqid(),
                'email' => 'princ_' . uniqid() . '@school.test',
                'password' => bcrypt('lumora123'),
                'user_type' => 'principal',
                'code' => 'PRN01',
                'school_id' => 1,
            ]);
        }
        $principal->update(['school_id' => 1]);

        $studentRepo = app(\App\Repositories\StudentRepo::class);

        // 1. Initially student is on active class list
        $activeBefore = $studentRepo->findStudentsByClass($this->myClass->id);
        $this->assertTrue($activeBefore->contains('id', $this->studentRecord->id));

        // 2. Principal issues a Transfer Certificate
        $response = $this->actingAs($principal)->post(route('principal.certificates.generate'), [
            'student_id' => $this->studentRecord->id,
            'certificate_type' => 'transfer_certificate',
            'conduct_rating' => 'exemplary',
            'reason_for_leaving' => 'Relocating to another state',
            'principal_remarks' => 'Good conduct and scholar',
        ]);

        $response->assertSessionHas('flash_success');

        // Verify status automatically updated to 'transferred'
        $this->studentRecord->refresh();
        $this->assertEquals('transferred', $this->studentRecord->student_status);

        // 3. Scholar is immediately excluded from active class list
        $activeAfter = $studentRepo->findStudentsByClass($this->myClass->id);
        $this->assertFalse($activeAfter->contains('id', $this->studentRecord->id));

        // 4. Scholar appears in departed & transferred roster view
        $transferredView = $this->actingAs($principal)->get(route('students.transferred'));
        $transferredView->assertStatus(200);
        $transferredView->assertSee($this->student->name);
        $transferredView->assertSee('Relocating to another state');
        $transferredView->assertSee('Former Students');

        // 4b. Student appears in Principal Certificates dual-tab view
        $certView = $this->actingAs($principal)->get(route('principal.certificates'));
        $certView->assertStatus(200);
        $certView->assertSee('tab-certificates');
        $certView->assertSee('tab-departed');
        $certView->assertSee('Transferred &amp; Former Students', false);
        $certView->assertSee('Re-admit to Class');
        $certView->assertSee('Former Students'); // In Principal sidebar menu!

        // 5. Principal or Admin Re-admits / Adds Back the Scholar
        $encodedId = \App\Helpers\Qs::hash($this->studentRecord->id);
        $reinstateRes = $this->actingAs($principal)->put(route('st.reinstate', $encodedId));
        $reinstateRes->assertSessionHas('flash_success');

        // Verify status is flipped back to 'active'
        $this->studentRecord->refresh();
        $this->assertEquals('active', $this->studentRecord->student_status);

        // 6. Scholar is immediately restored to active class list
        $activeRestored = $studentRepo->findStudentsByClass($this->myClass->id);
        $this->assertTrue($activeRestored->contains('id', $this->studentRecord->id));
    }
}
