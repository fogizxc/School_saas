<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Exam\ExamCreate;
use App\Http\Requests\Exam\ExamUpdate;
use App\Repositories\ExamRepo;
use App\Http\Controllers\Controller;

class ExamController extends Controller
{
    protected $exam;

    public function __construct(ExamRepo $exam)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && (Qs::userIsPrincipal() || Qs::userIsSuperAdmin() || Qs::userIsSoftwareOwner())) {
                return $next($request);
            }
            abort(403, 'Examination governance is exclusively controlled by the Principal.');
        });

        $this->exam = $exam;
    }

    public function index()
    {
        $d['exams'] = $this->exam->all();
        return view('pages.support_team.exams.index', $d);
    }

    public function store(ExamCreate $req)
    {
        $data = $req->only(['name', 'term', 'category', 'is_final', 'assessment_weight', 'theory_weight', 'pass_percentage']);
        $data['year'] = Qs::getSetting('current_session');
        $data['category'] = $req->input('category', 'term_exam');
        $data['is_final'] = (bool) $req->input('is_final', false);
        $data['assessment_weight'] = (int) $req->input('assessment_weight', 40);
        $data['theory_weight'] = (int) $req->input('theory_weight', 60);
        $data['pass_percentage'] = (int) $req->input('pass_percentage', 33);

        $this->exam->create($data);
        return back()->with('flash_success', __('msg.store_ok'));
    }

    public function edit($id)
    {
        $d['ex'] = $this->exam->find($id);
        return is_null($d['ex']) ? Qs::goWithDanger('exams.index') : view('pages.support_team.exams.edit', $d);
    }

    public function update(ExamUpdate $req, $id)
    {
        $data = $req->only(['name', 'term', 'category', 'is_final', 'assessment_weight', 'theory_weight', 'pass_percentage']);
        if ($req->has('is_final')) {
            $data['is_final'] = (bool) $req->input('is_final');
        }

        $this->exam->update($id, $data);
        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function destroy($id)
    {
        $this->exam->delete($id);
        return back()->with('flash_success', __('msg.del_ok'));
    }
}
