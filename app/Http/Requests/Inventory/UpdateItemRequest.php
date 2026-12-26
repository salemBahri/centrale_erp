<?php

namespace App\Http\Requests\Inventory;

use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** The code, the type and the unit are not editable: they are not accepted here. */
class UpdateItemRequest extends FormRequest
{
    use ItemFields;

    public function authorize(): bool
    {
        return Gate::allows(Permission::ITEMS_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'is_active' => ['required', 'boolean'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->commonMessages();
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireOneName($validator)];
    }
}
