<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
use App\Models\ClassFeeStructure;
use App\Models\FeeStructureInstalment;
use App\Models\Mark;
use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParentApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'my_parent']);
    }

    /**
     * GET /api/v1/parent/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $children = StudentRecord::where('my_parent_id', $user->id)
            ->with(['user', 'my_class', 'section'])
            ->get();

        $childIds = $children->pluck('user_id');

        $totalBalance = PaymentRecord::whereIn('student_id', $childIds)
            ->where('paid', 0)
            ->sum('balance');

        return response()->json([
            'ok'   => true,
            'data' => [
                'parent' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
                'children_count' => $children->count(),
                'total_balance'  => $totalBalance,
                'children'       => $children,
            ],
        ]);
    }

    /**
     * GET /api/v1/parent/children
     */
    public function children(Request $request): JsonResponse
    {
        $user = $request->user();

        $children = StudentRecord::where('my_parent_id', $user->id)
            ->with(['user', 'my_class', 'section'])
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $children,
        ]);
    }

    /**
     * GET /api/v1/parent/children/{child_id}/grades
     */
    public function childGrades(Request $request, $childId): JsonResponse
    {
        $user = $request->user();

        // Security check: ensure student belongs to parent
        $ownsChild = StudentRecord::where('my_parent_id', $user->id)
            ->where('user_id', $childId)
            ->exists();

        if (!$ownsChild && !Qs::userIsSuperAdmin()) {
            return response()->json([
                'ok'      => false,
                'message' => 'TENANT / RELATION SECURITY VIOLATION: You do not have guardian rights for this student.',
            ], 403);
        }

        $marks = Mark::where('student_id', $childId)
            ->with(['subject', 'exam'])
            ->latest()
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $marks,
        ]);
    }

    /**
     * GET /api/v1/parent/children/{child_id}/fees
     */
    public function childFees(Request $request, $childId): JsonResponse
    {
        $user = $request->user();

        $ownsChild = StudentRecord::where('my_parent_id', $user->id)
            ->where('user_id', $childId)
            ->exists();

        if (!$ownsChild && !Qs::userIsSuperAdmin()) {
            return response()->json([
                'ok'      => false,
                'message' => 'TENANT / RELATION SECURITY VIOLATION: You do not have guardian rights for this student.',
            ], 403);
        }

        $records = PaymentRecord::where('student_id', $childId)
            ->with(['payment', 'receipt'])
            ->latest()
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    /**
     * GET /api/v1/parent/children/{child_id}/fee-instalments
     * View all class fee instalments for a child:
     * - Published instalments show breakdown, net payable, and are open for payment.
     * - Unpublished terms are strictly LOCKED (no payment action permitted).
     */
    public function childFeeInstalments(Request $request, $childId): JsonResponse
    {
        $user = $request->user();

        $student = StudentRecord::where('user_id', $childId)
            ->where(function ($q) use ($user) {
                $q->where('my_parent_id', $user->id)
                  ->orWhere('father_phone', $user->phone)
                  ->orWhere('mother_phone', $user->phone);
            })
            ->with(['my_class', 'user'])
            ->first();

        if (!$student && !Qs::userIsSuperAdmin()) {
            return response()->json([
                'ok'      => false,
                'message' => 'TENANT / RELATION SECURITY VIOLATION: You do not have guardian rights for this student.',
            ], 403);
        }

        if (!$student) {
            $student = StudentRecord::where('user_id', $childId)->with(['my_class', 'user'])->firstOrFail();
        }

        $classId = $student->my_class_id;
        $structure = ClassFeeStructure::where('my_class_id', $classId)
            ->where('status', 'published')
            ->with(['instalments', 'items.component'])
            ->latest()
            ->first();

        if (!$structure) {
            // Fallback to legacy payment records
            $records = PaymentRecord::where('student_id', $childId)->with(['payment', 'receipt'])->get();
            return response()->json([
                'ok'   => true,
                'data' => [
                    'structure_published' => false,
                    'student'             => $student,
                    'instalments'         => [],
                    'legacy_records'      => $records,
                ],
            ]);
        }

        $instalmentList = [];
        foreach ($structure->instalments as $inst) {
            $isPublished = $inst->isPublished();

            if ($isPublished) {
                // Find student payment record for this published instalment
                $pr = PaymentRecord::where('student_id', $childId)
                    ->where('fee_structure_instalment_id', $inst->id)
                    ->with(['payment', 'receipt'])
                    ->first();

                $isPaid = $pr && $pr->paid;
                $balance = $pr ? (float) $pr->balance : (float) $inst->total_amount;
                $paidAmt = $pr ? (float) $pr->amt_paid : 0.00;

                $instalmentList[] = [
                    'instalment_id'     => $inst->id,
                    'instalment_number' => $inst->instalment_number,
                    'title'             => $inst->title,
                    'is_published'      => true,
                    'payable'           => !$isPaid,
                    'status'            => $isPaid ? 'paid' : ($paidAmt > 0 ? 'partial' : 'unpaid'),
                    'due_date'          => $inst->due_date ? $inst->due_date->toDateString() : null,
                    'recurring_amount'  => (float) $inst->recurring_amount,
                    'annual_amount'     => (float) $inst->annual_amount, // Only Term 1 has annual levies
                    'total_amount'      => (float) $inst->total_amount,
                    'amount_paid'       => $paidAmt,
                    'balance_due'       => $balance,
                    'payment_record_id' => $pr ? $pr->id : null,
                    'payment_id'        => $inst->payment_id,
                    'receipt_id'        => $pr?->receipt?->last()?->id,
                    'receipt_no'        => $pr?->receipt?->last()?->receipt_no,
                ];
            } else {
                // Strictly LOCKED: Cannot be paid online
                $instalmentList[] = [
                    'instalment_id'     => $inst->id,
                    'instalment_number' => $inst->instalment_number,
                    'title'             => $inst->title,
                    'is_published'      => false,
                    'payable'           => false,
                    'status'            => 'locked',
                    'lock_reason'       => 'This term has not yet been opened for collection by the school bursary.',
                    'due_date'          => null,
                    'recurring_amount'  => (float) $inst->recurring_amount,
                    'annual_amount'     => (float) $inst->annual_amount,
                    'total_amount'      => (float) $inst->total_amount,
                    'amount_paid'       => 0.00,
                    'balance_due'       => (float) $inst->total_amount,
                    'payment_record_id' => null,
                    'payment_id'        => null,
                    'receipt_id'        => null,
                    'receipt_no'        => null,
                ];
            }
        }

        return response()->json([
            'ok'   => true,
            'data' => [
                'structure_published' => true,
                'structure_version'   => $structure->version,
                'academic_year'       => $structure->year,
                'class_name'          => $student->my_class->name,
                'student'             => [
                    'id'     => $student->user_id,
                    'name'   => $student->user->name,
                    'adm_no' => $student->adm_no,
                ],
                'summary' => [
                    'recurring_total'  => (float) $structure->recurring_total,
                    'annual_total'     => (float) $structure->annual_total,
                    'total_annual_fee' => (float) $structure->total_annual_fee,
                    'instalment_count' => $structure->instalment_count,
                ],
                'instalments' => $instalmentList,
            ],
        ]);
    }
}
