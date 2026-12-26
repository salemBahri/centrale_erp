<?php

namespace App\Actions\Core;

use App\Models\Core\Department;
use App\Models\Core\WorkCenter;
use Illuminate\Validation\ValidationException;

/** What an operation must satisfy: an active department, and a default work center of that department. */
final class OperationRules
{
    public function assertValid(int $departmentId, ?int $workCenterId, bool $departmentChanged = true, bool $workCenterChanged = true): void
    {
        if ($departmentChanged && !Department::whereKey($departmentId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['department_id' => __('Choose an active department.')]);
        }

        if ($workCenterId === null) {
            return;
        }

        $center = WorkCenter::find($workCenterId);

        if ($center === null || $center->department_id !== $departmentId || ($workCenterChanged && !$center->is_active)) {
            throw ValidationException::withMessages([
                'default_work_center_id' => __('Choose an active work center of this department.'),
            ]);
        }
    }
}
