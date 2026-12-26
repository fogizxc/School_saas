<?php

namespace App\Http\Requests\Dorm;

use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DormUpdate extends FormRequest
{

    public function authorize()
    {
        return true;
    }


    public function rules()
    {
        return [
            'name'        => [
                'required',
                'string',
                'max:120',
                Rule::unique('dorms', 'name')
                    ->where('school_id', TenantContext::getSchoolId())
                    ->ignore($this->route('dorm')),
            ],
            'description' => 'nullable|string|max:255',
            'capacity'    => 'nullable|integer|min:1|max:5000',
            'warden_name' => 'nullable|string|max:120',
            'monthly_fee' => 'nullable|numeric|min:0|max:999999',
        ];
    }

}
