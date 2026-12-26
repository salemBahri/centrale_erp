<?php

namespace App\Http\Requests\Inventory;

use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreItemRequest extends FormRequest
{
    use ItemFields;

    public function authorize(): bool
    {
        return Gate::allows(Permission::ITEMS_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'type' => ['required', Rule::enum(ItemType::class)],
            'unit' => ['required', 'string', Rule::exists('units', 'code')->where('is_active', true)],
        ], $this->commonRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge($this->commonMessages(), [
            'type.required' => __('Choose a type.'),
            'unit.required' => __('Choose a unit.'),
            'unit.exists' => __('Choose a unit that is in use.'),
        ]);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireOneName($validator)];
    }
}
