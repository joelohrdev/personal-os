<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateHousehold
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array<string, string|float|null>  $attributes
     */
    public function handle(Household $household, User $actor, array $attributes): void
    {
        DB::transaction(function () use ($household, $actor, $attributes): void {
            $household->fill($attributes);

            if (! $household->isDirty()) {
                return;
            }

            $changedFields = array_keys($household->getDirty());
            $household->save();

            $this->recordAuditEvent->handle($household, AuditAction::HouseholdUpdated, $actor, $household, $changedFields);
        });
    }
}
