<?php

namespace App\Models\Core;

use App\Models\Concerns\Auditable;
use App\Models\User;
use Database\Factories\Core\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Created and changed through App\Actions\Core\CreateEmployee and UpdateEmployee. The code is fixed once given. */
class Employee extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = ['code', 'name', 'department_id', 'user_id', 'phone', 'job_title', 'is_active'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
