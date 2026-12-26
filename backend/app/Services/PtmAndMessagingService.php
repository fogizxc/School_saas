<?php

namespace App\Services;

use App\Models\ParentTeacherMessage;
use App\Models\PtmSlot;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Illuminate\Support\Facades\DB;

class PtmAndMessagingService
{
    /**
     * Resolve authorized teachers (Class Teacher + Subject Instructors) for a scholar within their school.
     */
    public static function getTeachersForStudent(StudentRecord $student)
    {
        $schoolId = (int) $student->school_id;
        $teacherIds = collect();

        if ($student->section && $student->section->teacher_id) {
            $teacherIds->push((int) $student->section->teacher_id);
        }

        if ($student->my_class_id) {
            $subjectTeacherIds = Subject::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('my_class_id', $student->my_class_id)
                ->whereNotNull('teacher_id')
                ->pluck('teacher_id');
            $teacherIds = $teacherIds->merge($subjectTeacherIds);
        }

        $ids = $teacherIds->filter()->unique()->values()->all();

        $query = User::where('school_id', $schoolId)->where('user_type', 'teacher');
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }

        return $query->orderBy('name')->get();
    }

    public static function sendParentMessage(User $parent, StudentRecord $student, int $teacherId, string $subject, string $body): ParentTeacherMessage
    {
        $schoolId = (int) ($student->school_id ?: $parent->school_id);
        $teacher = User::where('school_id', $schoolId)
            ->where('user_type', 'teacher')
            ->findOrFail($teacherId);

        return ParentTeacherMessage::create([
            'school_id'      => $schoolId,
            'parent_id'      => $parent->id,
            'teacher_id'     => $teacher->id,
            'student_id'     => $student->user_id ?: $student->id,
            'recipient_name' => $teacher->name,
            'subject'        => $subject,
            'message'        => $body,
            'status'         => 'unread',
        ]);
    }

    public static function replyTeacherMessage(User $teacher, int $messageId, string $replyText): ParentTeacherMessage
    {
        $schoolId = (int) (TenantContext::getSchoolId() ?: $teacher->school_id);
        $msg = ParentTeacherMessage::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id)->orWhereNull('teacher_id');
            })
            ->findOrFail($messageId);

        $msg->update([
            'teacher_id' => $teacher->id,
            'reply'      => $replyText,
            'status'     => 'replied',
            'replied_at' => now(),
        ]);

        return $msg;
    }

    public static function createSlot(User $teacher, array $data): PtmSlot
    {
        $schoolId = (int) (TenantContext::getSchoolId() ?: $teacher->school_id);
        return PtmSlot::create([
            'school_id'    => $schoolId,
            'teacher_id'   => $teacher->id,
            'meeting_date' => $data['meeting_date'],
            'start_time'   => $data['start_time'],
            'end_time'     => $data['end_time'],
            'mode'         => $data['mode'] ?? 'in_person',
            'status'       => 'open',
            'meeting_link' => $data['meeting_link'] ?? null,
            'notes'        => $data['notes'] ?? null,
        ]);
    }

    public static function bookSlot(User $parent, StudentRecord $student, int $slotId, ?string $notes = null): PtmSlot
    {
        $schoolId = (int) ($student->school_id ?: $parent->school_id);

        return DB::transaction(function () use ($schoolId, $parent, $student, $slotId, $notes) {
            $slot = PtmSlot::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->lockForUpdate()
                ->findOrFail($slotId);

            if ($slot->status !== 'open' || $slot->parent_id !== null) {
                throw new \RuntimeException('This PTM time slot has already been booked by another parent.');
            }

            $slot->update([
                'parent_id'         => $parent->id,
                'student_record_id' => $student->id,
                'status'            => 'booked',
                'notes'             => $notes ?: $slot->notes,
            ]);

            return $slot->fresh();
        });
    }

    public static function cancelParentBooking(User $parent, int $slotId): PtmSlot
    {
        $schoolId = (int) (TenantContext::getSchoolId() ?: $parent->school_id);

        return DB::transaction(function () use ($schoolId, $parent, $slotId) {
            $slot = PtmSlot::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('parent_id', $parent->id)
                ->lockForUpdate()
                ->findOrFail($slotId);

            $slot->update([
                'parent_id'         => null,
                'student_record_id' => null,
                'status'            => 'open',
            ]);

            return $slot->fresh();
        });
    }
}
