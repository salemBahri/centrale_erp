<?php

namespace App\Http\Requests\Core;

use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The code is not accepted here. */
class UpdateOperationRequest extends FormRequest
{
    use NamedRecordFields;

    public function authorize(): bool
    {
        return Gate::allows(Permission::WORKSHOP_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'default_work_center_id' => ['nullable', 'integer', Rule::exists('work_centers', 'id')],
            'is_active' => ['required', 'boolean'],
        ], $this->nameRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge($this->nameMessages(), [
            'department_id.required' => __('Choose a department.'),
            'department_id.integer' => __('Choose a department.'),
            'department_id.exists' => __('Choose a department.'),
            'default_work_center_id.integer' => __('Choose an active work center of this department.'),
            'default_work_center_id.exists' => __('Choose an active work center of this department.'),
        ]);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireOneName($validator)];
    }
}
