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
}
