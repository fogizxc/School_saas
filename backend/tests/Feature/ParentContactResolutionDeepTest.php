<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\StudentRecord;
use App\Services\Fees\ParentContactResolutionService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParentContactResolutionDeepTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected ParentContactResolutionService $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'Contact Test Academy',
            'slug' => 'contact-acad-' . Str::random(6),
            'code' => 'CTA-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);

        TenantContext::setSchool($this->school);
        $this->resolver = new ParentContactResolutionService();
    }

    protected function makeStudentRecord(array $attributes = [], array $parentAttributes = []): StudentRecord
    {
        $parent = null;
        if (!empty($parentAttributes)) {
            $parent = User::create(array_merge([
                'name' => 'Parent Name',
                'email' => 'parent_' . Str::random(6) . '@school.com',
                'password' => bcrypt('Password123!'),
                'user_type' => 'parent',
                'school_id' => $this->school->id,
                'code' => 'PRT-' . Str::random(6),
            ], $parentAttributes));
        }

        $studentUser = User::create([
            'name' => 'Student Name',
            'email' => 'student_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'code' => 'STU-' . Str::random(6),
        ]);

        return StudentRecord::create(array_merge([
            'school_id' => $this->school->id,
            'user_id' => $studentUser->id,
            'my_class_id' => 1,
            'section_id' => 1,
            'adm_no' => 'ADM-' . Str::random(5),
            'session' => '2026-2027',
            'my_parent_id' => $parent?->id,
            'grad' => 0,
        ], $attributes));
    }

    public function test_priority1_father_valid_number_resolved()
    {
        $sr = $this->makeStudentRecord([
            'father_name' => 'Ramesh Kumar',
            'father_phone' => '9876543210',
            'mother_name' => 'Sunita Kumar',
            'mother_phone' => '9876543211',
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('valid', $res['status']);
        $this->assertEquals('father', $res['routed_to']);
        $this->assertEquals('Ramesh Kumar', $res['recipient_name']);
        $this->assertEquals('+919876543210', $res['phone']);
        $this->assertNull($res['exception_reason']);
    }

    public function test_formatting_variants_normalized_to_e164()
    {
        // 1. With spaces and hyphens
        $sr1 = $this->makeStudentRecord(['father_phone' => '+91 98765-43210']);
        $res1 = $this->resolver->resolveContact($sr1);
        $this->assertEquals('+919876543210', $res1['phone']);

        // 2. Leading zero 11-digit
        $sr2 = $this->makeStudentRecord(['father_phone' => '09876543210']);
        $res2 = $this->resolver->resolveContact($sr2);
        $this->assertEquals('+919876543210', $res2['phone']);

        // 3. 12-digit with 91 prefix
        $sr3 = $this->makeStudentRecord(['father_phone' => '919876543210']);
        $res3 = $this->resolver->resolveContact($sr3);
        $this->assertEquals('+919876543210', $res3['phone']);
    }

    public function test_fallback_to_mother_when_father_phone_is_dummy_or_invalid()
    {
        // Father has dummy repeated digits (e.g. 0000000000 or 1111111111)
        $sr = $this->makeStudentRecord([
            'father_name' => 'Dummy Father',
            'father_phone' => '0000000000',
            'mother_name' => 'Pooja Sharma',
            'mother_phone' => '9812345678',
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('valid', $res['status']);
        $this->assertEquals('mother', $res['routed_to']);
        $this->assertEquals('Pooja Sharma', $res['recipient_name']);
        $this->assertEquals('+919812345678', $res['phone']);
    }

    public function test_fallback_to_mother_when_father_phone_starts_with_invalid_telecom_prefix()
    {
        // Father has landline-like number starting with 011
        $sr = $this->makeStudentRecord([
            'father_name' => 'Landline Father',
            'father_phone' => '0112345678',
            'mother_name' => 'Ananya Verma',
            'mother_phone' => '8765432109',
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('valid', $res['status']);
        $this->assertEquals('mother', $res['routed_to']);
        $this->assertEquals('Ananya Verma', $res['recipient_name']);
        $this->assertEquals('+918765432109', $res['phone']);
    }

    public function test_fallback_to_guardian2_when_relation_is_mother()
    {
        $sr = $this->makeStudentRecord([
            'father_phone' => null,
            'mother_phone' => null,
            'guardian2_name' => 'Kavita Devi',
            'guardian2_relation' => 'Mother',
            'guardian2_phone' => '7890123456',
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('valid', $res['status']);
        $this->assertEquals('mother', $res['routed_to']);
        $this->assertEquals('Kavita Devi', $res['recipient_name']);
        $this->assertEquals('+917890123456', $res['phone']);
    }

    public function test_opt_out_at_student_record_level()
    {
        $sr = $this->makeStudentRecord([
            'father_phone' => '9876543210',
            'mother_phone' => '9876543211',
            'whatsapp_opt_out' => true,
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('opted_out', $res['status']);
        $this->assertEquals('none', $res['routed_to']);
        $this->assertNull($res['phone']);
        $this->assertStringContainsString('opted out', $res['exception_reason']);
    }

    public function test_opt_out_at_parent_account_level()
    {
        $sr = $this->makeStudentRecord([
            'father_phone' => '9876543210',
        ], [
            'whatsapp_opt_out' => true,
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('opted_out', $res['status']);
        $this->assertEquals('none', $res['routed_to']);
        $this->assertNull($res['phone']);
    }

    public function test_international_phone_number_e164_support()
    {
        // US number (+1 415 555 2671)
        $srUS = $this->makeStudentRecord([
            'father_name' => 'John Doe',
            'father_phone' => '+1 (415) 555-2671',
        ]);

        $resUS = $this->resolver->resolveContact($srUS);
        $this->assertEquals('valid', $resUS['status']);
        $this->assertEquals('+14155552671', $resUS['phone']);

        // UK number (+44 7911 123456)
        $srUK = $this->makeStudentRecord([
            'father_name' => 'William Smith',
            'father_phone' => '+44 7911 123456',
        ]);

        $resUK = $this->resolver->resolveContact($srUK);
        $this->assertEquals('valid', $resUK['status']);
        $this->assertEquals('+447911123456', $resUK['phone']);
    }

    public function test_missing_parent_contact_exception()
    {
        $sr = $this->makeStudentRecord([
            'father_phone' => null,
            'mother_phone' => '',
            'guardian2_phone' => null,
        ]);

        $res = $this->resolver->resolveContact($sr);

        $this->assertEquals('missing', $res['status']);
        $this->assertEquals('none', $res['routed_to']);
        $this->assertNull($res['phone']);
        $this->assertStringContainsString('Neither Father nor Mother', $res['exception_reason']);
    }

    public function test_invalid_unassigned_country_code_rejected()
    {
        // Country code +999 is unassigned in ITU-T E.164
        $sr = $this->makeStudentRecord(['father_phone' => '+999 123456789']);
        $res = $this->resolver->resolveContact($sr);
        $this->assertEquals('missing', $res['status']);
        $this->assertNull($res['phone']);

        // Country code +000
        $sr2 = $this->makeStudentRecord(['father_phone' => '+000 987654321']);
        $res2 = $this->resolver->resolveContact($sr2);
        $this->assertEquals('missing', $res2['status']);
    }

    public function test_impossible_number_lengths_rejected()
    {
        // Too short (India must be 10 national digits)
        $srShort = $this->makeStudentRecord(['father_phone' => '+91 98765']);
        $resShort = $this->resolver->resolveContact($srShort);
        $this->assertEquals('missing', $resShort['status']);

        // Too long (exceeds E.164 15-digit limit)
        $srLong = $this->makeStudentRecord(['father_phone' => '+91 9876543210123456']);
        $resLong = $this->resolver->resolveContact($srLong);
        $this->assertEquals('missing', $resLong['status']);
    }

    public function test_missing_country_context_rejected()
    {
        // 5-digit local number without '+' or valid 10-digit national plan
        $sr = $this->makeStudentRecord(['father_phone' => '54321']);
        $res = $this->resolver->resolveContact($sr);
        $this->assertEquals('missing', $res['status']);

        // 10 digits starting with invalid Indian trunk (e.g. 1234567890)
        $srInvalidTrunk = $this->makeStudentRecord(['father_phone' => '1234567890']);
        $resInvalidTrunk = $this->resolver->resolveContact($srInvalidTrunk);
        $this->assertEquals('missing', $resInvalidTrunk['status']);
    }

    public function test_shared_contact_between_parents_flagged()
    {
        // Father and Mother have identical registered phone numbers
        $sr = $this->makeStudentRecord([
            'father_name' => 'Amitabh Patel',
            'father_phone' => '9876543210',
            'mother_name' => 'Jaya Patel',
            'mother_phone' => '9876543210',
        ]);

        $res = $this->resolver->resolveContact($sr);
        $this->assertEquals('valid', $res['status']);
        $this->assertEquals('father', $res['routed_to']);
        $this->assertTrue($res['shared_contact']);
        $this->assertEquals('+919876543210', $res['phone']);
    }

    public function test_nanp_us_area_code_validation()
    {
        // Invalid US area code starting with 0 or 1 (e.g. +1 012 345 6789)
        $srInvalidArea = $this->makeStudentRecord(['father_phone' => '+1 012 345 6789']);
        $resInvalid = $this->resolver->resolveContact($srInvalidArea);
        $this->assertEquals('missing', $resInvalid['status']);

        // Valid US mobile/landline (+1 415 555 0199)
        $srValid = $this->makeStudentRecord(['father_phone' => '+1 415 555 0199']);
        $resValid = $this->resolver->resolveContact($srValid);
        $this->assertEquals('valid', $resValid['status']);
        $this->assertEquals('+14155550199', $resValid['phone']);
    }
}
