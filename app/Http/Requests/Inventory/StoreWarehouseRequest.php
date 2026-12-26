<?php

namespace App\Http\Requests\Inventory;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows(Permission::WAREHOUSES_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{2,10}$/', Rule::unique('warehouses', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'kind' => ['required', Rule::enum(WarehouseKind::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.required' => __('Use 2 to 10 letters or digits.'),
            'code.regex' => __('Use 2 to 10 letters or digits.'),
            'code.unique' => __('This code is already used.'),
            'name.required' => __('Enter a name of up to 150 characters.'),
            'name.max' => __('Enter a name of up to 150 characters.'),
            'kind.required' => __('Choose a kind.'),
        ];
    }
}
