<?php

namespace App\Http\Requests\Core;

use Illuminate\Validation\Validator;

/** The rules and messages for records that carry a code and names in ar, fr and en. */
trait NamedRecordFields
{
    /** @return array<string, mixed> */
    protected function nameRules(): array
    {
        return [
            'names' => ['required', 'array'],
            'names.ar' => ['nullable', 'string', 'max:100'],
            'names.fr' => ['nullable', 'string', 'max:100'],
            'names.en' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    protected function nameMessages(): array
    {
        return [
            'names.required' => __('Enter a name in at least one language.'),
            'names.*.max' => __('A name can have at most 100 characters.'),
        ];
    }

    protected function requireOneName(Validator $validator): void
    {
        $filled = array_filter((array) $this->input('names', []), static fn ($name): bool => is_string($name) && trim($name) !== '');

        if ($filled === [] && !$validator->errors()->has('names')) {
            $validator->errors()->add('names', __('Enter a name in at least one language.'));
        }
    }
}
