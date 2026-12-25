<?php

namespace App\Actions\Core;

use App\Domain\Core\Audit\AuditDiff;
use App\Domain\Core\Audit\AuditEvent;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Writes one audit entry: who (the signed-in user unless given), what,
 * on which record, old and new values, and a reason where the rule needs
 * one. Hidden and ignored attributes never reach the table.
 */
final class RecordAuditEntry
{
    /**
     * @param array<string, mixed> $old
     * @param array<string, mixed> $new
     */
    public function handle(
        string $event,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?string $reason = null,
        ?int $actorId = null,
    ): AuditLog {
        $reason = $reason === null ? null : trim($reason);

        if (AuditEvent::requiresReason($event) && ($reason === null || $reason === '')) {
            throw ReasonRequired::forAction($event);
        }

        $hidden = config('rabt.audit.hidden', []);
        $ignored = config('rabt.audit.ignored', []);
        $old = AuditDiff::mask($old, $hidden, $ignored);
        $new = AuditDiff::mask($new, $hidden, $ignored);
        $actor = $actorId ?? Auth::id();

        return AuditLog::create([
            'user_id' => $actor === null ? null : (int) $actor,
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old === [] ? null : $old,
            'new_values' => $new === [] ? null : $new,
            'reason' => $reason === '' ? null : $reason,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
