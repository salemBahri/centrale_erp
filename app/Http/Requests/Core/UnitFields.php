<?php

namespace App\Http\Requests\Core;

use App\Models\Core\UnitOfMeasure;
use App\Support\Units\UnitUsage;
use Illuminate\Validation\Validator;

/** The rules and messages adding and editing a unit have in common. */
trait UnitFields
{
    private const FACTOR = '/^\d{1,10}(\.\d{1,8})?$/';

    /** @return array<string, mixed> */
    protected function labelRules(): array
    {
        return [
            'symbol' => ['required', 'string', 'max:16', 'regex:/^\S+$/u'],
            'decimals' => ['nullable', 'integer', 'between:0,6'],
            'names' => ['required', 'array'],
            'names.ar' => ['nullable', 'string', 'max:100'],
            'names.fr' => ['nullable', 'string', 'max:100'],
            'names.en' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    protected function labelMessages(): array
    {
        return [
            'symbol.required' => __('Enter a symbol of up to 16 characters, without spaces.'),
            'symbol.max' => __('Enter a symbol of up to 16 characters, without spaces.'),
            'symbol.regex' => __('Enter a symbol of up to 16 characters, without spaces.'),
            'decimals.integer' => __('Enter a whole number from 0 to 6.'),
            'decimals.between' => __('Enter a whole number from 0 to 6.'),
            'names.required' => __('Enter a name in at least one language.'),
            'names.*.max' => __('A name can have at most 100 characters.'),
            'factor_to_base.regex' => __('Enter a positive number with up to 8 decimals.'),
            'factor_to_base.not_regex' => __('Enter a positive number with up to 8 decimals.'),
        ];
    }

    /** A factor is a positive number: digits, at most 8 decimals, not zero. */
    protected function factorRules(): array
    {
        return ['regex:' . self::FACTOR, 'not_regex:/^0+(\.0+)?$/'];
    }

    /** Once items use a unit, its number of decimals is fixed. */
    protected function keepDecimalsWhenUsed(Validator $validator): void
    {
        $unit = $this->route('unit');
        $given = $this->input('decimals');

        if (!$unit instanceof UnitOfMeasure || $given === null || $given === '' || $validator->errors()->has('decimals')) {
            return;
        }

        if ((int) $given !== (int) $unit->decimals && app(UnitUsage::class)->total($unit) > 0) {
            $validator->errors()->add('decimals', __('The number of decimals cannot be changed because items already use this unit.'));
        }
    }

    protected function requireOneName(Validator $validator): void
    {
        $filled = array_filter((array) $this->input('names', []), static fn ($name): bool => is_string($name) && trim($name) !== '');

        if ($filled === [] && !$validator->errors()->has('names')) {
            $validator->errors()->add('names', __('Enter a name in at least one language.'));
        }
    }
}
