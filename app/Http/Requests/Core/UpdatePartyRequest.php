<?php

namespace App\Http\Requests\Core;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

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
}
