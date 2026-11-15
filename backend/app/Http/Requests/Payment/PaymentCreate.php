<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class PaymentCreate extends FormRequest
{

    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'title' => 'required|string|min:3',
            'amount' => 'required|numeric|min:0',
            'fee_head' => 'nullable|string',
            'due_date' => 'nullable|date',
            'late_fee' => 'nullable|numeric|min:0',
            'concession_allowed' => 'nullable|boolean',
        ];
    }

}
