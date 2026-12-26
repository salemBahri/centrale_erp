<?php

namespace App\Models\Core;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A person at a customer or a supplier. Created and changed through AddContact and UpdateContact. */
class Contact extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'role',
        'phone',
        'email',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function contactable(): MorphTo
    {
        return $this->morphTo();
    }
}
