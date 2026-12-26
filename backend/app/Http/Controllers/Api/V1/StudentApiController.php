<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Mark;
use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Models\TimeTableRecord;
use App\Services\StudentMarksheetDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudentApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'student']);
    }

    protected function currentStudentRecord(Request $request, array $with = []): ?StudentRecord
    {
        return StudentRecord::where('user_id', $request->user()->id)
            ->when($with, fn ($q) => $q->with($with))
            ->first();
    }

    /**
     * GET /api/v1/student/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $sr = $this->currentStudentRecord($request, ['my_class', 'section']);

        $feesDue = PaymentRecord::where('student_id', $user->id)
            ->where('paid', false)
            ->sum('balance');

        return response()->json([
            'ok'   => true,
            'data' => [
                'student' => [
                    'id'       => $user->id,
                    'name'     => $user->name,
                    'email'    => $user->email,
                    'adm_no'   => $sr ? $sr->adm_no : null,
                    'class'    => $sr && $sr->my_class ? $sr->my_class->name : null,
                    'section'  => $sr && $sr->section ? $sr->section->name : null,
                ],
                'fees_due'     => $feesDue,
                'current_session' => Qs::getCurrentSession(),
            ],
        ]);
    }

    /**
     * GET /api/v1/student/grades
     */
    public function grades(Request $request): JsonResponse
    {
        $user = $request->user();
        $sr = $this->currentStudentRecord($request);
        $schoolId = $sr?->school_id ?: $user->school_id;

        if (!StudentMarksheetDataService::isSessionResultReleased($schoolId)) {
            return response()->json([
                'ok'       => false,
                'released' => false,
                'message'  => 'Term Examination Results Locked: Official marks are pending Principal moderation release.',
            ], 403);
        }

        $marks = Mark::where('student_id', $user->id)
            ->with(['subject', 'exam', 'grade'])
            ->latest()
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $marks,
        ]);
    }

    /**
     * GET /api/v1/student/timetable
     */
    public function timetable(Request $request): JsonResponse
    {
        $sr = $this->currentStudentRecord($request);

        $schedule = [];
        if ($sr) {
            $schedule = TimeTableRecord::where('my_class_id', $sr->my_class_id)
                ->with([
                    'my_class',
                    'exam',
                    'tt_entries' => function ($q) {
                        $q->orderBy('day')
                          ->orderBy('exam_date')
                          ->orderBy('timestamp_from')
                          ->with(['subject.teacher:id,name', 'time_slot']);
                    },
                ])
                ->get()
                ->map(function ($record) {
                    $payload = $record->toArray();
                    $payload['entries'] = $record->tt_entries->map(function ($entry) {
                        return [
                            'id'             => $entry->id,
                            'day'            => $entry->day,
                            'exam_date'      => $entry->exam_date,
                            'subject_id'     => $entry->subject_id,
                            'subject_name'   => $entry->subject?->name,
                            'teacher_name'   => $entry->subject?->teacher?->name,
                            'time_from'      => $entry->time_slot?->time_from,
                            'time_to'        => $entry->time_slot?->time_to,
                            'time_range'     => $entry->time_slot?->full,
                            'timestamp_from' => $entry->timestamp_from,
                            'timestamp_to'   => $entry->timestamp_to,
                        ];
                    })->values();

                    return $payload;
                });
        }

        return response()->json([
            'ok'   => true,
            'data' => $schedule,
        ]);
    }

    /**
     * GET /api/v1/student/fees
     */
    public function fees(Request $request): JsonResponse
    {
        $user = $request->user();

        $records = PaymentRecord::where('student_id', $user->id)
            ->with(['payment', 'receipt'])
            ->latest()
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    /**
     * GET /api/v1/student/assignments
     */
    public function assignments(Request $request): JsonResponse
    {
        $user = $request->user();
        $sr = $this->currentStudentRecord($request);

        if (!$sr) {
            return response()->json(['ok' => true, 'data' => []]);
        }

        $assignments = Assignment::where('my_class_id', $sr->my_class_id)
            ->where(function ($q) use ($sr) {
                $q->whereNull('section_id')->orWhere('section_id', $sr->section_id);
            })
            ->with(['teacher:id,name,email', 'submissions' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }])
            ->latest('due_date')
            ->get()
            ->map(function ($assignment) {
                $sub = $assignment->submissions->first();
                return [
                    'id'           => $assignment->id,
                    'title'        => $assignment->title,
                    'subject'      => $assignment->subject_name,
                    'due_date'     => $assignment->due_date ? $assignment->due_date->toDateString() : null,
                    'status'       => $sub ? $sub->status : ($assignment->due_date && $assignment->due_date->isPast() ? 'overdue' : 'pending'),
                    'description'  => $assignment->instructions,
                    'points'       => $assignment->points,
                    'submission'   => $sub ? [
                        'id'           => $sub->id,
                        'submitted_at' => $sub->submitted_at ? $sub->submitted_at->toIso8601String() : null,
                        'score'        => $sub->score,
                        'grade'        => $sub->grade,
                        'feedback'     => $sub->feedback,
                    ] : null,
                ];
            });

        return response()->json([
            'ok'   => true,
            'data' => $assignments,
        ]);
    }

    /**
     * POST /api/v1/student/assignments/submit
     */
    public function submitAssignment(Request $request): JsonResponse
    {
        $user = $request->user();
        $sr = $this->currentStudentRecord($request);

        if (!$sr) {
            return response()->json(['ok' => false, 'message' => 'Student record not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'assignment_id' => 'required|integer',
            'notes'         => 'nullable|string|max:2000',
            'file'          => 'nullable|file|mimes:pdf,doc,docx,jpg,png,zip|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $assignment = Assignment::where('id', $request->assignment_id)
            ->where('my_class_id', $sr->my_class_id)
            ->where(function ($q) use ($sr) {
                $q->whereNull('section_id')->orWhere('section_id', $sr->section_id);
            })
            ->first();

        if (!$assignment) {
            return response()->json(['ok' => false, 'message' => 'Assignment not found or not assigned to your class.'], 404);
        }

        $filePath = null;
        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            $file = $request->file('file');
            $fileName = 'sub_' . $assignment->id . '_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('private/student_submissions/' . ($assignment->school_id ?: $user->school_id), $fileName, 'local');
        }

        $submission = AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id'    => $user->id,
            ],
            [
                'school_id'    => $assignment->school_id ?: $user->school_id,
                'notes'        => $request->input('notes'),
                'file_path'    => $filePath,
                'submitted_at' => now(),
                'status'       => 'submitted',
            ]
        );

        return response()->json([
            'ok'         => true,
            'message'    => 'Assignment submitted successfully.',
            'submission' => [
                'id'           => $submission->id,
                'status'       => $submission->status,
                'submitted_at' => $submission->submitted_at->toIso8601String(),
            ],
        ]);
    }
}
