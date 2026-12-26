<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Promotion;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PdfDocumentGenerationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $owner;
    protected User $accountManager;
    protected User $principal;
    protected User $teacher;
    protected User $accountant;
    protected User $parent;
    protected User $student;
    protected MyClass $myClass;
    protected Section $section;
    protected StudentRecord $sr;
    protected PaymentRecord $pr;
    protected Receipt $receipt;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');

        $this->school = School::create([
            'name'                 => 'Vidya Niketan Academy',
            'code'                 => 'VNA_' . strtoupper(Str::random(5)),
            'slug'                 => 'vidya-' . strtolower(Str::random(5)),
            'status'               => 'active',
            'subscription_plan'    => 'enterprise',
            'subscription_status'  => 'active',
            'subscription_ends_at' => now()->addYear(),
            'address'              => '14 MG Road, Bengaluru, Karnataka',
            'phone'                => '+91 80 4123 9900',
            'email'                => 'office@vidyaniketan.edu.in',
            'principal_name'       => 'Smt. Kavita Rao',
            'bank_name'            => 'State Bank of India',
            'bank_account_number'  => '30192837465',
            'bank_ifsc_code'       => 'SBIN0004321',
            'bank_account_name'    => 'Vidya Niketan Educational Trust',
        ]);

        TenantContext::setSchool($this->school);

        $mk = function (string $role, ?int $schoolId) {
            return User::create([
                'name'      => ucfirst(str_replace('_', ' ', $role)) . ' Person',
                'username'  => $role . '_' . strtolower(Str::random(6)),
                'email'     => $role . '_' . strtolower(Str::random(6)) . '@vna.test',
                'password'  => Hash::make('Secret@123'),
                'user_type' => $role,
                'school_id' => $schoolId,
                'code'      => strtoupper(substr($role, 0, 3)) . rand(100, 999),
                'phone'     => '98111' . rand(10000, 99999),
            ]);
        };

        $this->owner          = $mk('school_owner', $this->school->id);
        $this->accountManager = $mk('account_manager', $this->school->id);
        $this->principal      = $mk('principal', $this->school->id);
        $this->teacher        = $mk('teacher', $this->school->id);
        $this->accountant     = $mk('accountant', $this->school->id);
        $this->parent         = $mk('parent', $this->school->id);
        $this->student        = $mk('student', $this->school->id);

        $ct = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->myClass = MyClass::create([
            'name'          => 'Class 9',
            'class_type_id' => $ct->id,
            'school_id'     => $this->school->id,
        ]);
        $this->section = Section::create([
            'name'        => 'A',
            'my_class_id' => $this->myClass->id,
            'teacher_id'  => $this->teacher->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);
        $this->sr = StudentRecord::create([
            'user_id'      => $this->student->id,
            'my_parent_id' => $this->parent->id,
            'my_class_id'  => $this->myClass->id,
            'section_id'   => $this->section->id,
            'adm_no'       => 'VNA-2026-' . rand(100, 999),
            'session'      => Qs::getCurrentSession() ?: '2026-2027',
            'school_id'    => $this->school->id,
            'roll_number'  => 12,
        ]);

        $payment = Payment::create([
            'title'       => 'Term 1 Tuition Fee',
            'amount'      => 15000,
            'my_class_id' => $this->myClass->id,
            'year'        => $this->sr->session,
            'school_id'   => $this->school->id,
            'fee_head'    => 'tuition',
        ]);
        $this->pr = PaymentRecord::create([
            'student_id' => $this->student->id,
            'payment_id' => $payment->id,
            'amt_paid'   => 15000,
            'balance'    => 0,
            'paid'       => 1,
            'year'       => $this->sr->session,
            'ref_no'     => 'PR-VNA-' . rand(1000, 9999),
            'school_id'  => $this->school->id,
        ]);
        $this->receipt = Receipt::create([
            'pr_id'                 => $this->pr->id,
            'receipt_no'            => 'VNA-REC-' . rand(1000, 9999),
            'amt_paid'              => 15000,
            'balance'               => 0,
            'year'                  => $this->sr->session,
            'status'                => 'verified',
            'payment_method'        => 'upi',
            'transaction_reference' => 'UTR-VNA-' . rand(10000, 99999),
            'school_id'             => $this->school->id,
            'verified_by'           => $this->accountant->id,
            'verified_at'           => now(),
        ]);
    }

    protected function assertValidPdfResponse($response): void
    {
        $response->assertStatus(200);
        $contentType = strtolower((string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('application/pdf', $contentType);

        $bytes = $response->getContent();
        $this->assertNotEmpty($bytes);
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertGreaterThan(1500, strlen($bytes));
    }

    public function test_marksheet_pdfs_and_receipt_pdfs_render_clean_document_without_screen_toolbars(): void
    {
        // Student marksheet PDF + clean HTML payload check (isPdf=true hides screen chrome & fake personas)
        $this->actingAs($this->student);
        $this->assertValidPdfResponse($this->get(route('student.grades.pdf')));

        $this->actingAs($this->parent);
        $this->assertValidPdfResponse($this->get(route('parent.grades.pdf', ['child' => $this->sr->id])));

        $docData = \App\Services\StudentMarksheetDataService::compileDocumentData($this->student, $this->sr, $this->school, 'annual');
        $docData['isPdf'] = true;
        $renderedMarksheet = view('pages.common.official_marksheet_document', $docData)->render();
        $this->assertStringContainsString('VIDYA NIKETAN ACADEMY', $renderedMarksheet);
        $this->assertStringNotContainsString('no-print-toolbar', $renderedMarksheet);
        $this->assertStringNotContainsString('Download Official PDF', $renderedMarksheet);
        $this->assertStringNotContainsString('Dr. Arthur Vance', $renderedMarksheet);
        $this->assertStringNotContainsString('Mrs. Abigail Vance', $renderedMarksheet);

        // Receipt PDF + Receipt Voucher PDF
        $this->actingAs($this->accountant);
        $this->assertValidPdfResponse($this->get(route('payments.pdf_receipts', Qs::hash($this->pr->id))));
        $this->assertValidPdfResponse($this->get(route('accountant.receipt_voucher.pdf', $this->receipt->id)));

        $renderedVoucher = view('pages.accountant.receipt_voucher', [
            'receipt' => $this->receipt->fresh(['pr.student.student_record.my_class', 'pr.student.student_record.section', 'pr.payment', 'verifier']),
            'isPdf'   => true,
        ])->render();
        $this->assertStringContainsString('VIDYA NIKETAN ACADEMY', $renderedVoucher);
        $this->assertStringContainsString($this->receipt->receipt_no, $renderedVoucher);
        $this->assertStringNotContainsString('window.print', $renderedVoucher);
        $this->assertStringNotContainsString('Plot 10, Knowledge Park', $renderedVoucher);
    }

    public function test_all_remaining_document_endpoints_generate_real_binary_pdfs(): void
    {
        // Fee Challan PDF
        $this->actingAs($this->accountant);
        $this->assertValidPdfResponse($this->get(route('fees.challan.pdf', [$this->sr->id, 1])));

        $promo = Promotion::create([
            'school_id'             => $this->school->id,
            'student_id'            => $this->student->id,
            'from_class'            => $this->myClass->id,
            'from_section'          => $this->section->id,
            'to_class'              => $this->myClass->id,
            'to_section'            => $this->section->id,
            'grad'                  => false,
            'from_session'          => $this->school->current_session ?: date('Y') . '-' . (date('Y') + 1),
            'to_session'            => (date('Y') + 1) . '-' . (date('Y') + 2),
            'status'                => 'P',
            'promotion_type'        => 'merit',
            'authorized_by'         => $this->principal->id,
            'promotion_code'        => 'PROM-' . strtoupper(Str::random(6)),
            'certificate_issued_at' => now(),
        ]);

        // Admit Card, Report Card, Pickup Pass, Promotion Certificate PDFs (Student & Parent)
        $this->actingAs($this->student);
        $this->assertValidPdfResponse($this->get(route('student.admit_card.pdf')));
        $this->assertValidPdfResponse($this->get(route('student.report_card.pdf')));
        $this->assertValidPdfResponse($this->get(route('student.promotion_certificate.pdf')));

        $this->actingAs($this->parent);
        $this->assertValidPdfResponse($this->get(route('parent.admit_card.pdf', $this->sr->id)));
        $this->assertValidPdfResponse($this->get(route('parent.report_card.pdf', $this->sr->id)));
        $this->assertValidPdfResponse($this->get(route('parent.pickup_pass.pdf', $this->sr->id)));
        $this->assertValidPdfResponse($this->get(route('parent.promotion_certificate.pdf', $this->sr->id)));

        // Principal PDFs (Transfer Certificate, Report Card, Bulk Class Report Cards, Transcript, Promotion Certificate)
        $cert = StudentTransferCertificate::create([
            'school_id'          => $this->school->id,
            'student_id'         => $this->sr->id,
            'certificate_no'     => 'TC-' . rand(1000, 9999),
            'certificate_type'   => 'transfer_certificate',
            'conduct_rating'     => 'exemplary',
            'reason_for_leaving' => 'Relocation',
            'issued_date'        => now()->toDateString(),
            'issued_by'          => $this->principal->id,
            'verification_code'  => 'VER-' . strtoupper(Str::random(6)),
        ]);

        $this->actingAs($this->principal);
        $this->assertValidPdfResponse($this->get(route('principal.certificates.pdf', $cert->verification_code)));
        $this->assertValidPdfResponse($this->get(route('principal.report_cards.pdf', $this->sr->id)));
        $this->assertValidPdfResponse($this->get(route('principal.report_cards.bulk_pdf', ['class_id' => $this->myClass->id, 'download' => 'pdf'])));
        $this->assertValidPdfResponse($this->get(route('principal.transcripts.student.pdf', $this->sr->id)));
        $this->assertValidPdfResponse($this->get(route('principal.certificates.promotion.pdf', $this->student->id)));
        $this->assertValidPdfResponse($this->get(route('promotions.verify_public.pdf', $promo->promotion_code)));

        // Teacher Bulk Marksheets PDF
        $this->actingAs($this->teacher);
        $this->assertValidPdfResponse($this->get(route('teacher.classes.bulk_marksheets_pdf')));

        // School Owner Board Dossier PDF
        $this->actingAs($this->owner);
        $this->assertValidPdfResponse($this->get(route('owner.export_dossier.pdf')));

        // Account Manager CR80 ID Cards Single & Bulk PDF
        $this->actingAs($this->accountManager);
        $this->assertValidPdfResponse($this->get(route('account_manager.id_cards.student.pdf', $this->sr->id)));
        $this->assertValidPdfResponse($this->get(route('account_manager.id_cards.bulk.pdf', ['class_id' => $this->myClass->id])));
    }
}
