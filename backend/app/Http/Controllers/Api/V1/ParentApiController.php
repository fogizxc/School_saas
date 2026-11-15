<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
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
}
