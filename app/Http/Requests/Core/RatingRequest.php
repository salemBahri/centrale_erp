<?php

namespace App\Http\Requests\Core;

use App\Domain\Core\Parties\PartyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Rating a supplier: from 1 to 5 stars and an optional note. */
class RatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows(PartyType::Supplier->managePermission());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stars' => ['required', 'integer', 'between:1,5'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'stars.required' => __('Choose a rating from 1 to 5.'),
            'stars.integer' => __('Choose a rating from 1 to 5.'),
            'stars.between' => __('Choose a rating from 1 to 5.'),
            'note.max' => __('This text is too long.'),
        ];
    }
}
