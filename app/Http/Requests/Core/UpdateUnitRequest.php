<?php

namespace App\Http\Requests\Core;

use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** The code and the category are not accepted here. */
class UpdateUnitRequest extends FormRequest
{
    use UnitFields;

    public function authorize(): bool
    {
        return Gate::allows(Permission::UNITS_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'factor_to_base' => array_merge(['nullable'], $this->factorRules()),
            'is_active' => ['required', 'boolean'],
        ], $this->labelRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->labelMessages();
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->requireOneName($validator),
            fn (Validator $validator) => $this->keepDecimalsWhenUsed($validator),
        ];
    }
}
