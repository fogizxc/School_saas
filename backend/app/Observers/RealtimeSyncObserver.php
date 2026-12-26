<?php

namespace App\Observers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\ClassFeeStructure;
use App\Models\Exam;
use App\Models\FeeStructureInstalment;
use App\Models\GatewayOrder;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Notice;
use App\Models\ParentTeacherMessage;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\Promotion;
use App\Models\PtmSlot;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StaffLeaveRequest;
use App\Models\StaffPayslip;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\TeacherAttendance;
use App\Models\TermResultRelease;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\Models\TimetableSubstitution;
use App\Services\RealtimeSyncService;
use Illuminate\Database\Eloquent\Model;

class RealtimeSyncObserver
{
    /** @var array<class-string<Model>, string> */
    public const MODEL_DOMAINS = [
        Notice::class                  => 'notices',
        PrincipalAnnouncement::class   => 'announcements',
        StudentDailyAttendance::class  => 'attendance',
        AttendanceExcuse::class        => 'attendance',
        Mark::class                    => 'marks',
        Exam::class                    => 'marks',
        TermResultRelease::class       => 'marks',
        Payment::class                 => 'fees',
        PaymentRecord::class           => 'fees',
        Receipt::class                 => 'fees',
        GatewayOrder::class            => 'fees',
        ClassFeeStructure::class       => 'fees',
        FeeStructureInstalment::class  => 'fees',
        ParentTeacherMessage::class    => 'ptm',
        PtmSlot::class                 => 'ptm',
        Assignment::class              => 'assignments',
        AssignmentSubmission::class    => 'assignments',
        TimeTable::class               => 'timetable',
        TimeTableRecord::class         => 'timetable',
        TimetableSubstitution::class   => 'timetable',
        Book::class                    => 'library',
        BookRequest::class             => 'library',
        StudentRecord::class           => 'academics',
        Promotion::class               => 'academics',
        MyClass::class                 => 'academics',
        Section::class                 => 'academics',
        School::class                  => 'governance',
        Setting::class                 => 'governance',
        StaffLeaveRequest::class       => 'governance',
        TeacherAttendance::class       => 'governance',
        StaffPayslip::class            => 'governance',
    ];

    public static function registerAll(): void
    {
        foreach (array_keys(self::MODEL_DOMAINS) as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::observe(self::class);
            }
        }
    }

    public function created(Model $model): void
    {
        $this->emit($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->emit($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->emit($model, 'deleted');
    }

    protected function emit(Model $model, string $action): void
    {
        $domain = self::MODEL_DOMAINS[$model::class] ?? 'campus';
        RealtimeSyncService::emitForModel($model, $domain, $action);
    }
}
