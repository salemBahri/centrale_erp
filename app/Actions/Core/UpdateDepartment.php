<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Department;
use App\Models\User;
use App\Support\TranslatedNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Renames a department or switches it on and off. The code never changes.
 * A department with active work centers cannot be switched off.
 */
final class UpdateDepartment
{
    /** @param array<string, mixed> $names by language: ar, fr, en */
    public function handle(User $actor, Department $department, array $names, bool $isActive): Department
    {
        Gate::forUser($actor)->authorize(Permission::WORKSHOP_MANAGE);

        $names = TranslatedNames::clean($names);

        return DB::transaction(function () use ($department, $names, $isActive): Department {
            $locked = Department::query()->whereKey($department->getKey())->lockForUpdate()->firstOrFail();

            if (!$isActive && $locked->is_active && $locked->workCenters()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'is_active' => __('A department with active work centers cannot be deactivated.'),
                ]);
            }

            if (!TranslatedNames::same($locked->names, $names)) {
                $locked->names = $names;
            }

            $locked->is_active = $isActive;
            $locked->save();

            return $locked;
        });
    }
}
