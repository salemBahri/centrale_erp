<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Department;
use App\Models\User;
use App\Support\TranslatedNames;
use Illuminate\Support\Facades\Gate;

final class CreateDepartment
{
    /** @param array<string, mixed> $names by language: ar, fr, en */
    public function handle(User $actor, string $code, array $names): Department
    {
        Gate::forUser($actor)->authorize(Permission::WORKSHOP_MANAGE);

        return Department::create([
            'code' => strtoupper(trim($code)),
            'names' => TranslatedNames::clean($names),
            'is_active' => true,
        ]);
    }
}
