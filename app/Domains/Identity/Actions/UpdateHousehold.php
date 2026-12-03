<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateHousehold
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(Household $household, User $actor, string $name): void
    {
        DB::transaction(function () use ($household, $actor, $name): void {
            $household->fill(['name' => $name]);

            if (! $household->isDirty()) {
                return;
            }

            $changedFields = array_keys($household->getDirty());
            $household->save();

            $this->recordAuditEvent->handle($household, AuditAction::HouseholdUpdated, $actor, $household, $changedFields);
        });
    }
}
