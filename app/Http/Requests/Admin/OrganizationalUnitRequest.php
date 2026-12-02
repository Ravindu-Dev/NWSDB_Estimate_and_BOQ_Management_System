<?php

namespace App\Http\Requests\Admin;

use App\Models\OrganizationalUnit;
use Illuminate\Foundation\Http\FormRequest;

class OrganizationalUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $unit = $this->route('organization');

        return $unit instanceof OrganizationalUnit
            ? $this->user()->can('update', $unit)
            : $this->user()->can('create', OrganizationalUnit::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:organizational_units,id'],
        ];
    }
}
