<?php

namespace App\Models\Concerns;

use App\Actions\Core\RecordAuditEntry;
use App\Domain\Core\Audit\AuditDiff;
use App\Domain\Core\Audit\AuditEvent;
use Illuminate\Database\Eloquent\Model;

/**
 * Records created / updated / deleted automatically, with old and new
 * values of the attributes that changed. Business events that need a
 * reason (stock corrections, cancellations, overrides) are recorded
 * explicitly with RecordAuditEntry instead.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(static function (Model $model): void {
            self::recordAudit(
                AuditEvent::CREATED,
                $model,
                AuditDiff::between([], $model->getAttributes(), $model->auditHidden(), $model->auditIgnored()),
            );
        });

        static::updated(static function (Model $model): void {
            $changes = $model->getChanges();

            self::recordAudit(
                AuditEvent::UPDATED,
                $model,
                AuditDiff::between(
                    array_intersect_key($model->getRawOriginal(), $changes),
                    $changes,
                    $model->auditHidden(),
                    $model->auditIgnored(),
                ),
            );
        });

        static::deleted(static function (Model $model): void {
            self::recordAudit(
                AuditEvent::DELETED,
                $model,
                AuditDiff::between($model->getAttributes(), [], $model->auditHidden(), $model->auditIgnored()),
            );
        });
    }

    /** @return list<string> attributes recorded as changed, without their value */
    public function auditHidden(): array
    {
        return config('rabt.audit.hidden', []);
    }

    /** @return list<string> attributes never recorded */
    public function auditIgnored(): array
    {
        return config('rabt.audit.ignored', []);
    }

    /** @param array{old: array<string, mixed>, new: array<string, mixed>} $diff */
    private static function recordAudit(string $event, Model $model, array $diff): void
    {
        if ($diff['old'] === [] && $diff['new'] === []) {
            return;
        }

        app(RecordAuditEntry::class)->handle($event, $model, $diff['old'], $diff['new']);
    }
}
