<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class EnterpriseScalabilityUpgradesTest extends TestCase
{
    use DatabaseTransactions;

    protected $parent;
    protected $student;
    protected $principal;
    protected $myClass;
    protected $section;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $school = \App\Models\School::first() ?? \App\Models\School::create([
            'name' => 'Lumora Test School',
            'code' => 'LUMTEST',
            'email' => 'test@lumora.edu'
        ]);

        $this->myClass = MyClass::first() ?? MyClass::create(['name' => 'Grade 10', 'class_type_id' => 1]);
        $this->myClass->school_id = $school->id;
        $this->myClass->save();

        $this->section = Section::first() ?? Section::create(['name' => 'A', 'my_class_id' => $this->myClass->id]);

        $this->parent = User::where('user_type', 'parent')->first() ?? User::factory()->create([
            'user_type' => 'parent',
            'must_change_password' => false,
            'phone' => '+919876543210',
        ]);
        $this->parent->must_change_password = false;
        $this->parent->phone = '+919876543210';
        $this->parent->school_id = $school->id;
        $this->parent->save();

        $this->student = User::where('user_type', 'student')->first() ?? User::factory()->create([
            'user_type' => 'student',
            'must_change_password' => false,
        ]);
        $this->student->must_change_password = false;
        $this->student->school_id = $school->id;
        $this->student->save();

        $this->studentRecord = StudentRecord::where('user_id', $this->student->id)->first() ?? StudentRecord::create([
            'user_id' => $this->student->id,
            'my_class_id' => $this->myClass->id,
            'section_id' => $this->section->id,
            'my_parent_id' => $this->parent->id,
            'adm_no' => 'UPGRADE/SCALE/001',
            'session' => Qs::getCurrentSession(),
        ]);
        $this->studentRecord->my_parent_id = $this->parent->id;
        $this->studentRecord->school_id = $school->id;
        $this->studentRecord->my_class_id = $this->myClass->id;
        $this->studentRecord->save();

        $this->principal = User::where('user_type', 'principal')->first() ?? User::factory()->create([
            'user_type' => 'principal',
            'must_change_password' => false,
        ]);
        $this->principal->must_change_password = false;
        $this->principal->school_id = $school->id;
        $this->principal->save();
    }

    /**
     * Test 1: Upgrade 1 — Instant Dynamic BharatQR / UPI QR Widget on Parent Fee Screen
     */
    public function testParentFeeInstantUpiQrPaymentWidget()
    {
        $this->actingAs($this->parent);

        $resp = $this->get(route('parent.fees'));
        $resp->assertStatus(200);
        $resp->assertSee('instantUpiQrModal');
        $resp->assertSee('Instant UPI / BharatQR');
        $resp->assertSee('fees@lumoraschools.edu');
        $resp->assertSee('upi://pay');
        $resp->assertSee('Verify Payment');
    }

    /**
     * Test 2: Upgrade 2 — Automated Background Cron Daemons
     */
    public function testAutomatedBackgroundCronDaemons()
    {
        // 1. Morning Absence Alerts Artisan Command
        $exitCodeAbsence = Artisan::call('attendance:morning-absence-alerts');
        $this->assertEquals(0, $exitCodeAbsence);

        // 2. Monthly Fee Dunning Worker Artisan Command
        $exitCodeDunning = Artisan::call('fees:monthly-dunning');
        $this->assertEquals(0, $exitCodeDunning);
    }

    /**
     * Test 3: Upgrade 3 — Progressive Web App (PWA) Manifest and Assets
     */
    public function testProgressiveWebAppManifestAndServiceWorker()
    {
        // Verify manifest.json is served with 200 OK
        $manifestResp = $this->get('/manifest.json');
        $manifestResp->assertStatus(200);
        $manifestResp->assertJsonFragment(['short_name' => 'LUMORA SMS']);

        // Verify sw.js is served with 200 OK
        $swResp = $this->get('/sw.js');
        $swResp->assertStatus(200);
        $swResp->assertSee('lumora-pwa-cache-v1');
    }

    /**
     * Test 4: Upgrade 4 — Omnipresent Global Spotlight Search (Ctrl+K)
     */
    public function testOmnipresentGlobalSpotlightSearchEndpoint()
    {
        $this->actingAs($this->parent);

        // 1. Default Quick Navigation Suggestions
        $respDefault = $this->get(route('omni_search'));
        $respDefault->assertStatus(200);
        $respDefault->assertJsonStructure(['status', 'query', 'count', 'results']);
        $respDefault->assertJsonFragment(['category' => 'Navigation']);

        // 2. Search by Scholar Name or Admission Number
        $respQuery = $this->get(route('omni_search', ['q' => substr($this->student->name, 0, 4)]));
        $respQuery->assertStatus(200);
        $respQuery->assertJsonStructure(['results']);
    }

    /**
     * Test 5: Upgrade 5 — 1-Click Class-Wide Bulk PDF Report Cards Export
     */
    public function testClassWideBulkPdfReportCardsExport()
    {
        $this->actingAs($this->principal);

        // Verify index page has the bulk print button
        $respIndex = $this->get(route('principal.report_cards'));
        $respIndex->assertStatus(200);
        $respIndex->assertSee('1-Click Print Entire Class (PDF)');

        // Verify bulk PDF view renders all student report cards
        $respBulk = $this->get(route('principal.report_cards.bulk_pdf', ['class_id' => $this->myClass->id]));
        $respBulk->assertStatus(200);
        $respBulk->assertSee('Bulk Class Report Cards');
        $respBulk->assertSee('Print / Save Batch as PDF');
        $respBulk->assertSee('LUMORA ACADEMY');
    }
}
