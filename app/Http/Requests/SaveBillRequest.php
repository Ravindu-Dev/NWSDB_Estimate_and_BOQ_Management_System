<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('bill'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'version' => ['required', 'integer', 'min:0'],
            'items' => ['present', 'array', 'list', 'max:500'],
            'items.*' => ['array:id,row_type,item_number,sls_code,description,unit,quantity,rate,amount'],
            'items.*.id' => ['nullable', 'integer', 'min:1'],
            'items.*.row_type' => ['required', Rule::in(['heading', 'measured', 'lump_sum'])],
            'items.*.item_number' => ['nullable', 'string', 'max:64'],
            'items.*.sls_code' => ['nullable', 'string', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:10000'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.quantity' => ['nullable'],
            'items.*.rate' => ['nullable'],
            'items.*.amount' => ['nullable'],
            'bill_number' => ['missing'], 'estimate_id' => ['missing'], 'project_id' => ['missing'],
        ];
    }
}
