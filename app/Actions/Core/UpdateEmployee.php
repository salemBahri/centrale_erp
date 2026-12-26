<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Department;
use App\Models\Core\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Changes an employee. The code never changes. A person is switched off, never deleted. */
final class UpdateEmployee
{
    public function handle(User $actor, Employee $employee, EmployeeDetails $details): Employee
    {
        Gate::forUser($actor)->authorize(Permission::EMPLOYEES_MANAGE);

        return DB::transaction(function () use ($employee, $details): Employee {
            $locked = Employee::query()->whereKey($employee->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->department_id !== $details->departmentId
                && !Department::whereKey($details->departmentId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['department_id' => __('Choose an active department.')]);
            }

            $locked->fill([
                'name' => $details->cleanName(),
                'department_id' => $details->departmentId,
                'user_id' => $details->userId,
                'phone' => $details->cleanPhone(),
                'job_title' => $details->cleanJobTitle(),
                'is_active' => $details->isActive,
            ])->save();

            return $locked;
        });
    }
}
