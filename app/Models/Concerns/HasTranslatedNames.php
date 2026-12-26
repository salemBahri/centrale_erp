<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** For records with a `code` and a `names` JSON column holding ar, fr and en. */
trait HasTranslatedNames
{
    /** The name in the given language (default: the current one), else the first one available, else the code. */
    public function displayName(?string $locale = null): string
    {
        $names = array_filter((array) $this->names, static fn ($name): bool => is_string($name) && trim($name) !== '');

        return (string) ($names[$locale ?? app()->getLocale()] ?? (reset($names) ?: $this->code));
    }

    /** Matches the code or a name in any language, ignoring capitals. */
    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%' . addcslashes(mb_strtolower($term), '%_\\') . '%';

        $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(code) LIKE ?', [$like]);

            foreach (['ar', 'fr', 'en'] as $locale) {
                $q->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(names, '\$.{$locale}'))) LIKE ?", [$like]);
            }
        });
    }
}
