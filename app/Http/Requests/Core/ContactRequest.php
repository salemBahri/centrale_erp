<?php

namespace App\Http\Requests\Core;

use App\Domain\Core\Parties\PartyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Adds a contact (no "is_active": a new contact is active) or changes one ("is_active" required). */
class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows(PartyType::from((string) $this->route('type'))->managePermission());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'role' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ().-]{6,30}$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
        ];

        if ($this->isMethod('PUT')) {
            $rules['is_active'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => __('Enter a name of up to 150 characters.'),
            'name.max' => __('Enter a name of up to 150 characters.'),
            'role.max' => __('This text is too long.'),
            'phone.regex' => __('Enter a valid phone number.'),
            'email.email' => __('Enter a valid email address.'),
            'email.max' => __('Enter a valid email address.'),
        ];
    }
}
