<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageMembers', $this->route('project'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $project = $this->route('project');
        abort_unless($project instanceof Project, 404);

        return [
            'user_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(fn (Builder $query) => $query
                    ->where('organizational_unit_id', $project->organizational_unit_id)->where('is_active', true)),
            ],
        ];
    }
}
