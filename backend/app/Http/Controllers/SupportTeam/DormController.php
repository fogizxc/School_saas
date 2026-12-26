<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dorm\DormCreate;
use App\Http\Requests\Dorm\DormUpdate;
use App\Models\Dorm;
use App\Models\StudentRecord;
use App\Repositories\DormRepo;
use App\Services\Fees\AncillaryFeeSyncService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DormController extends Controller
{
    private const DORM_FIELDS = ['name', 'description', 'capacity', 'warden_name', 'monthly_fee'];

    protected $dorm;

    public function __construct(DormRepo $dorm)
    {
        $this->middleware('teamSA', ['except' => ['destroy']]);
        $this->middleware('school_owner', ['only' => ['destroy']]);

        $this->dorm = $dorm;
    }

    protected function resolveActiveSchoolId(bool $required = false): ?int
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        abort_if($required && !$schoolId, 403, 'Active school context required.');

        return $schoolId ? (int) $schoolId : null;
    }

    public function index()
    {
        $d['dorms'] = $this->dorm->getAll();
        $schoolId = $this->resolveActiveSchoolId();
        $d['residents'] = StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->whereNotNull('dorm_id')
            ->with(['user', 'my_class', 'section', 'dorm'])
            ->orderByDesc('id')
            ->get();
        $d['students'] = StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->whereNotIn('student_status', ['transferred', 'withdrawn'])
            ->with(['user', 'my_class', 'section', 'dorm'])
            ->orderByDesc('id')
            ->get();
        return view('pages.support_team.dorms.index', $d);
    }

    public function store(DormCreate $req)
    {
        $data = $req->only(self::DORM_FIELDS);
        $data['capacity'] = (int) ($data['capacity'] ?? 40);
        $data['monthly_fee'] = (float) ($data['monthly_fee'] ?? 0);
        $this->dorm->create($data);

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['dorm'] = $dorm = $this->dorm->find($id);

        return !is_null($dorm) ? view('pages.support_team.dorms.edit', $d)
            : Qs::goWithDanger('dorms.index');
    }

    public function update(DormUpdate $req, $id)
    {
        $dorm = $this->dorm->find($id);
        abort_if(!$dorm, 404);

        $data = $req->only(self::DORM_FIELDS);
        $data['capacity'] = (int) ($data['capacity'] ?? ($dorm->capacity ?: 40));
        $data['monthly_fee'] = (float) ($data['monthly_fee'] ?? ($dorm->monthly_fee ?: 0));
        $dorm->update($data);

        if ((float) $dorm->monthly_fee > 0 && $dorm->school_id) {
            AncillaryFeeSyncService::syncMasterFeeAmount(
                (int) $dorm->school_id,
                AncillaryFeeSyncService::SOURCE_HOSTEL,
                (int) $dorm->id,
                "Hostel Fee ({$dorm->name})",
                (float) $dorm->monthly_fee
            );
        }

        return Qs::jsonUpdateOk();
    }

    public function assignStudent(Request $request)
    {
        $schoolId = $this->resolveActiveSchoolId(true);

        $validated = $request->validate([
            'student_record_id' => 'required|integer',
            'dorm_id'           => 'required|integer',
            'dorm_room_no'      => 'nullable|string|max:40',
        ]);

        $student = StudentRecord::where('school_id', $schoolId)->findOrFail($validated['student_record_id']);
        $dorm = Dorm::where('school_id', $schoolId)->findOrFail($validated['dorm_id']);

        $currentOcc = StudentRecord::where('school_id', $schoolId)->where('dorm_id', $dorm->id)->count();
        if ((int) $student->dorm_id !== (int) $dorm->id && $currentOcc >= max(1, (int) ($dorm->capacity ?? 40))) {
            return back()->with('flash_danger', "Dormitory {$dorm->name} is already at full capacity.");
        }

        $student->update([
            'dorm_id'         => $dorm->id,
            'dorm_room_no'    => $validated['dorm_room_no'] ?? null,
            'hostel_required' => true,
        ]);

        AncillaryFeeSyncService::syncStudentHostelFee($student, $dorm);

        $feeMsg = ((float) $dorm->monthly_fee > 0)
            ? ' Hostel fee (₹' . number_format((float) $dorm->monthly_fee, 2) . ') synced to student ledger.'
            : '';

        return back()->with('flash_success', "Hostel bed allocated in {$dorm->name}.{$feeMsg}");
    }

    public function unassignStudent(int $studentRecordId)
    {
        $schoolId = $this->resolveActiveSchoolId(true);

        $student = StudentRecord::where('school_id', $schoolId)->findOrFail($studentRecordId);
        $student->update([
            'dorm_id'         => null,
            'dorm_room_no'    => null,
            'hostel_required' => false,
        ]);

        AncillaryFeeSyncService::syncStudentHostelFee($student, null);

        return back()->with('flash_success', 'Student removed from dormitory and unpaid hostel fee cleared.');
    }

    public function destroy($id)
    {
        $dorm = $this->dorm->find($id);
        abort_if(!$dorm, 404);
        $dorm->delete();
        return back()->with('flash_success', __('msg.delete_ok'));
    }
}
