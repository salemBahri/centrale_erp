<?php

namespace App\Models\Core;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslatedNames;
use Database\Factories\Core\OperationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Created and changed through App\Actions\Core\CreateOperation and UpdateOperation. */
class Operation extends Model
{
    use Auditable;
    use HasFactory;
    use HasTranslatedNames;

    protected $fillable = ['code', 'names', 'department_id', 'default_work_center_id', 'is_active'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['names' => 'array', 'is_active' => 'boolean'];
    }

    protected static function newFactory(): OperationFactory
    {
        return OperationFactory::new();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function defaultWorkCenter(): BelongsTo
    {
        return $this->belongsTo(WorkCenter::class, 'default_work_center_id');
    }
}
