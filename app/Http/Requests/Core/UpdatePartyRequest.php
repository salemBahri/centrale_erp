<?php

namespace App\Http\Requests\Core;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** The code is not accepted here: it never changes. */
class UpdatePartyRequest extends FormRequest
{
    use PartyFields;

    public function authorize(): bool
    {
        return Gate::allows($this->partyType()->managePermission());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge($this->profileRules(), ['is_active' => ['required', 'boolean']]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->profileMessages();
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkAdvance($validator)];
    }
}
