<?php

namespace App\Http\Requests\Core;

use App\Domain\Core\Parties\AddressKind;
use App\Domain\Shared\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Adding and changing an address of a customer. */
class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows(Permission::CUSTOMERS_MANAGE);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(AddressKind::class)],
            'label' => ['nullable', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kind.required' => __('Choose billing or delivery.'),
            'kind.enum' => __('Choose billing or delivery.'),
            'label.max' => __('This text is too long.'),
            'address_line.required' => __('Enter the address (up to 150 characters).'),
            'address_line.max' => __('Enter the address (up to 150 characters).'),
            'city.max' => __('This text is too long.'),
            'governorate.max' => __('This text is too long.'),
            'country.regex' => __('Use a two-letter country code, such as TN.'),
        ];
    }
}
