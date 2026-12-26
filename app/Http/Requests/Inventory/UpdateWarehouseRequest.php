<?php

namespace App\Http\Requests\Inventory;

use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** The code and the kind are not accepted here. */
class UpdateWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows(Permission::WAREHOUSES_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => __('Enter a name of up to 150 characters.'),
            'name.max' => __('Enter a name of up to 150 characters.'),
        ];
    }
}
