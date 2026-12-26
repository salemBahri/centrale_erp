<?php

namespace App\Http\Requests\Core;

/** The messages adding and editing an employee have in common. */
final class EmployeeMessages
{
    /** @return array<string, string> */
    public static function all(): array
    {
        return [
            'name.required' => __('Enter a name of up to 150 characters.'),
            'name.max' => __('Enter a name of up to 150 characters.'),
            'department_id.required' => __('Choose a department.'),
            'department_id.integer' => __('Choose a department.'),
            'department_id.exists' => __('Choose a department.'),
            'user_id.integer' => __('Choose a user account.'),
            'user_id.exists' => __('Choose a user account.'),
            'user_id.unique' => __('This user account is already linked to another employee.'),
            'phone.max' => __('A phone number can have at most 30 characters.'),
            'job_title.max' => __('A job title can have at most 100 characters.'),
        ];
    }
}
