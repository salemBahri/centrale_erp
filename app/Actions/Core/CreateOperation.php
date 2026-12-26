<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Operation;
use App\Models\User;
use App\Support\TranslatedNames;
use Illuminate\Support\Facades\Gate;

final class CreateOperation
{
    public function __construct(private readonly OperationRules $rules) {}

    /** @param array<string, mixed> $names by language: ar, fr, en */
    public function handle(User $actor, string $code, array $names, int $departmentId, ?int $defaultWorkCenterId): Operation
    {
        Gate::forUser($actor)->authorize(Permission::WORKSHOP_MANAGE);

        $this->rules->assertValid($departmentId, $defaultWorkCenterId);

        return Operation::create([
            'code' => strtoupper(trim($code)),
            'names' => TranslatedNames::clean($names),
            'department_id' => $departmentId,
            'default_work_center_id' => $defaultWorkCenterId,
            'is_active' => true,
        ]);
    }
}
