<?php

namespace App\Models\Core;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslatedNames;
use Database\Factories\Core\WorkCenterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Created and changed through App\Actions\Core\CreateWorkCenter and UpdateWorkCenter. */
class WorkCenter extends Model
{
    use Auditable;
    use HasFactory;
    use HasTranslatedNames;

    protected $fillable = ['code', 'department_id', 'names', 'is_active'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['names' => 'array', 'is_active' => 'boolean'];
    }

    protected static function newFactory(): WorkCenterFactory
    {
        return WorkCenterFactory::new();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
