<?php

namespace App\Models\Core;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslatedNames;
use Database\Factories\Core\DepartmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Created and changed through App\Actions\Core\CreateDepartment and UpdateDepartment. */
class Department extends Model
{
    use Auditable;
    use HasFactory;
    use HasTranslatedNames;

    protected $fillable = ['code', 'names', 'is_active'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['names' => 'array', 'is_active' => 'boolean'];
    }

    protected static function newFactory(): DepartmentFactory
    {
        return DepartmentFactory::new();
    }

    public function workCenters(): HasMany
    {
        return $this->hasMany(WorkCenter::class);
    }
}
