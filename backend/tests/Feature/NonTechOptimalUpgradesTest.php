<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NonTechOptimalUpgradesTest extends TestCase
{
    use DatabaseTransactions;

    protected $parent;
    protected $student;
    protected $teacher;
    protected $accountant;
    protected $schoolOwner;
    protected $librarian;
    protected $accountManager;
    protected $myClass;
    protected $section;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->myClass = MyClass::first() ?? MyClass::create(['name' => 'Grade 6', 'class_type_id' => 1]);
        $this->section = Section::first() ?? Section::create(['name' => 'A', 'my_class_id' => $this->myClass->id]);

        $this->parent = User::where('user_type', 'parent')->first() ?? User::factory()->create([
            'user_type' => 'parent',
            'must_change_password' => false,
        ]);
        $this->parent->must_change_password = false;
        $this->parent->save();

        $this->student = User::where('user_type', 'student')->first() ?? User::factory()->create([
            'user_type' => 'student',
            'must_change_password' => false,
        ]);
        $this->student->must_change_password = false;
        $this->student->save();

        $this->studentRecord = StudentRecord::where('user_id', $this->student->id)->first() ?? StudentRecord::create([
            'user_id' => $this->student->id,
            'my_class_id' => $this->myClass->id,
            'section_id' => $this->section->id,
            'my_parent_id' => $this->parent->id,
            'adm_no' => 'UPGRADE/TEST/001',
            'session' => Qs::getCurrentSession(),
        ]);
        $this->studentRecord->my_parent_id = $this->parent->id;
        $this->studentRecord->save();

        $this->teacher = User::where('user_type', 'teacher')->first() ?? User::factory()->create([
            'user_type' => 'teacher',
            'must_change_password' => false,
        ]);
        $this->teacher->must_change_password = false;
        $this->teacher->save();

        $this->accountant = User::where('user_type', 'accountant')->first() ?? User::factory()->create([
            'user_type' => 'accountant',
            'must_change_password' => false,
        ]);
        $this->accountant->must_change_password = false;
        $this->accountant->save();

        $this->schoolOwner = User::where('user_type', 'school_owner')->first() ?? User::factory()->create([
            'user_type' => 'school_owner',
            'must_change_password' => false,
        ]);
        $this->schoolOwner->must_change_password = false;
        $this->schoolOwner->save();

        $this->librarian = User::where('user_type', 'librarian')->first() ?? User::factory()->create([
            'user_type' => 'librarian',
            'must_change_password' => false,
        ]);
        $this->librarian->must_change_password = false;
        $this->librarian->save();

        $this->accountManager = User::where('user_type', 'account_manager')->first() ?? User::factory()->create([
            'user_type' => 'account_manager',
            'must_change_password' => false,
        ]);
        $this->accountManager->must_change_password = false;
        $this->accountManager->save();
    }

    /**
     * Test 1: Parent Portal - Quick Absence Note & Sick Report Modal
     */
    public function testParentPortalQuickSickNoteAndDashboardAction()
    {
        $this->actingAs($this->parent);

        $resp = $this->get(route('dashboard'));
        $resp->assertStatus(200);
        $resp->assertSee('quickSickNoteModal');
        $resp->assertSee('Report Sick / Absence Note');

        // Submit quick sick note directly
        $postResp = $this->post(route('parent.attendance.excuse'), [
            'student_id' => $this->student->id,
            'excuse_date' => date('Y-m-d'),
            'reason' => 'Medical Illness / Fever',
            'remarks' => 'Scholar is resting at home with fever under parent care.',
        ]);

        $postResp->assertSessionHas('flash_success');
    }

    /**
     * Test 2: Teacher Portal - Gradebook with Rapid Keypad & Boundary Validation
     */
    public function testTeacherGradebookRapidKeyboardNavigation()
    {
        $this->actingAs($this->teacher);

        $resp = $this->get(route('teacher.gradebook'));
        $resp->assertStatus(200);
        $resp->assertSee('calcRow');
        $resp->assertSee('Rapid Keyboard Navigation');
        $resp->assertSee('ArrowDown');
    }

    /**
     * Test 3: Accountant Desk - Supermarket-Style Cashier Quick Cash Pills
     */
    public function testAccountantCashierQuickCashPillsAndSearch()
    {
        $this->actingAs($this->accountant);

        $resp = $this->get(route('accountant.dashboard'));
        $resp->assertStatus(200);
        $resp->assertSee('cashier_amt_paid');
        $resp->assertSee('Quick Cash');
        $resp->assertSee('$50');
        $resp->assertSee('$100');
        $resp->assertSee('$250');
        $resp->assertSee('$500');
        $resp->assertSee('Full Due');
    }

    /**
     * Test 4: School Owner Desk - 1-Click Fast Chancellor Decree Templates
     */
    public function testSchoolOwnerFastDecreeTemplates()
    {
        $this->actingAs($this->schoolOwner);

        $resp = $this->get(route('owner.dashboard'));
        $resp->assertStatus(200);
        $resp->assertSee('setDecreeTemplate');
        $resp->assertSee('Fast Templates:');
        $resp->assertSee('Weather Closure');
        $resp->assertSee('Fee Clearance Notice');
        $resp->assertSee('Parent-Teacher Meeting');
        $resp->assertSee('Annual Sports Day');
    }

    /**
     * Test 5: Librarian Desk - Scan-and-Go Barcode Filtering
     */
    public function testLibrarianScanAndGoBarcodeFiltering()
    {
        $this->actingAs($this->librarian);

        $resp = $this->get(route('librarian.circulation'));
        $resp->assertStatus(200);
        $resp->assertSee('fast_book_filter');
        $resp->assertSee('fast_student_filter');
        $resp->assertSee('filterSelectOptions');
    }

    /**
     * Test 6: Account Manager Desk - 1-Click WhatsApp Credentials Dispatch
     */
    public function testAccountManagerWhatsAppCredentialsDispatch()
    {
        $this->actingAs($this->accountManager);

        $resp = $this->get(route('account_manager.credentials'));
        $resp->assertStatus(200);
        $resp->assertSee('shareCredentialsViaWhatsApp');
        $resp->assertSee('WhatsApp');
    }
}
