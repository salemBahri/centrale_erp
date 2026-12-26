<?php

namespace App\Http\Requests\Core;

use App\Domain\Core\Parties\AdvanceType;
use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Core\Parties\SalesChannel;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The rules and messages a customer and a supplier share, and the extra ones of a customer. */
trait PartyFields
{
    /** @return array<string, mixed> */
    protected function profileRules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:150'],
            'kind' => ['required', Rule::in(array_map(static fn (PartyKind $kind): string => $kind->value, $this->partyType()->kinds()))],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ().-]{6,30}$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address_line' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'tax_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\/. -]{3,40}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], $this->customerRules(), $this->supplierRules());
    }

    /** What only suppliers have: the payment terms. @return array<string, mixed> */
    protected function supplierRules(): array
    {
        if ($this->partyType() !== PartyType::Supplier) {
            return [];
        }

        return ['payment_terms' => ['nullable', 'string', 'max:150']];
    }

    /** What only customers have: how they came, the default advance, and the answer to a duplicate warning. @return array<string, mixed> */
    protected function customerRules(): array
    {
        if ($this->partyType() !== PartyType::Customer) {
            return [];
        }

        return [
            'sales_channel' => ['nullable', Rule::enum(SalesChannel::class)],
            'advance_type' => ['nullable', Rule::enum(AdvanceType::class)],
            'advance_value' => ['nullable', 'string', 'regex:/^\d{1,12}(\.\d{1,3})?$/'],
            'confirm_duplicate' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function profileMessages(): array
    {
        return [
            'name.required' => __('Enter a name of up to 150 characters.'),
            'name.max' => __('Enter a name of up to 150 characters.'),
            'kind.required' => __('Choose a kind.'),
            'kind.in' => __('Choose a kind.'),
            'phone.regex' => __('Enter a valid phone number.'),
            'email.email' => __('Enter a valid email address.'),
            'email.max' => __('Enter a valid email address.'),
            'address_line.max' => __('This text is too long.'),
            'city.max' => __('This text is too long.'),
            'governorate.max' => __('This text is too long.'),
            'country.regex' => __('Use a two-letter country code, such as TN.'),
            'tax_id.regex' => __('Use 3 to 30 letters, digits, slash, dot or dash.'),
            'notes.max' => __('This text is too long.'),
            'sales_channel.enum' => __('Choose a sales channel.'),
            'advance_type.enum' => __('Choose the advance terms.'),
            'advance_value.regex' => __('Enter a positive number with up to 3 decimals.'),
            'payment_terms.max' => __('This text is too long.'),
        ];
    }

    /** A percentage advance is a share of the total (above 0, at most 100); a fixed advance is an amount above 0. */
    protected function checkAdvance(Validator $validator): void
    {
        if ($this->partyType() !== PartyType::Customer || $validator->errors()->hasAny(['advance_type', 'advance_value'])) {
            return;
        }

        $type = (string) $this->input('advance_type', 'none');
        $value = trim((string) $this->input('advance_value', ''));

        if ($type === AdvanceType::Percentage->value && ($value === '' || (float) $value <= 0 || (float) $value > 100)) {
            $validator->errors()->add('advance_value', __('Enter a percentage between 0 and 100.'));
        }

        if ($type === AdvanceType::Fixed->value && ($value === '' || (float) $value <= 0)) {
            $validator->errors()->add('advance_value', __('Enter an amount greater than zero.'));
        }
    }

    protected function partyType(): PartyType
    {
        return PartyType::from((string) $this->route('type'));
    }
}
