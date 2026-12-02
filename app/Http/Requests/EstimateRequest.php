<?php

namespace App\Http\Requests;

use App\Models\Estimate;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class EstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');
        $estimate = $this->route('estimate');
        if (! $project instanceof Project) {
            return false;
        }

        return $estimate instanceof Estimate
            ? $this->user()->can('update', $estimate)
            : $this->user()->can('create', [Estimate::class, $project]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'estimate_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:10000'],
            'estimate_number' => ['missing'],
            'project_id' => ['missing'],
            'status' => ['missing'],
            'created_by' => ['missing'],
        ];
    }
}
