<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRequest;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\SchoolExpense;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PanelFeatureCompletionVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $softwareOwner;
    protected User $schoolOwner;
    protected User $accountManager;
    protected User $principal;
    protected User $teacher;
    protected User $accountant;
    protected User $librarian;
    protected User $student;
    protected User $parent;
    protected MyClass $myClass;
    protected Section $section;
    protected StudentRecord $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'                => 'Bharati Public School',
            'code'                => 'BPS_' . strtoupper(Str::random(5)),
            'slug'                => 'bharati-' . strtolower(Str::random(5)),
            'status'              => 'active',
            'subscription_plan'   => 'enterprise',
            'subscription_status' => 'active',
            'subscription_ends_at' => now()->addYear(),
        ]);

        $mkUser = function (string $role, ?int $schoolId = null) {
            return User::create([
                'name'      => ucfirst($role) . ' User',
                'username'  => $role . '_' . strtolower(Str::random(6)),
                'email'     => $role . '_' . strtolower(Str::random(6)) . '@bps.test',
                'password'  => Hash::make('Secret@123'),
                'user_type' => $role,
                'school_id' => $schoolId,
                'code'      => strtoupper(substr($role, 0, 3)) . rand(100, 999),
                'api_token' => Str::random(60),
                'phone'     => '98765' . rand(10000, 99999),
            ]);
        };

        $this->softwareOwner  = $mkUser('software_owner', null);
        $this->schoolOwner    = $mkUser('school_owner', $this->school->id);
        $this->accountManager = $mkUser('account_manager', $this->school->id);
        $this->principal      = $mkUser('principal', $this->school->id);
        $this->teacher        = $mkUser('teacher', $this->school->id);
        $this->accountant     = $mkUser('accountant', $this->school->id);
        $this->librarian      = $mkUser('librarian', $this->school->id);
        $this->parent         = $mkUser('parent', $this->school->id);
        $this->student        = $mkUser('student', $this->school->id);

        $classType = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->myClass = MyClass::create([
            'name'          => 'Class 8-B',
            'class_type_id' => $classType->id,
            'school_id'     => $this->school->id,
        ]);
        $this->section = Section::create([
            'name'        => 'A',
            'my_class_id' => $this->myClass->id,
            'teacher_id'  => $this->teacher->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);
        $this->studentRecord = StudentRecord::create([
            'user_id'      => $this->student->id,
            'my_parent_id' => $this->parent->id,
            'my_class_id'  => $this->myClass->id,
            'section_id'   => $this->section->id,
            'adm_no'       => 'BPS-' . rand(1000, 9999),
            'session'      => \App\Helpers\Qs::getCurrentSession() ?: '2026-2027',
            'school_id'    => $this->school->id,
        ]);
    }

    public function test_accountant_expense_ledger_crud_and_owner_net_surplus_reflection(): void
    {
        $this->actingAs($this->accountant)
            ->get(route('accountant.expenses'))
            ->assertStatus(200)
            ->assertSee('School Expenses');

        $storeResp = $this->actingAs($this->accountant)
            ->post(route('accountant.expenses.store'), [
                'category'       => 'Utilities',
                'title'          => 'Generator Diesel & Solar AMC',
                'vendor_name'    => 'Reliance Energy Desk',
                'amount'         => 4500,
                'expense_date'   => now()->toDateString(),
                'payment_method' => 'upi',
                'reference_no'   => 'UTR-EXP-101',
                'notes'          => 'Monthly backup power servicing',
            ]);
        $storeResp->assertSessionHas('flash_success');

        $expense = SchoolExpense::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('title', 'Generator Diesel & Solar AMC')
            ->firstOrFail();

        $this->actingAs($this->schoolOwner)
            ->get(route('owner.finances'))
            ->assertStatus(200)
            ->assertSee('4,500');

        $this->actingAs($this->accountant)
            ->delete(route('accountant.expenses.destroy', $expense->id))
            ->assertSessionHas('flash_success');

        $this->assertNull(SchoolExpense::withoutGlobalScopes()->find($expense->id));
    }

    public function test_accountant_can_access_student_dossier_and_cross_tenant_is_blocked(): void
    {
        $this->actingAs($this->accountant)
            ->getJson(route('accountant.student_management.dossier', ['id' => $this->studentRecord->id]))
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $otherSchool = School::create([
            'name'                => 'Other School',
            'code'                => 'OTH_' . strtoupper(Str::random(5)),
            'slug'                => 'other-' . strtolower(Str::random(5)),
            'status'              => 'active',
            'subscription_plan'   => 'growth',
            'subscription_status' => 'active',
            'subscription_ends_at' => now()->addYear(),
        ]);
        $otherStudent = User::create([
            'name'      => 'Other Student',
            'username'  => 'other_stu_' . strtolower(Str::random(5)),
            'email'     => 'other_stu_' . strtolower(Str::random(5)) . '@other.test',
            'password'  => Hash::make('Secret@123'),
            'user_type' => 'student',
            'school_id' => $otherSchool->id,
        ]);
        $otherClass = MyClass::create([
            'name'          => 'Other Grade 1',
            'class_type_id' => $this->myClass->class_type_id,
            'school_id'     => $otherSchool->id,
        ]);
        $otherSection = Section::create([
            'name'        => 'B',
            'my_class_id' => $otherClass->id,
            'active'      => 1,
            'school_id'   => $otherSchool->id,
        ]);
        $otherSr = StudentRecord::create([
            'user_id'     => $otherStudent->id,
            'my_class_id' => $otherClass->id,
            'section_id'  => $otherSection->id,
            'adm_no'      => 'OTH-' . rand(1000, 9999),
            'session'     => \App\Helpers\Qs::getCurrentSession() ?: '2026-2027',
            'school_id'   => $otherSchool->id,
        ]);

        $resp = $this->actingAs($this->accountant)
            ->getJson(route('accountant.student_management.dossier', ['id' => $otherSr->id]));
        $this->assertTrue(in_array($resp->getStatusCode(), [403, 404], true));
    }

    public function test_student_api_timetable_returns_subject_teacher_and_time_slots(): void
    {
        $subject = Subject::create([
            'name'        => 'Mathematics',
            'slug'        => 'MATH-' . rand(100, 999),
            'my_class_id' => $this->myClass->id,
            'teacher_id'  => $this->teacher->id,
            'school_id'   => $this->school->id,
        ]);
        $ttr = TimeTableRecord::create([
            'name'        => 'Regular Weekly Schedule',
            'my_class_id' => $this->myClass->id,
            'year'        => \App\Helpers\Qs::getCurrentSession() ?: '2026-2027',
            'school_id'   => $this->school->id,
        ]);
        $slot = TimeSlot::create([
            'ttr_id'         => $ttr->id,
            'timestamp_from' => '09:00',
            'timestamp_to'   => '09:45',
            'full'           => '09:00 AM - 09:45 AM',
            'time_from'      => '09:00 AM',
            'time_to'        => '09:45 AM',
            'hour_from'      => '09',
            'min_from'       => '00',
            'meridian_from'  => 'AM',
            'hour_to'        => '09',
            'min_to'         => '45',
            'meridian_to'    => 'AM',
            'school_id'      => $this->school->id,
        ]);
        TimeTable::create([
            'ttr_id'         => $ttr->id,
            'ts_id'          => $slot->id,
            'day'            => 'Monday',
            'timestamp_from' => '09:00',
            'timestamp_to'   => '09:45',
            'subject_id'     => $subject->id,
            'school_id'      => $this->school->id,
        ]);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->getJson('/api/v1/student/timetable');

        $res->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonFragment([
                'day'          => 'Monday',
                'subject_name' => 'Mathematics',
                'teacher_name' => $this->teacher->name,
                'time_range'   => '09:00 AM - 09:45 AM',
            ]);
    }

    public function test_parent_api_fees_legacy_fallback_populates_structured_instalments(): void
    {
        $payment = Payment::create([
            'title'       => 'Term 1 Legacy Fee',
            'amount'      => 6200,
            'my_class_id' => $this->myClass->id,
            'year'        => \App\Helpers\Qs::getCurrentSession() ?: '2026-2027',
            'school_id'   => $this->school->id,
        ]);
        $pr = PaymentRecord::create([
            'student_id' => $this->student->id,
            'payment_id' => $payment->id,
            'amt_paid'   => 1200,
            'balance'    => 5000,
            'paid'       => 0,
            'year'       => $payment->year,
            'ref_no'     => 'PR-LEG-' . rand(1000, 9999),
            'school_id'  => $this->school->id,
        ]);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->parent->api_token)
            ->getJson('/api/v1/parent/children/' . $this->student->id . '/fee-instalments');

        $res->assertStatus(200)
            ->assertJson([
                'ok'   => true,
                'data' => [
                    'structure_published' => false,
                ],
            ])
            ->assertJsonFragment([
                'instalment_number' => 1,
                'title'             => 'Term 1 Legacy Fee',
                'is_published'      => true,
                'payable'           => true,
                'status'            => 'partial',
                'payment_record_id' => $pr->id,
                'balance_due'       => 5000,
            ]);
    }

    public function test_librarian_overdue_fine_accrual_and_settlement(): void
    {
        $book = Book::create([
            'name'          => 'Concepts of Physics Vol 1',
            'author'        => 'H.C. Verma',
            'isbn'          => '978-8177091878',
            'accession_no'  => 'ACC-PHY-101',
            'book_type'     => 'Reference',
            'total_copies'  => 5,
            'issued_copies' => 1,
            'school_id'     => $this->school->id,
        ]);

        $tz = $this->school->timezone ?: 'Asia/Kolkata';
        $loan = BookRequest::create([
            'book_id'    => $book->id,
            'user_id'    => $this->student->id,
            'start_date' => now($tz)->subDays(20)->toDateString(),
            'end_date'   => now($tz)->subDays(5)->toDateString(),
            'returned'   => 0,
            'status'     => 'approved',
            'school_id'  => $this->school->id,
        ]);

        $this->actingAs($this->librarian)
            ->post(route('librarian.circulation.return', $loan->id))
            ->assertSessionHas('flash_success');

        $loan->refresh();
        $book->refresh();
        $this->assertEquals(1, (int) $loan->returned);
        $this->assertEquals(50.00, (float) $loan->fine_amount);
        $this->assertFalse((bool) $loan->fine_paid);
        $this->assertEquals(0, (int) $book->issued_copies);

        $this->actingAs($this->librarian)
            ->post(route('librarian.circulation.pay_fine', $loan->id))
            ->assertSessionHas('flash_success');

        $loan->refresh();
        $this->assertTrue((bool) $loan->fine_paid);
    }

    public function test_spotlight_omni_search_works_for_every_panel_role_without_missing_routes(): void
    {
        $roles = [
            $this->softwareOwner,
            $this->schoolOwner,
            $this->accountManager,
            $this->principal,
            $this->teacher,
            $this->accountant,
            $this->librarian,
            $this->student,
            $this->parent,
        ];

        foreach ($roles as $user) {
            $this->actingAs($user)
                ->getJson(route('omni_search'))
                ->assertStatus(200)
                ->assertJson(['status' => 'success']);

            $this->actingAs($user)
                ->getJson(route('omni_search', ['q' => substr($this->student->name, 0, 4)]))
                ->assertStatus(200)
                ->assertJson(['status' => 'success']);
        }
    }
}
