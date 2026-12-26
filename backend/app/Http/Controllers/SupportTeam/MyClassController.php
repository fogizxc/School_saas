<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\MyClass\ClassCreate;
use App\Http\Requests\MyClass\ClassUpdate;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Repositories\MyClassRepo;

class MyClassController extends Controller
{
    protected $my_class;

    public function __construct(MyClassRepo $my_class)
    {
        $this->middleware('teamSA', ['only' => ['index', 'show']]);
        $this->middleware('school_owner', ['except' => ['index', 'show']]);

        $this->my_class = $my_class;
    }

    public function index()
    {
        $d['my_classes'] = $this->my_class->all();
        $d['class_types'] = $this->my_class->getTypes();

        return view('pages.support_team.classes.index', $d);
    }

    public function store(ClassCreate $req)
    {
        $data = $req->only(['name', 'class_type_id', 'pipeline_order', 'next_class_id']);
        $mc = $this->my_class->create($data);

        // Create Default Section
        $s =['my_class_id' => $mc->id,
            'name' => 'A',
            'active' => 1,
            'teacher_id' => NULL,
        ];

        $this->my_class->createSection($s);

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['c'] = $c = $this->my_class->find($id);

        return is_null($c) ? Qs::goWithDanger('classes.index') : view('pages.support_team.classes.edit', $d) ;
    }

    public function update(ClassUpdate $req, $id)
    {
        $c = $this->my_class->find($id);
        if (!$c) {
            abort(404, 'Class not found.');
        }

        $data = $req->only(['name', 'pipeline_order', 'next_class_id']);
        $c->update($data);

        return Qs::jsonUpdateOk();
    }

    public function destroy($id)
    {
        $c = $this->my_class->find($id);
        if (!$c) {
            return back()->with('flash_danger', 'Class not found.');
        }

        if (StudentRecord::where('my_class_id', $c->id)->where('grad', 0)->exists()) {
            return back()->with('flash_danger', 'Cannot delete class with active students enrolled. Reassign or graduate students first.');
        }

        if (Section::where('my_class_id', $c->id)->exists()) {
            return back()->with('flash_danger', 'Cannot delete class that has active sections. Remove or reassign sections first.');
        }

        $c->delete();
        return back()->with('flash_success', __('msg.del_ok'));
    }

}
