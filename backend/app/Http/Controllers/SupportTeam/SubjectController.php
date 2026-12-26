<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Subject\SubjectCreate;
use App\Http\Requests\Subject\SubjectUpdate;
use App\Repositories\MyClassRepo;
use App\Repositories\UserRepo;
use App\Http\Controllers\Controller;
use App\Models\Mark;

class SubjectController extends Controller
{
    protected $my_class, $user;

    public function __construct(MyClassRepo $my_class, UserRepo $user)
    {
        $this->middleware('teamSA', ['except' => ['destroy',] ]);
        $this->middleware('school_owner', ['only' => ['destroy',] ]);

        $this->my_class = $my_class;
        $this->user = $user;
    }

    public function index()
    {
        $d['my_classes'] = $this->my_class->all();
        $d['teachers'] = $this->user->getUserByType('teacher');
        $d['subjects'] = $this->my_class->getAllSubjects();

        return view('pages.support_team.subjects.index', $d);
    }

    public function store(SubjectCreate $req)
    {
        $data = $req->only(['name', 'my_class_id', 'teacher_id', 'slug']);
        $this->my_class->createSubject($data);

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['s'] = $sub = $this->my_class->findSubject($id);
        $d['my_classes'] = $this->my_class->all();
        $d['teachers'] = $this->user->getUserByType('teacher');

        return is_null($sub) ? Qs::goWithDanger('subjects.index') : view('pages.support_team.subjects.edit', $d);
    }

    public function update(SubjectUpdate $req, $id)
    {
        $sub = $this->my_class->findSubject($id);
        if (!$sub) {
            abort(404, 'Subject not found.');
        }

        $data = $req->only(['name', 'my_class_id', 'teacher_id', 'slug']);
        $sub->update($data);

        return Qs::jsonUpdateOk();
    }

    public function destroy($id)
    {
        $sub = $this->my_class->findSubject($id);
        if (!$sub) {
            return back()->with('flash_danger', 'Subject not found.');
        }

        if (Mark::where('subject_id', $sub->id)->exists()) {
            return back()->with('flash_danger', 'Cannot delete subject that has recorded exam marks. Archive or retain it for academic audit compliance.');
        }

        $sub->delete();
        return back()->with('flash_success', __('msg.del_ok'));
    }
}
