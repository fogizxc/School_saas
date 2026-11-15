<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
use App\Models\FeeAuditLog;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $validator = Validator::make($request->all(), [
            'bank_name'           => 'required|string|max:100',
            'bank_account_number' => ['required', 'string', 'min:6', 'max:35', 'regex:/^[0-9A-Za-z\-]+$/'],
            'bank_ifsc_code'      => ['required', 'string', 'max:30', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_account_name'   => 'required|string|max:150',
            'razorpay_account_id' => ['required', 'string', 'max:100', 'regex:/^acc_[A-Za-z0-9_]+$/'],
        ], [
            'bank_ifsc_code.regex' => 'Please enter a valid 11-character Indian IFSC code (e.g. HDFC0001234, SBIN0001234).',
            'razorpay_account_id.regex' => 'The Razorpay Linked Account ID must begin with "acc_" followed by alphanumeric characters.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $school->update([
            'bank_name'              => trim($request->bank_name),
            'bank_account_number'    => trim($request->bank_account_number),
            'bank_ifsc_code'         => strtoupper(trim($request->bank_ifsc_code)),
            'bank_account_name'      => trim($request->bank_account_name),
            'razorpay_account_id'    => trim($request->razorpay_account_id),
            'payment_payout_enabled' => true,
        ]);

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

        $validator = Validator::make($request->all(), [
            'whatsapp_enabled'         => 'nullable|boolean',
            'whatsapp_phone_number_id' => 'nullable|string|max:50',
            'whatsapp_waba_id'         => 'nullable|string|max:50',
            'whatsapp_access_token'    => 'nullable|string',
            'whatsapp_sender_phone'    => 'nullable|string|max:30',
            'daily_late_fine'          => 'nullable|numeric|min:0',
            'late_fine_enabled'        => 'nullable|boolean',
            'max_late_fine_cap'        => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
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

        $school->update($payload);

        return response()->json([
            'ok'      => true,
            'message' => "Meta WhatsApp Cloud API credentials and automated fee dunning policies updated successfully for {$school->name}.",
            'data'    => [
                'whatsapp_enabled'         => (bool) $school->whatsapp_enabled,
                'whatsapp_phone_number_id' => $school->whatsapp_phone_number_id,
                'daily_late_fine'          => (float) $school->daily_late_fine,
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

        $validator = Validator::make($request->all(), [
            'recipient_phone' => 'required|string|min:10',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $recipientPhone = $request->input('recipient_phone');
        $testMessage = "🏛️ *{$school->name}*\n"
                     . "*WHATSAPP CLOUD API CONNECTIVITY TEST*\n"
                     . "──────────────────────────────\n"
                     . "This is a verified test transmission confirming that Meta WhatsApp Cloud API credentials for *{$school->name}* are successfully connected and operational.\n\n"
                     . "Timestamp: " . now()->format('d M Y, h:i A') . "\n"
                     . "──────────────────────────────\n"
                     . "*Lumora Multi-School Platform*";

        $notif = \App\Services\WhatsAppNotificationService::sendDirectMessage($school, $recipientPhone, $testMessage, 'meta_byok_test_ping');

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
}
