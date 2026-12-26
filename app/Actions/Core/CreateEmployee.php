<?php

namespace App\Actions\Core;

use App\Domain\Core\Employees\EmployeeCodeFormat;
use App\Domain\Shared\Permission;
use App\Models\Core\Department;
use App\Models\Core\Employee;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Adds an employee with the next code. The checks come before a number is taken, so a refused entry never uses one up. */
final class CreateEmployee
{
    public function __construct(
        private readonly DatabaseSettings $settings,
        private readonly NextSequenceValue $sequences,
    ) {}

    public function handle(User $actor, EmployeeDetails $details): Employee
    {
        Gate::forUser($actor)->authorize(Permission::EMPLOYEES_MANAGE);

        if (!Department::whereKey($details->departmentId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['department_id' => __('Choose an active department.')]);
        }

        $format = EmployeeCodeFormat::fromSettings($this->settings);

        return DB::transaction(function () use ($details, $format): Employee {
            $sequence = $this->sequences->handle($format->sequenceKey());

            return Employee::create([
                'code' => $format->code($sequence),
                'name' => $details->cleanName(),
                'department_id' => $details->departmentId,
                'user_id' => $details->userId,
                'phone' => $details->cleanPhone(),
                'job_title' => $details->cleanJobTitle(),
                'is_active' => $details->isActive,
            ]);
        });
    }
}
