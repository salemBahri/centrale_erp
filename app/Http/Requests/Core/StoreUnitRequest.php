<?php

namespace App\Http\Requests\Core;

use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\UnitCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUnitRequest extends FormRequest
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
            'code' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{1,16}$/', Rule::unique('units', 'code')],
            'category' => ['required', Rule::enum(UnitCategory::class)],
            'factor_to_base' => array_merge(['required'], $this->factorRules()),
        ], $this->labelRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge($this->labelMessages(), [
            'code.required' => __('Use lowercase letters, digits, dot, underscore or dash (up to 16 characters).'),
            'code.regex' => __('Use lowercase letters, digits, dot, underscore or dash (up to 16 characters).'),
            'code.unique' => __('This code is already used.'),
            'category.required' => __('Choose a category.'),
            'factor_to_base.required' => __('Enter a positive number with up to 8 decimals.'),
        ]);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireOneName($validator)];
    }
}
