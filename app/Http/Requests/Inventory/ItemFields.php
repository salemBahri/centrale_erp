<?php

namespace App\Http\Requests\Inventory;

use App\Domain\Costing\CostVisibility;
use App\Support\Access\EffectivePermissions;
use Illuminate\Validation\Validator;

/** The rules and messages creating and editing an item have in common. */
trait ItemFields
{
    private const AMOUNT = '/^\d{1,12}(\.\d{1,3})?$/';

    /** Whether the person may see and change the standard cost. */
    protected function canSeeCosts(): bool
    {
        return CostVisibility::canView(EffectivePermissions::for($this->user()));
    }

    /** @return array<string, mixed> */
    protected function commonRules(): array
    {
        $rules = [
            'names' => ['required', 'array'],
            'names.ar' => ['nullable', 'string', 'max:150'],
            'names.fr' => ['nullable', 'string', 'max:150'],
            'names.en' => ['nullable', 'string', 'max:150'],
            'can_be_purchased' => ['required', 'boolean'],
            'can_be_sold' => ['required', 'boolean'],
            'tracks_stock' => ['required', 'boolean'],
            'sale_price' => ['nullable', 'regex:' . self::AMOUNT],
        ];

        if ($this->canSeeCosts()) {
            $rules['standard_cost'] = ['nullable', 'regex:' . self::AMOUNT];
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function commonMessages(): array
    {
        return [
            'names.required' => __('Enter a name in at least one language.'),
            'names.*.max' => __('A name can have at most 150 characters.'),
            'sale_price.regex' => __('Enter an amount in dinars with up to 3 decimals.'),
            'standard_cost.regex' => __('Enter an amount in dinars with up to 3 decimals.'),
        ];
    }

    /** At least one of the three names must be filled in. */
    protected function requireOneName(Validator $validator): void
    {
        $names = (array) $this->input('names', []);

        $filled = array_filter($names, static fn ($name): bool => is_string($name) && trim($name) !== '');

        if ($filled === [] && !$validator->errors()->has('names')) {
            $validator->errors()->add('names', __('Enter a name in at least one language.'));
        }
    }
}
