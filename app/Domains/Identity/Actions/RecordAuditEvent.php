<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Models\AuditLog;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use InvalidArgumentException;

class RecordAuditEvent
{
    /**
     * Record who changed what. Only field names are stored, never their values.
     *
     * @param  list<string>  $changedFields
     */
    public function handle(
        Household $household,
        AuditAction $action,
        ?User $actor,
        Household $subject,
        array $changedFields = [],
    ): AuditLog {
        if (! $subject->is($household)) {
            throw new InvalidArgumentException('The audit subject does not belong to the household.');
        }

        return $household->auditLogs()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'safe_metadata' => $changedFields === [] ? null : ['fields' => $changedFields],
        ]);
    }
}
