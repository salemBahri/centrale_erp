<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Department;
use App\Models\Core\WorkCenter;
use App\Models\User;
use App\Support\TranslatedNames;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class CreateWorkCenter
{
    /** @param array<string, mixed> $names by language: ar, fr, en */
    public function handle(User $actor, string $code, int $departmentId, array $names): WorkCenter
    {
        Gate::forUser($actor)->authorize(Permission::WORKSHOP_MANAGE);

        if (!Department::whereKey($departmentId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['department_id' => __('Choose an active department.')]);
        }

        return WorkCenter::create([
            'code' => strtoupper(trim($code)),
            'department_id' => $departmentId,
            'names' => TranslatedNames::clean($names),
            'is_active' => true,
        ]);
    }
}
