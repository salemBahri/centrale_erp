<?php

namespace App\Http\Requests\Core;

use App\Domain\Core\Parties\PartyKind;
use Illuminate\Validation\Rule;

/** The rules and messages a customer and a supplier share. */
trait PartyFields
{
    /** @return array<string, mixed> */
    protected function profileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'kind' => ['required', Rule::enum(PartyKind::class)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ().-]{6,30}$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address_line' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'tax_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\/. -]{3,40}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    protected function profileMessages(): array
    {
        return [
            'name.required' => __('Enter a name of up to 150 characters.'),
            'name.max' => __('Enter a name of up to 150 characters.'),
            'kind.required' => __('Choose a kind.'),
            'phone.regex' => __('Enter a valid phone number.'),
            'email.email' => __('Enter a valid email address.'),
            'email.max' => __('Enter a valid email address.'),
            'address_line.max' => __('This text is too long.'),
            'city.max' => __('This text is too long.'),
            'governorate.max' => __('This text is too long.'),
            'country.regex' => __('Use a two-letter country code, such as TN.'),
            'tax_id.regex' => __('Use 3 to 30 letters, digits, slash, dot or dash.'),
            'notes.max' => __('This text is too long.'),
        ];
    }

    protected function partyType(): \App\Domain\Core\Parties\PartyType
    {
        return \App\Domain\Core\Parties\PartyType::from((string) $this->route('type'));
    }
}
