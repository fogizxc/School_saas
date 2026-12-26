<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Section\SectionCreate;
use App\Http\Requests\Section\SectionUpdate;
use App\Repositories\MyClassRepo;
use App\Http\Controllers\Controller;
use App\Repositories\UserRepo;
use App\Models\StudentRecord;

class SectionController extends Controller
{
    protected $my_class, $user;

    public function __construct(MyClassRepo $my_class, UserRepo $user)
    {
        $this->middleware('teamSA', ['only' => ['index', 'show']]);
        $this->middleware('school_owner', ['except' => ['index', 'show']]);

        $this->my_class = $my_class;
        $this->user = $user;
    }

    public function index()
    {
        $d['my_classes'] = $this->my_class->all();
        $d['sections'] = $this->my_class->getAllSections();
        $d['teachers'] = $this->user->getUserByType('teacher');

        return view('pages.support_team.sections.index', $d);
    }

    public function store(SectionCreate $req)
    {
        $data = $req->only(['name', 'my_class_id', 'teacher_id', 'active']);
        $this->my_class->createSection($data);

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['s'] = $s = $this->my_class->findSection($id);
        $d['teachers'] = $this->user->getUserByType('teacher');

        return is_null($s) ? Qs::goWithDanger('sections.index') :view('pages.support_team.sections.edit', $d);
    }

    public function update(SectionUpdate $req, $id)
    {
        $s = $this->my_class->findSection($id);
        if (!$s) {
            abort(404, 'Section not found.');
        }

        $data = $req->only(['name', 'teacher_id']);
        $s->update($data);

        return Qs::jsonUpdateOk();
    }

    public function destroy($id)
    {
        $s = $this->my_class->findSection($id);
        if (!$s) {
            return back()->with('flash_danger', 'Section not found.');
        }

        if($this->my_class->isActiveSection($id)){
            return back()->with('pop_warning', 'Every class must have a default section, You Cannot Delete It');
        }

        if (StudentRecord::where('section_id', $s->id)->where('grad', 0)->exists()) {
            return back()->with('flash_danger', 'Cannot delete section with active students enrolled. Reassign students first.');
        }

        $s->delete();
        return back()->with('flash_success', __('msg.del_ok'));
    }

}
