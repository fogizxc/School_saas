<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\TimeTable\TSRequest;
use App\Http\Requests\TimeTable\TTRecordRequest;
use App\Http\Requests\TimeTable\TTRequest;
use App\Models\Exam;
use App\Models\MyClass;
use App\Models\Subject;
use App\Models\TimeTable;
use App\Repositories\ExamRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\TimeTableRepo;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class TimeTableController extends Controller
{
    protected $tt, $my_class, $exam, $year;

    public function __construct(TimeTableRepo $tt, MyClassRepo $mc, ExamRepo $exam)
    {
        $this->middleware('auth');
        $this->tt = $tt;
        $this->my_class = $mc;
        $this->exam = $exam;
        $this->year = Qs::getCurrentSession();
    }

    protected function resolveActiveSchoolId(): ?int
    {
        return TenantContext::getSchoolId() ?: auth()->user()?->school_id;
    }

    protected function authorizeRecordForSchool($ttrId)
    {
        $ttr = $this->tt->findRecord($ttrId);
        $schoolId = $this->resolveActiveSchoolId();
        if (!$ttr || ($schoolId && $ttr->school_id && (int) $ttr->school_id !== (int) $schoolId && !Qs::userIsSuperAdmin())) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized timetable access.');
        }

        return $ttr;
    }

    protected function assertAuthorizedTimeSlot($tsId, ?int $schoolId, string $message = 'TENANT SECURITY VIOLATION: Unauthorized time slot access.', bool $allowSuperAdmin = true)
    {
        $tms = $this->tt->findTimeSlot($tsId);
        $mismatch = $schoolId && $tms?->school_id && (int) $tms->school_id !== (int) $schoolId;
        if (!$tms || ($mismatch && (!$allowSuperAdmin || !Qs::userIsSuperAdmin()))) {
            abort(403, $message);
        }

        return $tms;
    }

    protected function buildTimetableEntryPayload(Request $req, $tms): array
    {
        $data = $req->only(['ttr_id', 'ts_id', 'exam_date', 'day', 'subject_id']);
        $d_date = $req->exam_date ?? $req->day;
        $data['timestamp_from'] = strtotime($d_date.' '.$tms->time_from);
        $data['timestamp_to'] = strtotime($d_date.' '.$tms->time_to);

        return $data;
    }

    protected function findTeacherConflictMessage(Request $req, array $data, ?Subject $subject, ?int $schoolId, ?int $excludeTtId = null): ?string
    {
        if (!$subject || !$subject->teacher_id) {
            return null;
        }

        $conflict = TimeTable::when($excludeTtId !== null, fn ($q) => $q->where('id', '!=', $excludeTtId))
            ->where(function ($q) use ($req) {
                if (!empty($req->exam_date)) {
                    $q->where('exam_date', $req->exam_date);
                } else {
                    $q->where('day', $req->day);
                }
            })
            ->where(function ($q) use ($req, $data) {
                $q->where('ts_id', $req->ts_id)
                    ->orWhere(function ($overlap) use ($data) {
                        $overlap->where('timestamp_from', '<', $data['timestamp_to'])
                            ->where('timestamp_to', '>', $data['timestamp_from']);
                    });
            })
            ->whereHas('tt_record', fn ($q) => $q->when($schoolId, fn ($sq) => $sq->where('school_id', $schoolId)))
            ->whereHas('subject', fn ($q) => $q->where('teacher_id', $subject->teacher_id))
            ->with(['subject.teacher', 'tt_record.my_class'])
            ->first();

        if (!$conflict) {
            return null;
        }

        $tName = $conflict->subject->teacher->name ?? 'Faculty member';
        $cName = $conflict->tt_record->my_class->name ?? 'another class';

        return "SCHEDULING CONFLICT: {$tName} is already assigned to teach {$conflict->subject->name} in {$cName} during this time interval.";
    }

    protected function buildTimeSlotPayload(TSRequest $req): array
    {
        $data = $req->only(['ttr_id', 'hour_from', 'min_from', 'meridian_from', 'hour_to', 'min_to', 'meridian_to']);
        $data['time_from'] = $tf = $req->hour_from.':'.$req->min_from.' '.$req->meridian_from;
        $data['time_to'] = $tt = $req->hour_to.':'.$req->min_to.' '.$req->meridian_to;
        $data['timestamp_from'] = strtotime($tf);
        $data['timestamp_to'] = strtotime($tt);
        $data['full'] = $tf.' - '.$tt;

        return $data;
    }

    protected function buildRecordDisplayData($ttr, $ttrId): array
    {
        $d_time = [];
        $d['ttr'] = $ttr;
        $d['ttr_id'] = $ttrId;
        $d['my_class'] = $this->my_class->find($ttr->my_class_id);
        $d['time_slots'] = $tms = $this->tt->getTimeSlotByTTR($ttrId);
        $d['tts'] = $tts = $this->tt->getTimeTable(['ttr_id' => $ttrId]);

        if ($ttr->exam_id) {
            $d['exam_id'] = $ttr->exam_id;
            $d['exam'] = $this->exam->find($ttr->exam_id);
            $d['days'] = $days = $tts->unique('exam_date')->pluck('exam_date');
            $d_date = 'exam_date';
        } else {
            $d['days'] = $days = $tts->unique('day')->pluck('day');
            $d_date = 'day';
        }

        foreach ($days as $day) {
            foreach ($tms as $tm) {
                $d_time[] = [
                    'day' => $day,
                    'time' => $tm->full,
                    'subject' => $tts->where('ts_id', $tm->id)->where($d_date, $day)->first()->subject->name ?? null,
                ];
            }
        }

        $d['d_time'] = collect($d_time);

        return $d;
    }

    protected function assertClassAndOptionalExamOwned(Request $req, ?int $schoolId): void
    {
        MyClass::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->findOrFail($req->my_class_id);
        if ($req->filled('exam_id')) {
            Exam::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->findOrFail($req->exam_id);
        }
    }

    public function index()
    {
        $d['exams'] = $this->exam->getExam(['year' => $this->year]);
        $d['my_classes'] = $this->my_class->all();
        $d['tt_records'] = $this->tt->getAllRecords();

        return view('pages.support_team.timetables.index', $d);
    }

    public function manage($ttr_id)
    {
        $d['ttr_id'] = $ttr_id;
        $d['ttr'] = $ttr = $this->authorizeRecordForSchool($ttr_id);
        $d['time_slots'] = $this->tt->getTimeSlotByTTR($ttr_id);
        $d['ts_existing'] = $this->tt->getExistingTS($ttr_id);
        $d['subjects'] = $this->my_class->getSubject(['my_class_id' => $ttr->my_class_id])->get();
        $d['my_class'] = $this->my_class->find($ttr->my_class_id);

        if($ttr->exam_id){
            $d['exam_id'] = $ttr->exam_id;
            $d['exam'] = $this->exam->find($ttr->exam_id);
        }

        $d['tts'] = $this->tt->getTimeTable(['ttr_id' => $ttr_id]);

        return view('pages.support_team.timetables.manage', $d);
    }

    public function store(TTRequest $req)
    {
        $ttr = $this->authorizeRecordForSchool($req->ttr_id);
        $schoolId = $this->resolveActiveSchoolId() ?: $ttr->school_id;
        $tms = $this->assertAuthorizedTimeSlot($req->ts_id, $schoolId, 'TENANT SECURITY VIOLATION: Unauthorized time slot.', false);
        $subject = Subject::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->findOrFail($req->subject_id);

        $data = $this->buildTimetableEntryPayload($req, $tms);
        $data['school_id'] = $schoolId;

        if ($conflictMsg = $this->findTeacherConflictMessage($req, $data, $subject, $this->resolveActiveSchoolId())) {
            if ($req->ajax()) {
                return response()->json(['ok' => false, 'msg' => $conflictMsg], 422);
            }
            return back()->with('flash_danger', $conflictMsg);
        }

        $this->tt->create($data);

        return Qs::jsonStoreOk();
    }

    public function update(TTRequest $req, $tt_id)
    {
        $ttr = $this->authorizeRecordForSchool($req->ttr_id);
        $schoolId = $this->resolveActiveSchoolId() ?: $ttr->school_id;
        TimeTable::where('id', $tt_id)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->firstOrFail();
        $tms = $this->assertAuthorizedTimeSlot($req->ts_id, $schoolId, 'TENANT SECURITY VIOLATION: Unauthorized time slot.', false);
        $subject = Subject::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->findOrFail($req->subject_id);

        $data = $this->buildTimetableEntryPayload($req, $tms);

        if ($conflictMsg = $this->findTeacherConflictMessage($req, $data, $subject, $this->resolveActiveSchoolId(), (int) $tt_id)) {
            return back()->with('flash_danger', $conflictMsg);
        }

        $this->tt->update($tt_id, $data);

        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function delete($tt_id)
    {
        $schoolId = $this->resolveActiveSchoolId();
        $tt = TimeTable::where('id', $tt_id)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->firstOrFail();
        $this->tt->delete($tt->id);

        return back()->with('flash_success', __('msg.delete_ok'));
    }

    /*********** TIME SLOTS *************/

    public function store_time_slot(TSRequest $req)
    {
        $this->authorizeRecordForSchool($req->ttr_id);
        $data = $this->buildTimeSlotPayload($req);
        $data['school_id'] = $this->resolveActiveSchoolId();

        if ($data['time_from'] == $data['time_to']) {
            return response()->json(['msg' => __('msg.invalid_time_slot'), 'ok' => false]);
        }

        $this->tt->createTimeSlot($data);

        return Qs::jsonStoreOk();
    }

    public function use_time_slot(Request $req, $ttr_id)
    {
        $this->validate($req, ['ttr_id' => 'required'], [], ['ttr_id' => 'TimeTable Record']);
        $this->authorizeRecordForSchool($ttr_id);
        $this->authorizeRecordForSchool($req->ttr_id);

        $this->tt->deleteTimeSlots(['ttr_id' => $ttr_id]);
        $time_slots = $this->tt->getTimeSlotByTTR($req->ttr_id)->toArray();

        foreach($time_slots as $ts){
            unset($ts['id'], $ts['created_at'], $ts['updated_at']);
            $ts['ttr_id'] = $ttr_id;
            $this->tt->createTimeSlot($ts);
        }

        return redirect()->route('ttr.manage', $ttr_id)->with('flash_success', __('msg.update_ok'));

    }

    public function edit_time_slot($ts_id)
    {
        $d['tms'] = $this->assertAuthorizedTimeSlot($ts_id, $this->resolveActiveSchoolId());

        return view('pages.support_team.timetables.time_slots.edit', $d);
    }

    public function update_time_slot(TSRequest $req, $ts_id)
    {
        $this->authorizeRecordForSchool($req->ttr_id);
        $this->assertAuthorizedTimeSlot($ts_id, $this->resolveActiveSchoolId(), 'TENANT SECURITY VIOLATION: Unauthorized time slot update.');
        $data = $this->buildTimeSlotPayload($req);

        if ($data['time_from'] == $data['time_to']) {
            return back()->with('flash_danger', __('msg.invalid_time_slot'));
        }

        $this->tt->updateTimeSlot($ts_id, $data);

        return redirect()->route('ttr.manage', $req->ttr_id)->with('flash_success', __('msg.update_ok'));
    }

    public function delete_time_slot($ts_id)
    {
        $this->assertAuthorizedTimeSlot($ts_id, $this->resolveActiveSchoolId(), 'TENANT SECURITY VIOLATION: Unauthorized time slot deletion.');
        $this->tt->deleteTimeSlot($ts_id);

        return back()->with('flash_success', __('msg.delete_ok'));
    }


    /*********** RECORDS *************/

    public function edit_record($ttr_id)
    {
        $d['ttr'] = $ttr = $this->authorizeRecordForSchool($ttr_id);
        $d['exams'] = $this->exam->getExam(['year' => $ttr->year]);
        $d['my_classes'] = $this->my_class->all();

        return view('pages.support_team.timetables.edit', $d);
    }

    public function show_record($ttr_id)
    {
        $ttr = $this->authorizeRecordForSchool($ttr_id);

        return view('pages.support_team.timetables.show', $this->buildRecordDisplayData($ttr, $ttr_id));
    }

    public function print_record($ttr_id)
    {
        $ttr = $this->tt->findRecord($ttr_id);
        $d = $this->buildRecordDisplayData($ttr, $ttr_id);
        $d['s'] = Qs::getSettingsMap($ttr?->school_id ? (int) $ttr->school_id : null);

        return view('pages.support_team.timetables.print', $d);
    }

    public function store_record(TTRecordRequest $req)
    {
        $schoolId = $this->resolveActiveSchoolId();
        $this->assertClassAndOptionalExamOwned($req, $schoolId);

        $data = $req->only(['name', 'my_class_id', 'exam_id']);
        $data['school_id'] = $schoolId;
        $data['year'] = $this->year;
        $this->tt->createRecord($data);

        return Qs::jsonStoreOk();
    }

    public function update_record(TTRecordRequest $req, $id)
    {
        $this->authorizeRecordForSchool($id);
        $this->assertClassAndOptionalExamOwned($req, $this->resolveActiveSchoolId());

        $this->tt->updateRecord($id, $req->only(['name', 'my_class_id', 'exam_id']));

        return Qs::jsonUpdateOk();
    }

    public function delete_record($ttr_id)
    {
        $this->authorizeRecordForSchool($ttr_id);
        $this->tt->deleteRecord($ttr_id);
        return back()->with('flash_success', __('msg.delete_ok'));
    }
}
