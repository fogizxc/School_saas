<?php

namespace App\Http\Requests;

use App\Helpers\Qs;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UserRequest extends FormRequest
{

    public function authorize()
    {
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $userId = $this->route('user');
            $id = Qs::decodeHash($userId) ?: (is_numeric($userId) ? $userId : null);
            if ($id) {
                $targetUser = User::find($id);
                $activeSchoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
                if ($targetUser && !Qs::userIsSuperAdmin()) {
                    if (in_array($targetUser->user_type, ['super_admin', 'software_owner', 'account_manager'], true)) {
                        return false;
                    }
                    $actor = Auth::user();
                    if ($targetUser->user_type === 'school_owner' && $actor?->user_type !== 'school_owner') {
                        return false;
                    }
                    if ($targetUser->user_type === 'admin' && !in_array($actor?->user_type, ['school_owner', 'admin'], true)) {
                        return false;
                    }
                    if (!$activeSchoolId || (int) $targetUser->school_id !== (int) $activeSchoolId) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $isStore = $this->method() === 'POST';

        $rules = [
            'name'     => 'required|string|min:6|max:150',
            'gender'   => 'required|string',
            'phone'    => 'sometimes|nullable|string|min:6|max:20',
            'email'    => 'sometimes|nullable|email|max:100|unique:users' . ($isStore ? '' : ',email,' . $this->user),
            'photo'    => 'sometimes|nullable|image|mimes:jpeg,gif,png,jpg|max:2048',
            'address'  => 'required|string|min:6|max:120',
            'state_id' => 'required',
            'lga_id'   => 'required',
            'nal_id'   => 'required',
        ];

        return $rules + ($isStore ? [
            'password'  => ['nullable', 'string', 'min:8', 'max:50'],
            'user_type' => 'required',
            'username'  => 'sometimes|nullable|alpha_dash|min:8|max:100|unique:users',
        ] : [
            'phone2'    => 'sometimes|nullable|string|min:6|max:20',
        ]);
    }

    public function attributes()
    {
        return  [
            'nal_id' => 'Nationality',
            'state_id' => 'State',
            'lga_id' => 'District',
            'user_type' => 'User',
            'phone2' => 'Telephone',
        ];
    }

    protected function getValidatorInstance()
    {
        if($this->method() === 'POST'){
            $input = $this->all();

            if (!empty($input['user_type'])) {
                $input['user_type'] = Qs::decodeHash($input['user_type']) ?: $input['user_type'];
            }

            $this->getInputSource()->replace($input);

        }

        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $this->user = Qs::decodeHash($this->user) ?: (is_numeric($this->user) ? $this->user : $this->user);
        }

        return parent::getValidatorInstance();

    }
}
