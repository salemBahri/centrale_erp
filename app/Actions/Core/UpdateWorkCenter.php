<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Department;
use App\Models\Core\WorkCenter;
use App\Models\User;
use App\Support\TranslatedNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Renames a work center, moves it to another department or switches it on and off. The code never changes. */
final class UpdateWorkCenter
{
    /** @param array<string, mixed> $names by language: ar, fr, en */
    public function handle(User $actor, WorkCenter $workCenter, int $departmentId, array $names, bool $isActive): WorkCenter
    {
        Gate::forUser($actor)->authorize(Permission::WORKSHOP_MANAGE);

        $names = TranslatedNames::clean($names);

        return DB::transaction(function () use ($workCenter, $departmentId, $names, $isActive): WorkCenter {
            $locked = WorkCenter::query()->whereKey($workCenter->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->department_id !== $departmentId
                && !Department::whereKey($departmentId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['department_id' => __('Choose an active department.')]);
            }

            if (!TranslatedNames::same($locked->names, $names)) {
                $locked->names = $names;
            }

            $locked->department_id = $departmentId;
            $locked->is_active = $isActive;
            $locked->save();

            return $locked;
        });
    }
}
