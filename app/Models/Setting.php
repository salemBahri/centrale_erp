<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Changes are written through App\Actions\Settings\ChangeSetting, which
 * checks the permission, validates the value and records the history.
 */
class Setting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'type',
        'value',
        'default_value',
        'options',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }
}
