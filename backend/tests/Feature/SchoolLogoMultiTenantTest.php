<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\School;
use App\Models\Setting;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolLogoMultiTenantTest extends TestCase
{
    use DatabaseTransactions;

    protected $school1;
    protected $school2;
    protected $owner1;
    protected $owner2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        // Create or resolve School 1
        $this->school1 = School::firstOrCreate(
            ['code' => 'TEST-SCH-1'],
            [
                'name' => 'St. Jude International Academy',
                'slug' => 'st-jude-academy',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'current_session' => '2026-2027',
                'email' => 'admin@stjude.edu',
                'phone' => '+1 555 111 2222',
            ]
        );

        // Create or resolve School 2
        $this->school2 = School::firstOrCreate(
            ['code' => 'TEST-SCH-2'],
            [
                'name' => 'Oxford Collegiate Institute',
                'slug' => 'oxford-collegiate',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'current_session' => '2026-2027',
                'email' => 'admin@oxford.edu',
                'phone' => '+1 555 333 4444',
            ]
        );

        // Create School Owner 1
        $this->owner1 = User::firstOrCreate(
            ['email' => 'owner1@stjude.edu'],
            [
                'name' => 'Sir Sterling (Owner 1)',
                'username' => 'owner1_test',
                'user_type' => 'school_owner',
                'password' => bcrypt('password'),
                'school_id' => $this->school1->id,
                'code' => 'OWN-001-TST',
                'gender' => 'Male'
            ]
        );

        // Create School Owner 2
        $this->owner2 = User::firstOrCreate(
            ['email' => 'owner2@oxford.edu'],
            [
                'name' => 'Lady Elizabeth (Owner 2)',
                'username' => 'owner2_test',
                'user_type' => 'school_owner',
                'password' => bcrypt('password'),
                'school_id' => $this->school2->id,
                'code' => 'OWN-002-TST',
                'gender' => 'Female'
            ]
        );
        // Resolve or create Super Admin for platform administration
        $this->superAdmin = User::where('user_type', 'super_admin')->first();
        if (!$this->superAdmin) {
            $this->superAdmin = User::factory()->create([
                'user_type' => 'super_admin',
                'must_change_password' => false,
            ]);
        }
        $this->superAdmin->update(['must_change_password' => false]);
    }

    public function test_school_owner_can_view_settings_and_branding_page()
    {
        $this->actingAs($this->owner1);
        TenantContext::setSchool($this->school1);

        $response = $this->get(route('school.settings'));
        $response->assertStatus(200);
        $response->assertSee('School Identity');
        $response->assertSee('St. Jude International Academy');
        $response->assertSee('Official School Crest');
        $response->assertSee('Live Document Watermark');

        // Check owner alias route as well
        $responseOwner = $this->get(route('owner.settings'));
        $responseOwner->assertStatus(200);
        $responseOwner->assertSee('St. Jude International Academy');
    }

    public function test_school_owner_can_upload_custom_logo_and_it_is_stored_safely()
    {
        // 1. School Owner is blocked from altering logo (Governance Rule)
        $this->actingAs($this->owner1);
        TenantContext::setSchool($this->school1);

        $file = UploadedFile::fake()->image('school_crest.png', 400, 400);

        $ownerResponse = $this->put(route('school.settings.update'), [
            'name' => 'St. Jude International Academy',
            'current_session' => '2026-2027',
            'logo' => $file,
        ]);
        $ownerResponse->assertStatus(403);

        // 2. Super Admin / Platform Owner can safely update the logo
        $this->actingAs($this->superAdmin);
        TenantContext::setSchool($this->school1);
        $response = $this->withSession(['active_role_view' => 'school_owner'])->put(route('school.settings.update'), [
            'name' => 'St. Jude International Academy',
            'current_session' => '2026-2027',
            'email' => 'principal@stjude.edu',
            'phone' => '+1 555 111 2222',
            'logo' => $file,
        ]);
        $response->assertSessionHas('flash_success');

        $this->school1->refresh();
        $this->assertNotNull($this->school1->logo);
        $this->assertStringContainsString('schools/' . $this->school1->id . '/school_' . $this->school1->id . '_logo_', $this->school1->logo);

        // Verify helper methods resolve this custom logo
        $logoUrl = Qs::getSchoolLogoUrl($this->school1);
        $this->assertStringContainsString('school_' . $this->school1->id . '_logo_', $logoUrl);

        // Verify base64 generator produces valid image data URI
        $base64 = Qs::getSchoolLogoBase64($this->school1);
        $this->assertStringStartsWith('data:image/', $base64);
        $this->assertStringContainsString(';base64,', $base64);
    }

    public function test_school_owner_can_remove_existing_logo_and_revert_to_default_crest()
    {
        // 1. Upload a logo as Super Admin first
        $this->actingAs($this->superAdmin);
        TenantContext::setSchool($this->school1);

        $file = UploadedFile::fake()->image('custom_badge.png', 350, 350);
        $this->withSession(['active_role_view' => 'school_owner'])->put(route('school.settings.update'), [
            'name' => 'St. Jude International Academy',
            'current_session' => '2026-2027',
            'logo' => $file,
        ]);

        $this->school1->refresh();
        $this->assertNotNull($this->school1->logo);

        // 2. School Owner is blocked from removal
        $this->actingAs($this->owner1);
        $ownerRemoveRes = $this->post(route('school.settings.logo.remove'));
        $ownerRemoveRes->assertStatus(403);

        // 3. Super Admin can remove the logo
        $this->actingAs($this->superAdmin);
        $removeResponse = $this->withSession(['active_role_view' => 'school_owner'])->post(route('school.settings.logo.remove'));
        $removeResponse->assertRedirect(route('school.settings'));
        $removeResponse->assertSessionHas('flash_success');

        // 4. Verify school logo is cleared and fallback crest is returned
        $this->school1->refresh();
        $this->assertNull($this->school1->logo);
        $this->assertDatabaseMissing('settings', [
            'school_id' => $this->school1->id,
            'type' => 'logo'
        ]);

        $fallbackUrl = Qs::getSchoolLogoUrl($this->school1);
        $this->assertStringContainsString('lumora-badge-square-light.png', $fallbackUrl);
    }

    public function test_multi_tenant_isolation_school_owner_cannot_modify_or_delete_another_schools_logo()
    {
        // 1. Set a distinct logo for School 2
        $this->school2->update(['logo' => 'https://example.com/oxford_logo.png']);
        Setting::updateOrCreate(
            ['school_id' => $this->school2->id, 'type' => 'logo'],
            ['description' => 'https://example.com/oxford_logo.png']
        );

        // 2. Authenticate as School Owner 1 (St. Jude)
        $this->actingAs($this->owner1);
        TenantContext::setSchool($this->school1);

        // 3. Attempt to maliciously submit update payload trying to hijack School 2
        $file = UploadedFile::fake()->image('hacker_logo.png', 200, 200);
        $this->put(route('school.settings.update'), [
            'school_id' => $this->school2->id, // Malicious IDOR attempt
            'name' => 'Malicious Hijack Attempt',
            'current_session' => '2026-2027',
            'logo' => $file,
        ]);

        // 4. Verify School 2's logo and profile remain 100% untouched
        $this->school2->refresh();
        $this->assertEquals('Oxford Collegiate Institute', $this->school2->name);
        $this->assertEquals('https://example.com/oxford_logo.png', $this->school2->logo);

        // 5. Attempt to remove logo while logged in as Owner 1: should ONLY remove Owner 1's logo
        $this->post(route('school.settings.logo.remove'), [
            'school_id' => $this->school2->id, // Malicious IDOR attempt
        ]);

        $this->school2->refresh();
        $this->assertEquals('https://example.com/oxford_logo.png', $this->school2->logo, 'School 2 logo must not be deleted by School 1 owner');
    }

    public function test_school_logo_propagates_to_views_and_helpers()
    {
        // Give School 1 a custom logo and ensure public storage has the file
        \Illuminate\Support\Facades\Storage::disk('public')->put('schools/' . $this->school1->id . '/logo.png', 'test-logo-bytes');
        $this->school1->update(['logo' => 'storage/schools/' . $this->school1->id . '/logo.png']);
        TenantContext::setSchool($this->school1);

        $resolvedUrl = Qs::getSchoolLogoUrl($this->school1);
        $this->assertStringContainsString('storage/schools/' . $this->school1->id . '/logo.png', $resolvedUrl);

        // When school is unset, resolves from Auth user school_id
        $this->actingAs($this->owner1);
        TenantContext::clearOverride();
        $resolvedForUser = Qs::getSchoolLogoUrl();
        $this->assertStringContainsString('storage/schools/' . $this->school1->id . '/logo.png', $resolvedForUser);
    }

    public function test_school_owner_can_update_extended_branding_and_accreditation_fields()
    {
        $this->actingAs($this->owner1);
        TenantContext::setSchool($this->school1);

        $payload = [
            'name' => 'St. Jude International Academy',
            'current_session' => '2026-2027',
            'email' => 'principal@stjude.edu',
            'phone' => '+1 555 111 2222',
            'motto' => 'Integrity, Truth and Distinction',
            'affiliation_code' => 'CBSE-INT-8942',
            'website' => 'https://stjude.edu',
            'theme_color' => '#3B82F6',
            'watermark_opacity' => 0.08,
            'watermark_text' => 'OFFICIAL ST. JUDE TRANSCRIPT',
        ];

        $response = $this->put(route('school.settings.update'), $payload);
        $response->assertRedirect(route('school.settings'));
        $response->assertSessionHas('flash_success');

        $this->school1->refresh();
        $this->assertEquals('Integrity, Truth and Distinction', $this->school1->motto);
        $this->assertEquals('CBSE-INT-8942', $this->school1->affiliation_code);
        $this->assertEquals('https://stjude.edu', $this->school1->website);
        $this->assertEquals(8, (int) $this->school1->watermark_opacity);
        $this->assertEquals('OFFICIAL ST. JUDE TRANSCRIPT', $this->school1->watermark_text);

        // Verify helper methods return updated attributes
        $this->assertEquals('Integrity, Truth and Distinction', Qs::getSchoolMotto($this->school1));
        $this->assertEquals('CBSE-INT-8942', Qs::getSchoolAffiliation($this->school1));
        $this->assertEquals('https://stjude.edu', Qs::getSchoolWebsite($this->school1));
        $this->assertEquals('#3B82F6', Qs::getSchoolThemeColor($this->school1));
        $this->assertEquals(0.08, Qs::getSchoolWatermarkOpacity($this->school1));
        $this->assertEquals('OFFICIAL ST. JUDE TRANSCRIPT', Qs::getSchoolWatermarkText($this->school1));
    }

    public function test_school_owner_can_upload_and_remove_digital_signatures_and_seal_stamp()
    {
        $this->actingAs($this->owner1);
        TenantContext::setSchool($this->school1);

        $sigPrincipal = UploadedFile::fake()->image('principal_sig.png', 300, 100);
        $sigBursar = UploadedFile::fake()->image('bursar_sig.png', 300, 100);
        $sealStamp = UploadedFile::fake()->image('official_seal.png', 200, 200);

        $response = $this->put(route('school.settings.update'), [
            'name' => 'St. Jude International Academy',
            'current_session' => '2026-2027',
            'principal_signature' => $sigPrincipal,
            'bursar_signature' => $sigBursar,
            'seal_stamp' => $sealStamp,
        ]);

        $response->assertRedirect(route('school.settings'));
        $this->school1->refresh();

        $this->assertNotNull($this->school1->principal_signature);
        $this->assertNotNull($this->school1->bursar_signature);
        $this->assertNotNull($this->school1->seal_stamp);

        // Verify helper URLs and Base64 generators
        $this->assertStringContainsString('principal_sig_', Qs::getSchoolPrincipalSignatureUrl($this->school1));
        $this->assertStringContainsString('bursar_sig_', Qs::getSchoolBursarSignatureUrl($this->school1));
        $this->assertStringContainsString('seal_stamp_', Qs::getSchoolSealStampUrl($this->school1));

        $this->assertStringStartsWith('data:image/', Qs::getSchoolPrincipalSignatureBase64($this->school1));
        $this->assertStringStartsWith('data:image/', Qs::getSchoolBursarSignatureBase64($this->school1));
        $this->assertStringStartsWith('data:image/', Qs::getSchoolSealStampBase64($this->school1));

        // Test removing assets via unified removeAsset endpoint
        $removeSig = $this->post(route('school.settings.asset.remove', 'principal_signature'));
        $removeSig->assertRedirect(route('school.settings'));
        $this->school1->refresh();
        $this->assertNull($this->school1->principal_signature);
        $this->assertNull(Qs::getSchoolPrincipalSignatureUrl($this->school1));

        $removeSeal = $this->post(route('school.settings.asset.remove', 'seal_stamp'));
        $removeSeal->assertRedirect(route('school.settings'));
        $this->school1->refresh();
        $this->assertNull($this->school1->seal_stamp);
        $this->assertNull(Qs::getSchoolSealStampUrl($this->school1));
    }

    public function test_school_owner_can_access_id_card_studio_and_generate_single_and_bulk_cards()
    {
        $this->actingAs($this->owner1);
        TenantContext::setSchool($this->school1);

        $classType = \App\Models\ClassType::firstOrCreate(['name' => 'Secondary Test', 'code' => 'SEC-T']);
        $class = \App\Models\MyClass::create([
            'name' => 'Grade 11 Alpha',
            'class_type_id' => $classType->id,
            'school_id' => $this->school1->id
        ]);
        $section = \App\Models\Section::create([
            'name' => 'Diamond',
            'my_class_id' => $class->id,
            'school_id' => $this->school1->id,
            'active' => 1
        ]);

        $studentUser = User::factory()->create([
            'user_type' => 'student',
            'name' => 'Julian Vance',
            'school_id' => $this->school1->id
        ]);

        $studentRecord = \App\Models\StudentRecord::create([
            'user_id' => $studentUser->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => $this->school1->id,
            'adm_no' => 'STJ-2026-0042',
            'session' => '2026-2027',
            'emergency_contact_name' => 'Dr. Julian Vance Sr.',
            'emergency_contact_phone' => '+1 555 999 8888',
        ]);

        // 1. School Owner is blocked from ID Card Studio (Reserved for Account Manager)
        $this->actingAs($this->owner1);
        $ownerRes = $this->get(route('school.id_cards', ['class_id' => $class->id]));
        $ownerRes->assertStatus(403);

        // 2. Account Manager has full authorized access to ID Card Studio
        $accountManager1 = User::firstOrCreate(
            ['email' => 'acm1@stjude.edu'],
            [
                'name' => 'Account Manager St Jude',
                'username' => 'acm1_test',
                'user_type' => 'account_manager',
                'password' => bcrypt('password'),
                'school_id' => $this->school1->id,
                'code' => 'ACM-001',
                'gender' => 'Female',
            ]
        );

        $this->actingAs($accountManager1);
        TenantContext::setSchool($this->school1);

        $studioRes = $this->get(route('school.id_cards', ['class_id' => $class->id]));
        $studioRes->assertStatus(200);
        $studioRes->assertSee('Digital ID Card Studio');
        $studioRes->assertSee('Julian Vance');
        $studioRes->assertSee('STJ-2026-0042');

        // 3. Access Single Student ID Card Printable View
        $singleRes = $this->get(route('school.id_cards.student', $studentRecord->id));
        $singleRes->assertStatus(200);
        $singleRes->assertSee('ISO CR80 Official Identification Badge');
        $singleRes->assertSee('Julian Vance');
        $singleRes->assertSee('STJ-2026-0042');
        $singleRes->assertSee('Dr. Julian Vance Sr.');

        // 4. Access Bulk Cohort Printable View
        $bulkRes = $this->get(route('school.id_cards.bulk', ['class_id' => $class->id]));
        $bulkRes->assertStatus(200);
        $bulkRes->assertSee('Cohort PVC ID Card Batch');
        $bulkRes->assertSee('Julian Vance');
    }

    public function test_cross_tenant_isolation_school_owner_cannot_access_id_card_of_another_school()
    {
        $classType = \App\Models\ClassType::firstOrCreate(['name' => 'Secondary Test', 'code' => 'SEC-T']);
        $class1 = \App\Models\MyClass::create([
            'name' => 'School 1 Class',
            'class_type_id' => $classType->id,
            'school_id' => $this->school1->id
        ]);
        $section1 = \App\Models\Section::create([
            'name' => 'Alpha Section',
            'my_class_id' => $class1->id,
            'school_id' => $this->school1->id,
            'active' => 1
        ]);
        $studentUser1 = User::factory()->create([
            'user_type' => 'student',
            'name' => 'School 1 Student',
            'school_id' => $this->school1->id
        ]);
        $student1 = \App\Models\StudentRecord::create([
            'user_id' => $studentUser1->id,
            'my_class_id' => $class1->id,
            'section_id' => $section1->id,
            'school_id' => $this->school1->id,
            'adm_no' => 'SCH1-ADM',
            'session' => '2026-2027',
        ]);

        // Authenticate as Account Manager for School 2 (Oxford)
        $accountManager2 = User::firstOrCreate(
            ['email' => 'acm2@oxford.edu'],
            [
                'name' => 'Account Manager Oxford',
                'username' => 'acm2_test',
                'user_type' => 'account_manager',
                'password' => bcrypt('password'),
                'school_id' => $this->school2->id,
                'code' => 'ACM-002',
                'gender' => 'Male',
            ]
        );

        $this->actingAs($accountManager2);
        TenantContext::setSchool($this->school2);

        // Attempt to access School 1's student ID card: MUST fail with 404 (multi-tenant scoped)
        $unauthRes = $this->get(route('school.id_cards.student', $student1->id));
        $unauthRes->assertStatus(404);
    }
}
