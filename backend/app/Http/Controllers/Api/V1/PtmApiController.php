<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ParentTeacherMessage;
use App\Models\PtmSlot;
use App\Models\StudentRecord;
use App\Services\PtmAndMessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class PtmApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if (!$validator->fails()) {
            return null;
        }

        return response()->json([
            'ok'      => false,
            'message' => 'Validation error',
            'errors'  => $validator->errors(),
        ], 422);
    }

    protected function parentChildQuery($user, ?int $studentId = null)
    {
        return StudentRecord::withoutGlobalScopes()
            ->where('my_parent_id', $user->id)
            ->where('school_id', $user->school_id)
            ->when($studentId !== null, fn ($q) => $q->where(function ($sub) use ($studentId) {
                $sub->where('user_id', $studentId)->orWhere('id', $studentId);
            }));
    }

    /**
     * GET /api/v1/ptm/teachers
     * Resolve authorized teachers for the authenticated parent's linked child (or all children).
     */
    public function teachers(Request $request): JsonResponse
    {
        $user = $request->user();
        $studentUserId = $request->integer('student_id') ?: null;

        if ($user->user_type === 'parent') {
            $children = $this->parentChildQuery($user, $studentUserId)
                ->with(['section', 'user:id,name', 'my_class:id,name'])
                ->get();
            if ($children->isEmpty()) {
                return response()->json(['ok' => true, 'data' => ['children' => [], 'teachers' => []]]);
            }

            $teachers = collect();
            foreach ($children as $child) {
                $teachers = $teachers->merge(PtmAndMessagingService::getTeachersForStudent($child));
            }

            return response()->json([
                'ok'   => true,
                'data' => [
                    'children' => $children->map(fn($c) => [
                        'student_record_id' => $c->id,
                        'student_user_id'   => $c->user_id,
                        'name'              => $c->user->name ?? 'Scholar',
                        'class_name'        => $c->my_class->name ?? '',
                    ])->values(),
                    'teachers' => $teachers->unique('id')->values()->map(fn($t) => [
                        'id'    => $t->id,
                        'name'  => $t->name,
                        'email' => $t->email,
                    ]),
                ],
            ]);
        }

        return response()->json(['ok' => false, 'message' => 'Only parents can resolve child subject teachers here.'], 403);
    }

    /**
     * GET /api/v1/ptm/messages
     */
    public function messages(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ParentTeacherMessage::withoutGlobalScopes()
            ->where('school_id', $user->school_id)
            ->with(['parent:id,name', 'teacher:id,name', 'student:id,name']);

        if ($user->user_type === 'parent') {
            $query->where('parent_id', $user->id);
        } elseif ($user->user_type === 'teacher') {
            $query->where(function ($q) use ($user) {
                $q->where('teacher_id', $user->id)->orWhereNull('teacher_id');
            });
        } elseif (!in_array($user->user_type, ['principal', 'school_owner', 'super_admin'], true)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized PTM inbox access.'], 403);
        }

        $items = $query->latest('updated_at')->take(50)->get()->map(fn($m) => [
            'id'             => $m->id,
            'parent_id'      => $m->parent_id,
            'parent_name'    => $m->parent?->name,
            'teacher_id'     => $m->teacher_id,
            'teacher_name'   => $m->teacher?->name ?: $m->recipient_name,
            'student_id'     => $m->student_id,
            'student_name'   => $m->student?->name,
            'subject'        => $m->subject,
            'message'        => $m->message,
            'reply'          => $m->reply,
            'status'         => $m->status,
            'replied_at'     => optional($m->replied_at)->toIso8601String(),
            'updated_at'     => optional($m->updated_at)->toIso8601String(),
        ]);

        return response()->json([
            'ok'   => true,
            'data' => $items,
        ]);
    }

    /**
     * POST /api/v1/ptm/messages
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->user_type !== 'parent') {
            return response()->json(['ok' => false, 'message' => 'Only parents can initiate parent-teacher consultations.'], 403);
        }

        if ($error = $this->validateJson($request, [
            'student_id' => 'required|integer',
            'teacher_id' => 'required|integer',
            'subject'    => 'required|string|min:2|max:120',
            'message'    => 'required|string|min:2|max:1500',
        ])) {
            return $error;
        }

        $student = $this->parentChildQuery($user, $request->integer('student_id'))->first();

        if (!$student) {
            return response()->json(['ok' => false, 'message' => 'You can only message teachers for your linked children.'], 403);
        }

        $msg = PtmAndMessagingService::sendParentMessage(
            $user,
            $student,
            $request->integer('teacher_id'),
            trim((string) $request->input('subject')),
            trim((string) $request->input('message'))
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Consultation message delivered to faculty.',
            'data'    => $msg,
        ], 201);
    }

    /**
     * POST /api/v1/ptm/messages/{id}/reply
     */
    public function replyMessage(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!in_array($user->user_type, ['teacher', 'principal', 'school_owner'], true)) {
            return response()->json(['ok' => false, 'message' => 'Only faculty may reply to PTM messages.'], 403);
        }

        if ($error = $this->validateJson($request, [
            'reply' => 'required|string|min:2|max:1500',
        ])) {
            return $error;
        }

        $msg = PtmAndMessagingService::replyTeacherMessage($user, $id, trim((string) $request->input('reply')));

        return response()->json([
            'ok'      => true,
            'message' => 'Reply delivered.',
            'data'    => $msg,
        ]);
    }

    /**
     * GET /api/v1/ptm/slots
     */
    public function slots(Request $request): JsonResponse
    {
        $user = $request->user();
        $slots = PtmSlot::withoutGlobalScopes()
            ->where('school_id', $user->school_id)
            ->when($user->user_type === 'teacher', fn($q) => $q->where('teacher_id', $user->id))
            ->when($user->user_type === 'parent', fn($q) => $q->where(function ($sub) use ($user) {
                $sub->where('status', 'open')->orWhere('parent_id', $user->id);
            }))
            ->with(['teacher:id,name', 'parent:id,name'])
            ->orderBy('meeting_date')
            ->orderBy('start_time')
            ->take(40)
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $slots,
        ]);
    }

    /**
     * POST /api/v1/ptm/slots/book
     */
    public function bookSlot(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->user_type !== 'parent') {
            return response()->json(['ok' => false, 'message' => 'Only parents can book PTM slots.'], 403);
        }

        if ($error = $this->validateJson($request, [
            'slot_id'    => 'required|integer',
            'student_id' => 'required|integer',
            'notes'      => 'nullable|string|max:500',
        ])) {
            return $error;
        }

        $student = $this->parentChildQuery($user, $request->integer('student_id'))->first();

        if (!$student) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized scholar selection.'], 403);
        }

        try {
            $slot = PtmAndMessagingService::bookSlot(
                $user,
                $student,
                $request->integer('slot_id'),
                $request->input('notes')
            );
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json([
            'ok'      => true,
            'message' => 'PTM consultation slot confirmed.',
            'data'    => $slot,
        ]);
    }
}
