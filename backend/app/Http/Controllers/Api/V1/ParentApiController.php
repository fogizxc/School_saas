<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\AttendanceExcuse;
use App\Models\ClassFeeStructure;
use App\Models\Mark;
use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Models\TimeTableRecord;
use App\Services\StudentMarksheetDataService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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
        $children = $this->getParentChildren($user);
        $childIds = $children->pluck('user_id');

        $totalBalance = PaymentRecord::whereIn('student_id', $childIds)
            ->where('paid', false)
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
        return response()->json([
            'ok'   => true,
            'data' => $this->getParentChildren($request->user()),
        ]);
    }

    /**
     * GET /api/v1/parent/children/{child_id}/grades
     */
    public function childGrades(Request $request, $childId): JsonResponse
    {
        $user = $request->user();

        $childRecord = StudentRecord::where('my_parent_id', $user->id)
            ->where('user_id', $childId)
            ->first();

        if (!$childRecord && !Qs::userIsSuperAdmin()) {
            return response()->json([
                'ok'      => false,
                'message' => 'TENANT / RELATION SECURITY VIOLATION: You do not have guardian rights for this student.',
            ], 403);
        }

        $schoolId = $childRecord?->school_id ?: $user->school_id;
        if (!StudentMarksheetDataService::isSessionResultReleased($schoolId)) {
            return response()->json([
                'ok'       => false,
                'released' => false,
                'message'  => 'Term Examination Results Locked: Official marks are pending Principal moderation release.',
            ], 403);
        }

        $marks = Mark::where('student_id', $childId)
            ->with(['subject', 'exam', 'grade'])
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
            ->when($user->school_id, fn($q) => $q->where('school_id', $user->school_id))
            ->where('my_parent_id', $user->id)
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
            ->where('school_id', $student->school_id)
            ->where('status', 'published')
            ->with(['instalments', 'items.component'])
            ->latest()
            ->first();

        if (!$structure) {
            // Fallback to legacy payment records mapped into the same instalment shape
            $records = PaymentRecord::where('student_id', $childId)
                ->where('school_id', $student->school_id)
                ->with(['payment', 'receipt'])
                ->get();
            $instalments = $records->values()->map(function ($pr, $index) {
                $paidAmt = (float) $pr->amt_paid;
                $balance = (float) $pr->balance;
                $totalAmount = (float) ($pr->total_payable ?: ($paidAmt + $balance));
                $isPaid = (bool) $pr->paid || $balance <= 0;
                $latestReceipt = $pr->receipt?->last();

                return [
                    'instalment_id'     => null,
                    'instalment_number' => $index + 1,
                    'title'             => $pr->payment?->title ?? 'School Fee Invoice',
                    'is_published'      => true,
                    'payable'           => !$isPaid,
                    'status'            => $isPaid ? 'paid' : ($paidAmt > 0 ? 'partial' : 'unpaid'),
                    'due_date'          => $pr->due_date?->toDateString() ?? $pr->payment?->due_date,
                    'recurring_amount'  => $totalAmount,
                    'annual_amount'     => 0.00,
                    'total_amount'      => $totalAmount,
                    'amount_paid'       => $paidAmt,
                    'balance_due'       => $balance,
                    'payment_record_id' => $pr->id,
                    'payment_id'        => $pr->payment_id,
                    'receipt_id'        => $latestReceipt?->id,
                    'receipt_no'        => $latestReceipt?->receipt_no,
                ];
            });

            return response()->json([
                'ok'   => true,
                'data' => [
                    'structure_published' => false,
                    'student'             => $student,
                    'instalments'         => $instalments,
                    'legacy_records'      => $records,
                ],
            ]);
        }

        $publishedInstalmentIds = $structure->instalments
            ->filter(fn($inst) => $inst->isPublished())
            ->pluck('id')
            ->values();
        $recordsByInstalment = $publishedInstalmentIds->isNotEmpty()
            ? PaymentRecord::where('student_id', $childId)
                ->whereIn('fee_structure_instalment_id', $publishedInstalmentIds)
                ->with(['payment', 'receipt'])
                ->get()
                ->keyBy('fee_structure_instalment_id')
            : collect();

        $instalmentList = [];
        foreach ($structure->instalments as $inst) {
            $isPublished = $inst->isPublished();

            if ($isPublished) {
                $pr = $recordsByInstalment->get($inst->id);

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

    /**
     * GET /api/v1/parent/children/{child_id}/pickup-pass
     */
    public function pickupPass(Request $request, $childId): JsonResponse
    {
        $user = $request->user();
        $child = $this->findGuardianChild($user->id, $childId, ['user:id,name,photo', 'my_class:id,name', 'section:id,name']);

        if (!$child) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized child lookup.'], 403);
        }

        $token = Qs::generateDailyPickupToken((int) $child->id, (int) $user->id);

        return response()->json([
            'ok'   => true,
            'data' => [
                'token'        => $token,
                'valid_date'   => now()->toDateString(),
                'valid_label'  => now()->format('l, d F Y'),
                'student_name' => $child->user?->name,
                'adm_no'       => $child->adm_no,
                'class_name'   => trim(($child->my_class?->name ?? '') . ' ' . ($child->section?->name ?? '')),
                'guardian'     => $user->name,
            ],
        ]);
    }

    /**
     * GET /api/v1/parent/excuses
     */
    public function excuses(Request $request): JsonResponse
    {
        $user = $request->user();
        $childrenIds = StudentRecord::where('my_parent_id', $user->id)->pluck('user_id');

        $excuses = AttendanceExcuse::whereIn('student_id', $childrenIds)
            ->with('student:id,name')
            ->latest()
            ->take(25)
            ->get()
            ->map(fn($e) => [
                'id'           => $e->id,
                'student_id'   => $e->student_id,
                'student_name' => $e->student?->name,
                'excuse_date'  => optional($e->excuse_date)->toDateString(),
                'reason'       => $e->reason,
                'remarks'      => $e->remarks,
                'status'       => $e->status,
            ]);

        return response()->json(['ok' => true, 'data' => $excuses]);
    }

    /**
     * POST /api/v1/parent/excuses
     */
    public function submitExcuse(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'student_id'  => 'required|integer',
            'excuse_date' => 'required|date',
            'reason'      => 'required|string|max:120',
            'remarks'     => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $child = $this->findGuardianChild($user->id, $request->integer('student_id'));

        if (!$child) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized student excuse submission.'], 403);
        }

        $excuse = AttendanceExcuse::create([
            'school_id'    => $child->school_id ?: $user->school_id,
            'student_id'   => $child->user_id,
            'submitted_by' => $user->id,
            'excuse_date'  => $request->input('excuse_date'),
            'reason'       => trim((string) $request->input('reason')),
            'remarks'      => trim((string) $request->input('remarks')),
            'status'       => 'pending',
        ]);

        return response()->json([
            'ok'      => true,
            'message' => 'Absence excuse notice submitted to class teacher.',
            'data'    => $excuse,
        ], 201);
    }

    /**
     * GET /api/v1/parent/children/{child_id}/timetable
     */
    public function childTimetable(Request $request, $childId): JsonResponse
    {
        $child = $this->findGuardianChild($request->user()->id, $childId);

        if (!$child) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized timetable request.'], 403);
        }

        $records = TimeTableRecord::where('my_class_id', $child->my_class_id)
            ->with(['my_class', 'tt_entries.subject.teacher:id,name', 'tt_entries.time_slot'])
            ->get()
            ->map(function ($rec) {
                return [
                    'id'      => $rec->id,
                    'name'    => $rec->name,
                    'class'   => $rec->my_class?->name,
                    'entries' => $rec->tt_entries->map(fn($e) => [
                        'id'           => $e->id,
                        'day'          => $e->day,
                        'subject_name' => $e->subject?->name,
                        'teacher_name' => $e->subject?->teacher?->name,
                        'time_range'   => $e->time_slot?->full,
                    ])->values(),
                ];
            });

        return response()->json(['ok' => true, 'data' => $records]);
    }

    protected function getParentChildren(User $user)
    {
        return StudentRecord::where('my_parent_id', $user->id)
            ->when($user->school_id, fn($q) => $q->where('school_id', $user->school_id))
            ->with(['user', 'my_class', 'section'])
            ->get();
    }

    protected function findGuardianChild(int $parentId, $childId, array $with = []): ?StudentRecord
    {
        return StudentRecord::where('my_parent_id', $parentId)
            ->where(function ($q) use ($childId) {
                $q->where('user_id', $childId)->orWhere('id', $childId);
            })
            ->when(!empty($with), fn($q) => $q->with($with))
            ->first();
    }
}
