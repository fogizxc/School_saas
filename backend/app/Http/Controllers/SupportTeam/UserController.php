<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\ApiDeviceToken;
use App\Repositories\LocationRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\UserRepo;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserController extends Controller
{
    protected $user, $loc, $my_class;

    public function __construct(UserRepo $user, LocationRepo $loc, MyClassRepo $my_class)
    {
        $this->middleware('teamSA', ['only' => ['index', 'store', 'edit', 'update', 'reset_pass'] ]);
        $this->middleware('school_owner', ['only' => ['destroy'] ]);

        $this->user = $user;
        $this->loc = $loc;
        $this->my_class = $my_class;
    }

    protected function resolveUserId($id)
    {
        return Qs::decodeHash($id) ?: (is_numeric($id) ? $id : null);
    }

    protected function resolveActiveSchoolId(): ?int
    {
        return TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
    }

    protected function userFormReferenceData(): array
    {
        return [
            'states' => $this->loc->getStates(),
            'users' => $this->user->getPTAUsers(),
            'blood_groups' => $this->user->getBloodGroups(),
            'nationals' => $this->loc->getAllNationals(),
        ];
    }

    protected function storeUserPhoto(UserRequest $req, string $userType, ?string $userCode): ?string
    {
        if (!$req->hasFile('photo')) {
            return null;
        }

        $photo = $req->file('photo');
        $meta = Qs::getFileMetaData($photo);
        $path = $photo->storeAs(Qs::getUploadPath($userType).($userCode ?? ''), 'photo.'.$meta['ext']);

        return asset('storage/' . $path);
    }

    protected function generateStaffCode($empDate): string
    {
        return Qs::getAppCode().'/STAFF/'.date('Y/m', strtotime((string) $empDate)).'/'.mt_rand(1000, 9999);
    }

    public function index()
    {
        $ut = $this->user->getAllTypes();
        $d = $this->userFormReferenceData();
        $d['user_types'] = Qs::userIsAdmin() ? $ut->where('level', '>', 2) : $ut;

        return view('pages.support_team.users.index', $d);
    }

    public function edit($id)
    {
        $user = $this->user->find($this->resolveUserId($id));
        $this->authorizeUserTenant($user);

        $d = $this->userFormReferenceData();
        $d['user'] = $user;

        return view('pages.support_team.users.edit', $d);
    }

    public function reset_pass($id)
    {
        $resolvedId = $this->resolveUserId($id);

        // Redirect if Making Changes to Head of Super Admins
        if ($resolvedId && Qs::headSA((int) $resolvedId)) {
            return back()->with('flash_danger', __('msg.denied'));
        }

        $user = $this->user->find($resolvedId);
        $this->authorizeUserTenant($user);

        $tempPassword = 'Usr@' . random_int(100000, 999999);
        $data['password'] = Hash::make($tempPassword);
        $data['must_change_password'] = true;
        $data['api_token'] = null;
        $data['remember_token'] = null;
        ApiDeviceToken::where('user_id', $user->id)->delete();
        $this->user->update($user->id, $data);
        return back()->with('flash_success', __('msg.pu_reset') . " Temporary Password: {$tempPassword}");
    }

    public function store(UserRequest $req)
    {
        $userTypeModel = $this->user->findType($req->user_type);
        if (!$userTypeModel) {
            return Qs::json(__('msg.denied'), false);
        }

        $user_type = $userTypeModel->title;
        if (!Qs::userIsSuperAdmin()) {
            $allowedRoles = Auth::user()?->user_type === 'school_owner'
                ? ['principal', 'teacher', 'accountant', 'librarian', 'student', 'parent', 'admin']
                : ['principal', 'teacher', 'accountant', 'librarian', 'student', 'parent'];
            if (!in_array($user_type, $allowedRoles, true)) {
                abort(403, 'SECURITY VIOLATION: Unauthorized role assignment.');
            }
        }

        $data = $req->only(Qs::getUserRecord());
        $data['name'] = ucwords($req->name);
        $data['user_type'] = $user_type;
        $data['photo'] = Qs::getDefaultUserImage();
        $data['code'] = strtoupper(Str::random(10));

        if (!Qs::userIsSuperAdmin()) {
            $activeSchoolId = $this->resolveActiveSchoolId();
            if (!$activeSchoolId) {
                abort(403, 'Institutional tenant context missing.');
            }
            $data['school_id'] = (int) $activeSchoolId;
        } elseif ($req->filled('school_id')) {
            $data['school_id'] = (int) $req->input('school_id');
        }

        $user_is_staff = in_array($user_type, Qs::getStaff());
        $user_is_teamSA = in_array($user_type, Qs::getTeamSA());

        $staff_id = $this->generateStaffCode($req->emp_date);
        $data['username'] = $uname = ($user_is_teamSA) ? $req->username : $staff_id;

        $pass = $req->password ?: ('Usr@' . random_int(100000, 999999));
        $data['password'] = Hash::make($pass);
        if (!$req->filled('password')) {
            $data['must_change_password'] = true;
        }

        if ($photoUrl = $this->storeUserPhoto($req, $user_type, $data['code'])) {
            $data['photo'] = $photoUrl;
        }

        /* Ensure that both username and Email are not blank*/
        if(!$uname && !$req->email){
            return back()->with('pop_error', __('msg.user_invalid'));
        }

        $user = $this->user->create($data); // Create User

        /* CREATE STAFF RECORD */
        if($user_is_staff){
            $d2 = $req->only(Qs::getStaffRecord());
            $d2['user_id'] = $user->id;
            $d2['code'] = $staff_id;
            $this->user->createStaffRecord($d2);
        }

        return Qs::jsonStoreOk();
    }

    public function update(UserRequest $req, $id)
    {
        $id = $this->resolveUserId($id);

        // Redirect if Making Changes to Head of Super Admins
        if ($id && Qs::headSA((int) $id)) {
            return Qs::json(__('msg.denied'), FALSE);
        }

        $user = $this->user->find($id);
        $this->authorizeUserTenant($user);

        $user_type = $user->user_type;
        $user_is_staff = in_array($user_type, Qs::getStaff());
        $user_is_teamSA = in_array($user_type, Qs::getTeamSA());

        $data = $req->only(Qs::getUserRecord());
        $data['name'] = ucwords($req->name);
        $data['user_type'] = $user_type;
        $data['username'] = ($user_is_staff && !$user_is_teamSA)
            ? $this->generateStaffCode($req->emp_date)
            : $user->username;

        if ($photoUrl = $this->storeUserPhoto($req, $user_type, $user->code)) {
            $data['photo'] = $photoUrl;
        }

        $this->user->update($id, $data);   /* UPDATE USER RECORD */

        /* UPDATE STAFF RECORD */
        if($user_is_staff){
            $d2 = $req->only(Qs::getStaffRecord());
            $d2['code'] = $data['username'];
            $this->user->updateStaffRecord(['user_id' => $id], $d2);
        }

        return Qs::jsonUpdateOk();
    }

    public function show($user_id)
    {
        $user_id = $this->resolveUserId($user_id);
        if(!$user_id){return back();}

        $user = $this->user->find($user_id);
        $this->authorizeUserTenant($user);
        $data['user'] = $user;

        /* Prevent Other Students from viewing Profile of others*/
        if (Auth::user()->id != $user_id && !Qs::userIsTeamSAT() && !Qs::userIsMyChild($user_id, Auth::user()->id)) {
            return redirect(route('dashboard'))->with('pop_error', __('msg.denied'));
        }

        return view('pages.support_team.users.show', $data);
    }

    public function destroy($id)
    {
        if (!in_array(Auth::user()?->user_type, ['school_owner', 'super_admin', 'software_owner'], true)) {
            abort(403, 'SECURITY VIOLATION: Only a School Owner or Platform Administrator can delete user accounts.');
        }

        $id = $this->resolveUserId($id);

        // Redirect if Making Changes to Head of Super Admins
        if ($id && Qs::headSA((int) $id)) {
            return back()->with('pop_error', __('msg.denied'));
        }

        $user = $this->user->find($id);
        $this->authorizeUserTenant($user);

        if (!Qs::userIsSuperAdmin() && in_array($user->user_type, ['school_owner', 'admin', 'software_owner', 'super_admin', 'account_manager'], true)) {
            abort(403, 'SECURITY VIOLATION: Unauthorized deletion of institutional proprietor or admin account.');
        }

        if ($user->user_type == 'teacher' && $this->userTeachesSubject($user)) {
            return back()->with('pop_error', __('msg.del_teacher'));
        }

        $path = Qs::getUploadPath($user->user_type).$user->code;
        $this->user->delete($user->id);
        if (Storage::exists($path)) {
            Storage::deleteDirectory($path);
        }

        return back()->with('flash_success', __('msg.del_ok'));
    }

    protected function authorizeUserTenant($user)
    {
        if (!$user) {
            abort(404, 'User not found.');
        }

        if (!Qs::userIsSuperAdmin()) {
            if (in_array($user->user_type, ['super_admin', 'software_owner', 'account_manager'], true)) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to platform principal.');
            }

            $actor = Auth::user();
            if ($user->user_type === 'school_owner' && $actor?->user_type !== 'school_owner') {
                abort(403, 'SECURITY VIOLATION: Only a School Owner or Platform Administrator can modify or reset a School Owner account.');
            }

            if ($user->user_type === 'admin' && !in_array($actor?->user_type, ['school_owner', 'admin'], true)) {
                abort(403, 'SECURITY VIOLATION: Insufficient privileges to modify or reset an institution administrator account.');
            }

            $activeSchoolId = $this->resolveActiveSchoolId();
            if (!$activeSchoolId || (int) $user->school_id !== (int) $activeSchoolId) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to user from another institution.');
            }
        }
    }

    protected function userTeachesSubject($user)
    {
        return $this->my_class->findSubjectByTeacher($user->id)->isNotEmpty();
    }

}
