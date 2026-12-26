<?php

namespace App\Http\Requests\Core;

use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** The code is not accepted here. */
class UpdateDepartmentRequest extends FormRequest
{
    use NamedRecordFields;

    public function authorize(): bool
    {
        return Gate::allows(Permission::WORKSHOP_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(['is_active' => ['required', 'boolean']], $this->nameRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->nameMessages();
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireOneName($validator)];
    }
}
