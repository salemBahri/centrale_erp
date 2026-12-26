<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Operation;
use App\Models\User;
use App\Support\TranslatedNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Renames an operation, moves it, changes its default work center or switches it on and off. The code never changes. */
final class UpdateOperation
{
    public function __construct(private readonly OperationRules $rules) {}

    /** @param array<string, mixed> $names by language: ar, fr, en */
    public function handle(User $actor, Operation $operation, array $names, int $departmentId, ?int $defaultWorkCenterId, bool $isActive): Operation
    {
        Gate::forUser($actor)->authorize(Permission::WORKSHOP_MANAGE);

        $names = TranslatedNames::clean($names);

        return DB::transaction(function () use ($operation, $names, $departmentId, $defaultWorkCenterId, $isActive): Operation {
            $locked = Operation::query()->whereKey($operation->getKey())->lockForUpdate()->firstOrFail();

            $this->rules->assertValid(
                $departmentId,
                $defaultWorkCenterId,
                departmentChanged: $locked->department_id !== $departmentId,
                workCenterChanged: $locked->default_work_center_id !== $defaultWorkCenterId,
            );

            if (!TranslatedNames::same($locked->names, $names)) {
                $locked->names = $names;
            }

            $locked->fill([
                'department_id' => $departmentId,
                'default_work_center_id' => $defaultWorkCenterId,
                'is_active' => $isActive,
            ])->save();

            return $locked;
        });
    }
}
