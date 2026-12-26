<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Mark;
use App\Models\StudentRecord;
use App\Repositories\MyClassRepo;
use App\Repositories\StudentRepo;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    protected $my_class, $student;

    public function __construct(MyClassRepo $my_class, StudentRepo $student)
    {
        $this->middleware('teamSA');

        $this->my_class = $my_class;
        $this->student = $student;
    }

    protected function resolveActiveSchoolId(): ?int
    {
        return TenantContext::getSchoolId() ?: auth()->user()?->school_id;
    }

    public function promotion($fc = NULL, $fs = NULL, $tc = NULL, $ts = NULL)
    {
        $d['old_year'] = Qs::getSetting('current_session');
        $d['new_year'] = Qs::getNextSession();
        $d['my_classes'] = $this->my_class->all();
        $d['sections'] = $this->my_class->getAllSections();
        $d['selected'] = false;

        if($fc && $fs && $tc && $ts){
            $d['selected'] = true;
            $d['fc'] = $fc;
            $d['fs'] = $fs;
            $d['tc'] = $tc;
            $d['ts'] = $ts;
            $d['students'] = $sts = $this->student->getRecord(['my_class_id' => $fc, 'section_id' => $fs, 'session' => $d['old_year']])->get();

            if($sts->count() < 1){
                return redirect()->route('students.promotion')->with('flash_success', __('msg.nstp'));
            }
        }

        return view('pages.support_team.students.promotion.index', $d);
    }

    public function selector(Request $req)
    {
        return redirect()->route('students.promotion', [$req->fc, $req->fs, $req->tc, $req->ts]);
    }

    public function promote(Request $req, $fc, $fs, $tc, $ts)
    {
        $oy = Qs::getSetting('current_session');
        $ny = Qs::getNextSession();
        $schoolId = $this->resolveActiveSchoolId();
        $students = StudentRecord::where('my_class_id', $fc)
            ->where('section_id', $fs)
            ->where('session', $oy)
            ->where('grad', 0)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->with('user')
            ->get()
            ->sortBy('user.name');

        if ($students->count() < 1) {
            return redirect()->route('students.promotion')->with('flash_danger', __('msg.srnf'));
        }

        foreach ($students as $st) {
            $p = $req->input('p-' . $st->id);
            $d = match ($p) {
                'P' => ['my_class_id' => $tc, 'section_id' => $ts, 'session' => $ny, 'grad' => 0, 'grad_date' => null],
                'D' => ['my_class_id' => $fc, 'section_id' => $fs, 'session' => $ny],
                'G' => ['my_class_id' => $fc, 'section_id' => $fs, 'grad' => 1, 'grad_date' => $oy],
                default => null,
            };
            if ($d === null) {
                continue;
            }

            $this->student->updateRecord($st->id, $d);

            $promote = [
                'from_class' => $fc,
                'from_section' => $fs,
                'grad' => ($p === 'G') ? 1 : 0,
                'to_class' => in_array($p, ['D', 'G']) ? $fc : $tc,
                'to_section' => in_array($p, ['D', 'G']) ? $fs : $ts,
                'student_id' => $st->user_id,
                'from_session' => $oy,
                'to_session' => $ny,
                'status' => $p,
            ];

            $this->student->createPromotion($promote);
        }
        return redirect()->route('students.promotion')->with('flash_success', __('msg.update_ok'));
    }

    public function manage()
    {
        $data['promotions'] = $this->student->getAllPromotions();
        $data['old_year'] = Qs::getCurrentSession();
        $data['new_year'] = Qs::getNextSession();

        return view('pages.support_team.students.promotion.reset', $data);
    }

    public function reset($promotion_id)
    {
        $this->reset_single($promotion_id);

        return redirect()->route('students.promotion_manage')->with('flash_success', __('msg.update_ok'));
    }

    public function reset_all()
    {
        $next_session = Qs::getNextSession();
        $where = ['from_session' => Qs::getCurrentSession(), 'to_session' => $next_session];
        $proms = $this->student->getPromotions($where);

        if ($proms->count()){
          foreach ($proms as $prom){
              $this->reset_single($prom->id);

              // Delete Marks if Already Inserted for New Session
              $this->delete_old_marks($prom->student_id, $next_session);
          }
        }

        return Qs::jsonUpdateOk();
    }

    protected function delete_old_marks($student_id, $year)
    {
        Mark::where(['student_id' => $student_id, 'year' => $year])->delete();
    }

    protected function reset_single($promotion_id)
    {
        $prom = $this->student->findPromotion($promotion_id);
        if (!$prom) {
            return;
        }

        $schoolId = $this->resolveActiveSchoolId();
        if ($prom->school_id && $schoolId && (int) $prom->school_id !== (int) $schoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Cannot reset another school promotion record.');
        }

        $sr = StudentRecord::withoutGlobalScopes()
            ->where('user_id', $prom->student_id)
            ->when($prom->school_id ?: $schoolId, fn($q, $sid) => $q->where('school_id', $sid))
            ->first();

        if ($sr) {
            $sr->update([
                'my_class_id' => $prom->from_class,
                'section_id' => $prom->from_section,
                'session' => $prom->from_session,
                'grad' => 0,
                'grad_date' => null,
            ]);
        }

        return $this->student->deletePromotion($promotion_id);
    }
}
