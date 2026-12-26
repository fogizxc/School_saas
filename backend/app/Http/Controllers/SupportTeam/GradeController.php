<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Grade\GradeCreate;
use App\Http\Requests\Grade\GradeUpdate;
use App\Repositories\ExamRepo;
use App\Http\Controllers\Controller;
use App\Repositories\MyClassRepo;

class GradeController extends Controller
{
    protected $exam, $my_class;

    public function __construct(ExamRepo $exam, MyClassRepo $my_class)
    {
        $this->exam = $exam;
        $this->my_class = $my_class;

        $this->middleware('teamSA', ['except' => ['destroy',] ]);
        $this->middleware('school_owner', ['only' => ['destroy',] ]);
    }

    public function index()
    {
         $d['grades'] = $this->exam->allGrades();
         $d['class_types'] = $this->my_class->getTypes();
        return view('pages.support_team.grades.index', $d);
    }

    public function store(GradeCreate $req)
    {
        $data = $req->only(['name', 'class_type_id', 'mark_from', 'mark_to', 'remark']);

        $this->exam->createGrade($data);
        return back()->with('flash_success', __('msg.store_ok'));
    }

    public function edit($id)
    {
        $d['class_types'] = $this->my_class->getTypes();
        $d['gr'] = $this->exam->findGrade($id);
        return is_null($d['gr']) ? Qs::goWithDanger('grades.index') : view('pages.support_team.grades.edit', $d);
    }

    public function update(GradeUpdate $req, $id)
    {
        $gr = $this->exam->findGrade($id);
        if (!$gr) {
            abort(404, 'Grade not found.');
        }

        $data = $req->only(['name', 'class_type_id', 'mark_from', 'mark_to', 'remark']);
        $gr->update($data);

        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function destroy($id)
    {
        $gr = $this->exam->findGrade($id);
        if (!$gr) {
            return back()->with('flash_danger', 'Grade not found.');
        }
        $gr->delete();
        return back()->with('flash_success', __('msg.del_ok'));
    }
}
