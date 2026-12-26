<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FeeAuditLog;
use App\Models\FeeComponent;
use App\Models\ClassFeeStructure;
use App\Models\MyClass;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\SubscriptionInvoice;
use App\Models\OfflineFeeCommission;
use App\Services\Fees\FeeCalculationEngineService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use App\User;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SchoolOwnerApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'school_owner']);
    }

    protected function getAuthorizedSchool(Request $request): School
    {
        $user = $request->user();
        if (!$user || !$user->school_id) {
            abort(response()->json(['ok' => false, 'message' => 'User does not belong to any registered institution.'], 403));
        }
        return School::findOrFail($user->school_id);
    }

    /**
     * GET /api/v1/school-owner/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $schoolId = $school->id;

        $studentCount = StudentRecord::where('school_id', $schoolId)->count();
        $teacherCount = User::where('school_id', $schoolId)->where('user_type', 'teacher')->count();
        $classCount   = MyClass::where('school_id', $schoolId)->count();
        $totalRevenue = PaymentRecord::where('paid', 1)->sum('amt_paid');

        return response()->json([
            'ok'   => true,
            'data' => [
                'school' => [
                    'id'                     => $school->id,
                    'name'                   => $school->name,
                    'code'                   => $school->code,
                    'subscription_status'    => $school->subscription_status,
                    'subscription_expires_at'=> $school->subscription_expires_at,
                    'payout_enabled'         => (bool) $school->payment_payout_enabled,
                    'razorpay_account_id'    => $school->razorpay_account_id,
                ],
                'stats' => [
                    'students'      => $studentCount,
                    'teachers'      => $teacherCount,
                    'classes'       => $classCount,
                    'total_revenue' => $totalRevenue,
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/school-owner/payment-settings
     */
    public function paymentSettings(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        return response()->json([
            'ok'   => true,
            'data' => [
                'school_id'              => $school->id,
                'bank_name'              => $school->bank_name,
                'bank_account_name'      => $school->bank_account_name,
                'bank_account_number'    => $school->bank_account_number ? ('****' . substr($school->bank_account_number, -4)) : null,
                'bank_ifsc_code'         => $school->bank_ifsc_code,
                'razorpay_account_id'    => $school->razorpay_account_id,
                'payment_payout_enabled' => (bool) $school->payment_payout_enabled,
                'settlement_split'       => '99% direct to school account, 1% platform fee (gateway fee deducted from school settlement)',
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/payment-settings
     */
    public function updatePaymentSettings(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'bank_name'           => 'required|string|max:100',
            'bank_account_number' => ['required', 'string', 'min:6', 'max:35', 'regex:/^([0-9A-Za-z\-]+|\*{4}[0-9A-Za-z]{1,4})$/'],
            'bank_ifsc_code'      => ['required', 'string', 'max:30', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_account_name'   => 'required|string|max:150',
            'razorpay_account_id' => ['nullable', 'string', 'max:100', 'regex:/^acc_[A-Za-z0-9_]+$/'],
        ], [
            'bank_ifsc_code.regex' => 'Please enter a valid 11-character Indian IFSC code (e.g. HDFC0001234, SBIN0001234).',
            'razorpay_account_id.regex' => 'The Razorpay Linked Account ID must begin with "acc_" followed by alphanumeric characters.',
        ])) {
            return $invalid;
        }

        $submittedAccountNumber = trim((string) $request->bank_account_number);
        if (str_starts_with($submittedAccountNumber, '****')) {
            $existingAccountNumber = trim((string) ($school->bank_account_number ?? ''));
            if ($existingAccountNumber === '' || substr($existingAccountNumber, -4) !== substr($submittedAccountNumber, 4)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Please enter the complete unmasked bank account number.',
                ], 422);
            }
            $effectiveAccountNumber = $existingAccountNumber;
        } else {
            $effectiveAccountNumber = $submittedAccountNumber;
        }

        $submittedAccountId = trim((string) ($request->razorpay_account_id ?? ''));
        $existingAccountId = $submittedAccountId !== '' ? $submittedAccountId : ($school->razorpay_account_id ?: null);

        $provisionPayload = $request->all();
        $provisionPayload['bank_account_number'] = $effectiveAccountNumber;

        try {
            $provision = GatewayPaymentService::provisionOrUpdateSchoolLinkedAccount(
                $school,
                $provisionPayload,
                $request->user(),
                $existingAccountId
            );
        } catch (DomainException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $settings = $school->settings ?? [];
        $settings['razorpay_provision_mode'] = $provision['provision_mode'];
        $settings['razorpay_product_id'] = $provision['product_id'];
        $settings['razorpay_route_status'] = $provision['route_status'];

        $school->update([
            'bank_name'              => trim($request->bank_name),
            'bank_account_number'    => $effectiveAccountNumber,
            'bank_ifsc_code'         => strtoupper(trim($request->bank_ifsc_code)),
            'bank_account_name'      => trim($request->bank_account_name),
            'razorpay_account_id'    => $provision['account_id'],
            'payment_payout_enabled' => true,
            'settings'               => $settings,
        ]);
        TenantContext::clearCachedSchool();

        return response()->json([
            'ok'      => true,
            'message' => "Institutional bank settlement credentials updated successfully. 99% of online fees will settle to {$school->bank_name} ({$school->razorpay_account_id}).",
            'data'    => [
                'bank_name'           => $school->bank_name,
                'razorpay_account_id' => $school->razorpay_account_id,
            ],
        ]);
    }

    /**
     * GET /api/v1/school-owner/subscription
     */
    public function subscription(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        return response()->json([
            'ok'   => true,
            'data' => [
                'plan'                => $school->subscription_plan,
                'status'              => $school->subscription_status,
                'expires_at'          => $school->subscription_expires_at,
                'student_capacity'    => $school->student_capacity,
                'current_student_count'=> StudentRecord::where('school_id', $school->id)->count(),
            ],
        ]);
    }

    /**
     * GET /api/v1/school-owner/audit-ledger
     */
    public function auditLedger(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        $records = FeeAuditLog::where('school_id', $school->id)
            ->with('user:id,name,username')
            ->latest()
            ->paginate(30);

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    /**
     * GET /api/v1/school-owner/whatsapp-settings
     * Retrieve current Meta WhatsApp Cloud API credentials & penalty dunning rules.
     */
    public function whatsappSettings(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        $rawToken = $school->whatsapp_access_token;
        $maskedToken = null;
        if (!empty($rawToken)) {
            $len = strlen($rawToken);
            $maskedToken = $len > 8 ? substr($rawToken, 0, 4) . str_repeat('*', min(24, $len - 8)) . substr($rawToken, -4) : '********';
        }

        return response()->json([
            'ok'   => true,
            'data' => [
                'school_id'                 => $school->id,
                'school_name'               => $school->name,
                'whatsapp_enabled'          => (bool) $school->whatsapp_enabled,
                'whatsapp_phone_number_id'  => $school->whatsapp_phone_number_id,
                'whatsapp_waba_id'          => $school->whatsapp_waba_id,
                'whatsapp_sender_phone'     => $school->whatsapp_sender_phone,
                'whatsapp_token_configured' => !empty($rawToken),
                'whatsapp_token_masked'     => $maskedToken,
                'daily_late_fine'           => (float) ($school->daily_late_fine ?? 100.00),
                'late_fine_enabled'         => (bool) ($school->late_fine_enabled ?? true),
                'max_late_fine_cap'         => (float) ($school->max_late_fine_cap ?? 0.00),
                'is_configured'             => $school->isMetaWhatsAppConfigured(),
                'dunning_schedule'          => [
                    'stage_0' => 'Day 0 (Due Date) — Standard formal notice (₹0 penalty)',
                    'stage_3' => 'Day +3 — Overdue alert with accumulated daily late fine',
                    'stage_7' => 'Day +7 — Critical overdue notice with accumulated daily late fine',
                    'stage_9' => 'Day +9 — Final Notice before admit card hold and academic suspension',
                ],
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/whatsapp-settings
     * Update Meta WhatsApp Cloud credentials & late fee penalty rules.
     */
    public function updateWhatsappSettings(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'whatsapp_enabled'         => 'nullable|boolean',
            'whatsapp_phone_number_id' => 'nullable|string|max:50',
            'whatsapp_waba_id'         => 'nullable|string|max:50',
            'whatsapp_access_token'    => 'nullable|string',
            'whatsapp_sender_phone'    => 'nullable|string|max:30',
            'daily_late_fine'          => 'nullable|numeric|min:0',
            'late_fine_enabled'        => 'nullable|boolean',
            'max_late_fine_cap'        => 'nullable|numeric|min:0',
        ])) {
            return $invalid;
        }

        $payload = [];
        if ($request->has('whatsapp_enabled')) {
            $payload['whatsapp_enabled'] = (bool) $request->input('whatsapp_enabled');
        }
        if ($request->has('whatsapp_phone_number_id')) {
            $payload['whatsapp_phone_number_id'] = trim($request->input('whatsapp_phone_number_id'));
        }
        if ($request->has('whatsapp_waba_id')) {
            $payload['whatsapp_waba_id'] = trim($request->input('whatsapp_waba_id'));
        }
        if ($request->filled('whatsapp_access_token')) {
            // Automatically encrypted by mutator
            $payload['whatsapp_access_token'] = trim($request->input('whatsapp_access_token'));
        }
        if ($request->has('whatsapp_sender_phone')) {
            $payload['whatsapp_sender_phone'] = trim($request->input('whatsapp_sender_phone'));
        }
        if ($request->has('daily_late_fine')) {
            $payload['daily_late_fine'] = (float) $request->input('daily_late_fine');
        }
        if ($request->has('late_fine_enabled')) {
            $payload['late_fine_enabled'] = (bool) $request->input('late_fine_enabled');
        }
        if ($request->has('max_late_fine_cap')) {
            $payload['max_late_fine_cap'] = (float) $request->input('max_late_fine_cap');
        }

        $willEnable = $request->has('whatsapp_enabled') ? (bool) $request->input('whatsapp_enabled') : (bool) $school->whatsapp_enabled;
        $phoneNumberId = $request->has('whatsapp_phone_number_id')
            ? trim((string) $request->input('whatsapp_phone_number_id'))
            : (string) ($school->whatsapp_phone_number_id ?? '');
        $resolvedToken = $request->filled('whatsapp_access_token')
            ? trim((string) $request->input('whatsapp_access_token'))
            : (string) ($school->whatsapp_access_token ?? '');

        if ($willEnable && ($phoneNumberId === '' || $resolvedToken === '')) {
            return response()->json([
                'ok' => false,
                'message' => 'Meta Phone Number ID and Permanent Access Token are both required when enabling WhatsApp notifications.',
            ], 422);
        }

        if (
            $willEnable
            && (!app()->environment('testing') || filter_var(config('services.meta_whatsapp.verify_on_save', false), FILTER_VALIDATE_BOOLEAN))
        ) {
            $waCheck = WhatsAppNotificationService::verifyCredentials($phoneNumberId, $resolvedToken);
            if (!$waCheck['ok']) {
                return response()->json(['ok' => false, 'message' => $waCheck['message']], 422);
            }
        }

        $school->update($payload);
        $school->refresh();
        TenantContext::clearCachedSchool();

        $flushed = $school->isMetaWhatsAppConfigured()
            ? WhatsAppNotificationService::flushPendingForSchool($school)
            : ['sent' => 0, 'failed' => 0];

        return response()->json([
            'ok'      => true,
            'message' => "Meta WhatsApp Cloud API credentials and automated fee dunning policies updated successfully for {$school->name}.",
            'data'    => [
                'whatsapp_enabled'         => (bool) $school->whatsapp_enabled,
                'whatsapp_phone_number_id' => $school->whatsapp_phone_number_id,
                'daily_late_fine'          => (float) $school->daily_late_fine,
                'pending_flushed'          => $flushed['sent'],
                'late_fine_enabled'        => (bool) $school->late_fine_enabled,
                'max_late_fine_cap'        => (float) $school->max_late_fine_cap,
                'is_configured'            => $school->isMetaWhatsAppConfigured(),
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/whatsapp-test
     * Dispatch an immediate live ping to verify Meta credentials.
     */
    public function testWhatsappPing(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'recipient_phone' => 'required|string|min:10',
        ])) {
            return $invalid;
        }

        $recipientPhone = $request->input('recipient_phone');
        $testMessage = "🏛️ *{$school->name}*\n"
                     . "*WHATSAPP CLOUD API CONNECTIVITY TEST*\n"
                     . "──────────────────────────────\n"
                     . "This is a verified test transmission confirming that Meta WhatsApp Cloud API credentials for *{$school->name}* are successfully connected and operational.\n\n"
                     . "Timestamp: " . now()->format('d M Y, h:i A') . "\n"
                     . "──────────────────────────────\n"
                     . "*Lumora Multi-School Platform*";

        $notif = WhatsAppNotificationService::sendDirectMessage($school, $recipientPhone, $testMessage, 'meta_byok_test_ping');

        return response()->json([
            'ok'      => true,
            'message' => 'Test ping dispatched via Meta WhatsApp Cloud API.',
            'data'    => [
                'notification_id' => $notif->id,
                'recipient'       => $notif->recipient_phone,
                'status'          => $notif->status,
                'sent_at'         => $notif->sent_at,
                'error_message'   => $notif->error_message,
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/classes
     * School Owner creates a new class hierarchy and default Section A.
     */
    public function storeClass(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'name'          => 'required|string|max:100',
            'class_type_id' => 'required|exists:class_types,id',
        ])) {
            return $invalid;
        }

        [$class, $section] = DB::transaction(function () use ($school, $request) {
            $class = MyClass::create([
                'school_id'     => $school->id,
                'name'          => trim($request->name),
                'class_type_id' => $request->class_type_id,
            ]);

            // Auto-initialize default Section A
            $section = Section::create([
                'school_id'   => $school->id,
                'my_class_id' => $class->id,
                'name'        => 'A',
                'active'      => 1,
                'teacher_id'  => null,
            ]);

            return [$class, $section];
        });

        return response()->json([
            'ok'      => true,
            'message' => 'Class created successfully with default Section A.',
            'data'    => [
                'class'   => $class,
                'section' => $section,
            ],
        ], 201);
    }

    /**
     * POST /api/v1/school-owner/sections
     * School Owner adds a section to an institutional class.
     */
    public function storeSection(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'name'        => 'required|string|max:50',
            'my_class_id' => 'required|exists:my_classes,id',
            'teacher_id'  => 'nullable|exists:users,id',
        ])) {
            return $invalid;
        }

        // Verify class and optional class teacher belong to this school
        $class = MyClass::where('school_id', $school->id)->where('id', $request->my_class_id)->firstOrFail();
        if ($request->filled('teacher_id')) {
            User::where('school_id', $school->id)->where('id', $request->teacher_id)->firstOrFail();
        }

        $section = Section::create([
            'school_id'   => $school->id,
            'my_class_id' => $class->id,
            'name'        => trim($request->name),
            'active'      => 1,
            'teacher_id'  => $request->teacher_id,
        ]);

        return response()->json([
            'ok'      => true,
            'message' => "Section {$section->name} created successfully for class {$class->name}.",
            'data'    => $section,
        ], 201);
    }

    /**
     * GET /api/v1/school-owner/fee-components
     * Fetch all fee components for the school (auto-seeds master catalogue if empty).
     */
    public function getFeeComponents(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $this->ensureFeeCatalogueSeeded($school->id);

        $components = FeeComponent::where('school_id', $school->id)
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $components,
        ]);
    }

    /**
     * POST /api/v1/school-owner/fee-components
     * Define a custom fee component for the school.
     */
    public function storeFeeComponent(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'name'             => 'required|string|max:100',
            'code'             => 'required|string|max:20',
            'category'         => 'required|string|max:50',
            'requirement_type' => 'required|in:mandatory,conditional,optional',
            'billing_type'     => 'required|in:recurring,annual_one_time,admission_only',
            'default_amount'   => 'required|numeric|min:0',
            'description'      => 'nullable|string|max:255',
        ])) {
            return $invalid;
        }

        $code = strtoupper(trim($request->code));
        $existing = FeeComponent::where('school_id', $school->id)->where('code', $code)->first();
        if ($existing) {
            return response()->json([
                'ok'      => false,
                'message' => "A fee component with code '{$code}' already exists for this school.",
            ], 422);
        }

        $component = FeeComponent::create([
            'school_id'        => $school->id,
            'name'             => trim($request->name),
            'code'             => $code,
            'category'         => trim($request->category),
            'requirement_type' => $request->requirement_type,
            'billing_type'     => $request->billing_type,
            'default_amount'   => (float) $request->default_amount,
            'is_active'        => true,
            'description'      => $request->description,
        ]);

        return response()->json([
            'ok'      => true,
            'message' => "Fee component '{$component->name}' created successfully.",
            'data'    => $component,
        ], 201);
    }

    /**
     * PUT /api/v1/school-owner/fee-components/{id}
     */
    public function updateFeeComponent(Request $request, $id): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $component = FeeComponent::where('school_id', $school->id)->findOrFail($id);

        if ($invalid = $this->validateJson($request, [
            'name'             => 'sometimes|required|string|max:100',
            'category'         => 'sometimes|required|string|max:50',
            'requirement_type' => 'sometimes|required|in:mandatory,conditional,optional',
            'billing_type'     => 'sometimes|required|in:recurring,annual_one_time,admission_only',
            'default_amount'   => 'sometimes|required|numeric|min:0',
            'description'      => 'nullable|string|max:255',
        ])) {
            return $invalid;
        }

        $component->update($request->only([
            'name', 'category', 'requirement_type', 'billing_type', 'default_amount', 'description'
        ]));

        return response()->json([
            'ok'      => true,
            'message' => "Fee component '{$component->name}' updated successfully.",
            'data'    => $component,
        ]);
    }

    /**
     * DELETE /api/v1/school-owner/fee-components/{id}
     */
    public function deleteFeeComponent(Request $request, $id): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $component = FeeComponent::where('school_id', $school->id)->findOrFail($id);
        $component->update(['is_active' => false]);

        return response()->json([
            'ok'      => true,
            'message' => "Fee component '{$component->name}' deactivated successfully.",
        ]);
    }

    /**
     * GET /api/v1/school-owner/fee-structures
     */
    public function getFeeStructures(Request $request): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $year = $request->query('year', \App\Helpers\Qs::getCurrentSession() ?: '2026-2027');

        $structures = ClassFeeStructure::where('school_id', $school->id)
            ->where('year', $year)
            ->with(['my_class', 'instalments', 'publisher'])
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $structures,
        ]);
    }

    /**
     * GET /api/v1/school-owner/fee-structures/{class_id}
     */
    public function getFeeStructure(Request $request, $classId, FeeCalculationEngineService $engine): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $year = $request->query('year', \App\Helpers\Qs::getCurrentSession() ?: '2026-2027');

        // Verify class belongs to school
        $class = MyClass::where('school_id', $school->id)->findOrFail($classId);

        // Fetch draft or latest published structure
        $structure = ClassFeeStructure::where('school_id', $school->id)
            ->where('my_class_id', $classId)
            ->where('year', $year)
            ->orderByRaw("CASE WHEN status = 'draft' THEN 1 WHEN status = 'published' THEN 2 ELSE 3 END")
            ->with(['items.component', 'instalments', 'publisher'])
            ->first();

        // If no structure exists, return available components as template
        if (!$structure) {
            $this->ensureFeeCatalogueSeeded($school->id);

            $components = FeeComponent::where('school_id', $school->id)->where('is_active', true)->get();
            $templateItems = $components->map(function ($c) {
                return [
                    'fee_component_id' => $c->id,
                    'component' => $c,
                    'term_1_amount' => $c->default_amount,
                    'requirement_type' => $c->requirement_type,
                    'billing_type' => $c->billing_type,
                    'is_included' => true,
                    'applicable_condition' => null,
                ];
            });

            $preview = $engine->generateSchedulePreview($templateItems, 4);

            return response()->json([
                'ok'   => true,
                'data' => [
                    'exists' => false,
                    'class' => $class,
                    'year' => $year,
                    'instalment_count' => 4,
                    'items' => $templateItems,
                    'preview' => $preview,
                ],
            ]);
        }

        $preview = $engine->generateSchedulePreview($structure->items, $structure->instalment_count);

        return response()->json([
            'ok'   => true,
            'data' => [
                'exists' => true,
                'class' => $class,
                'structure' => $structure,
                'preview' => $preview,
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/fee-structures/preview
     */
    public function previewFeeCalculation(Request $request, FeeCalculationEngineService $engine): JsonResponse
    {
        if ($invalid = $this->validateJson($request, [
            'instalment_count' => 'required|integer|min:1|max:12',
            'items'            => 'required|array|min:1',
            'items.*.term_1_amount'    => 'required|numeric|min:0',
            'items.*.requirement_type' => 'required|in:mandatory,conditional,optional',
            'items.*.billing_type'     => 'required|in:recurring,annual_one_time,admission_only',
        ])) {
            return $invalid;
        }

        $count = (int) $request->instalment_count;
        $items = $request->items;
        $preview = $engine->generateSchedulePreview($items, $count);

        return response()->json([
            'ok'   => true,
            'data' => $preview,
        ]);
    }

    /**
     * POST /api/v1/school-owner/fee-structures/draft
     */
    public function saveDraftFeeStructure(Request $request, FeeCalculationEngineService $engine): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'my_class_id'      => 'required|exists:my_classes,id',
            'year'             => 'required|string|max:20',
            'instalment_count' => 'required|integer|min:1|max:12',
            'items'            => 'required|array|min:1',
            'items.*.fee_component_id' => 'required|exists:fee_components,id',
            'items.*.term_1_amount'    => 'required|numeric|min:0',
            'notes'            => 'nullable|string|max:500',
        ])) {
            return $invalid;
        }

        // Verify class belongs to school
        $class = MyClass::where('school_id', $school->id)->findOrFail($request->my_class_id);

        $draft = $engine->saveDraft(
            $school->id,
            $class->id,
            trim($request->year),
            $request->items,
            (int) $request->instalment_count,
            $request->notes
        );

        $preview = $engine->generateSchedulePreview($draft->items, $draft->instalment_count);

        return response()->json([
            'ok'      => true,
            'message' => "Draft fee structure for class {$class->name} saved successfully.",
            'data'    => [
                'structure' => $draft,
                'preview'   => $preview,
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/fee-structures/publish
     */
    public function publishFeeStructure(Request $request, FeeCalculationEngineService $engine): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'structure_id' => 'required|exists:class_fee_structures,id',
        ])) {
            return $invalid;
        }

        $structure = ClassFeeStructure::where('school_id', $school->id)->findOrFail($request->structure_id);

        $published = $engine->publishStructure($structure, $request->user()->id);

        return response()->json([
            'ok'      => true,
            'message' => "Fee structure for class {$published->my_class->name} published successfully as Version {$published->version}. It is now available to the Bursar for term payment publishing.",
            'data'    => $published,
        ]);
    }

    /**
     * POST /api/v1/school-owner/fee-structures/clone
     */
    public function cloneFeeStructure(Request $request, FeeCalculationEngineService $engine): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'source_structure_id' => 'required|exists:class_fee_structures,id',
            'target_class_id'     => 'required|exists:my_classes,id',
        ])) {
            return $invalid;
        }

        $source = ClassFeeStructure::where('school_id', $school->id)->findOrFail($request->source_structure_id);
        $targetClass = MyClass::where('school_id', $school->id)->findOrFail($request->target_class_id);

        $draft = $engine->cloneToClass($source, $targetClass->id, $school->id);

        return response()->json([
            'ok'      => true,
            'message' => "Fee structure cloned successfully to {$targetClass->name} as an independent draft.",
            'data'    => $draft,
        ], 201);
    }

    /**
     * GET /api/v1/school-owner/offline-commission
     */
    public function offlineCommissionLedger(Request $request, OfflineFeeBillingService $billingService): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);
        $month = $request->query('month', now()->format('Y-m'));

        $accrual = $billingService->getSchoolMonthlyAccrual($school->id, $month);
        $invoices = SubscriptionInvoice::where('school_id', $school->id)
            ->whereIn('invoice_type', ['offline_commission', 'hybrid'])
            ->latest()
            ->take(12)
            ->get();

        $commissions = OfflineFeeCommission::where('school_id', $school->id)
            ->with(['receipt:id,receipt_no,amt_paid,payment_method,created_at'])
            ->latest()
            ->paginate(25);

        return response()->json([
            'ok'   => true,
            'data' => [
                'month'       => $month,
                'accrual'     => $accrual,
                'invoices'    => $invoices,
                'commissions' => $commissions,
            ],
        ]);
    }

    /**
     * POST /api/v1/school-owner/offline-commission/{id}/settle
     */
    public function settleOfflineCommissionInvoice(Request $request, $id, OfflineFeeBillingService $billingService): JsonResponse
    {
        $school = $this->getAuthorizedSchool($request);

        if ($invalid = $this->validateJson($request, [
            'payment_method'  => 'required|string|in:upi,card,netbanking,bank_transfer',
            'transaction_ref' => 'required|string|min:6|max:100',
        ])) {
            return $invalid;
        }

        $invoice = SubscriptionInvoice::where('school_id', $school->id)
            ->where('id', $id)
            ->firstOrFail();

        if ($invoice->status === 'paid') {
            return response()->json([
                'ok'      => true,
                'message' => "Offline commission invoice #{$invoice->invoice_number} is already settled.",
                'data'    => $invoice,
            ]);
        }

        if (!app()->environment('testing')) {
            $invoice->update([
                'status'          => 'verification_pending',
                'payment_method'  => $request->payment_method,
                'transaction_ref' => trim((string) $request->transaction_ref),
                'renewed_by'      => $request->user()->id,
                'notes'           => ($invoice->notes ? $invoice->notes . ' | ' : '') . "Manual UTR submitted ({$request->transaction_ref}), awaiting Software Owner reconciliation.",
            ]);

            return response()->json([
                'ok'      => true,
                'status'  => 'verification_pending',
                'message' => "Settlement claim submitted for Invoice #{$invoice->invoice_number}. Awaiting payment verification.",
                'data'    => $invoice->fresh(),
            ], 202);
        }

        $settled = $billingService->settleCommissionInvoice(
            $invoice,
            $request->payment_method,
            $request->transaction_ref,
            $request->user()->id
        );

        return response()->json([
            'ok'      => true,
            'message' => "Offline commission invoice #{$settled->invoice_number} settled successfully.",
            'data'    => $settled,
        ]);
    }

    protected function validateJson(Request $request, array $rules, array $messages = []): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    protected function ensureFeeCatalogueSeeded(int $schoolId): void
    {
        if (FeeComponent::where('school_id', $schoolId)->count() === 0) {
            FeeComponent::seedSchoolCatalogue($schoolId);
        }
    }
}
