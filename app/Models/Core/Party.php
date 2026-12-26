<?php

namespace App\Models\Core;

use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * What customers and suppliers have in common. Created and changed through
 * App\Actions\Core\CreateParty and UpdateParty; the code never changes.
 */
abstract class Party extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'kind',
        'phone',
        'email',
        'address_line',
        'city',
        'governorate',
        'country',
        'tax_id',
        'notes',
        'is_active',
    ];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'kind' => PartyKind::class,
            'is_active' => 'boolean',
        ];
    }

    abstract public function partyType(): PartyType;

    public function contacts(): MorphMany
    {
        return $this->morphMany(Contact::class, 'contactable');
    }
}
