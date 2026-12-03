<?php

namespace App\Domains\Privacy\Http\Controllers;

use App\Domains\Identity\Actions\RecordAuditEvent;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Privacy\Actions\BuildDataExport;
use App\Domains\Privacy\Actions\PruneExpiredRecords;
use App\Domains\Privacy\Http\Requests\ScheduleHouseholdDeletionRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DataController extends Controller
{
    /** Days between asking to delete a household and the data being removed. */
    public const int GRACE_DAYS = 14;

    public function edit(Request $request): Response
    {
        $household = $this->household($request);

        return Inertia::render('settings/data', [
            'household' => [
                'name' => $household->name,
                'deletion_scheduled_for' => $household->deletion_scheduled_for?->toIso8601String(),
            ],
            'isOwner' => $request->user()->can('update', $household),
            'retention' => [
                'graceDays' => self::GRACE_DAYS,
                'reminderDays' => PruneExpiredRecords::REMINDER_DAYS,
                'shoppingItemDays' => PruneExpiredRecords::SHOPPING_ITEM_DAYS,
            ],
        ]);
    }

    public function export(Request $request, BuildDataExport $buildExport): BinaryFileResponse
    {
        $household = $this->household($request);
        $path = $buildExport->handle($household, $request->user());
        $name = sprintf('%s-export-%s.zip', Str::slug($household->name) ?: 'household', $request->user()->localDate());

        return response()->download($path, $name, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend();
    }

    public function scheduleDeletion(ScheduleHouseholdDeletionRequest $request, RecordAuditEvent $audit): RedirectResponse
    {
        $household = $request->household();

        if ($household->deletion_scheduled_for === null) {
            $household->forceFill([
                'deletion_scheduled_for' => now()->addDays(self::GRACE_DAYS),
                'deletion_requested_by' => $request->user()->id,
            ])->save();
            $audit->handle($household, AuditAction::DeletionScheduled, $request->user(), $household);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => __('The household will be deleted in :days days. You can cancel until then.', ['days' => self::GRACE_DAYS])]);

        return back();
    }

    public function cancelDeletion(Request $request, RecordAuditEvent $audit): RedirectResponse
    {
        $household = $this->household($request);
        Gate::authorize('update', $household);

        if ($household->deletion_scheduled_for !== null) {
            $household->forceFill(['deletion_scheduled_for' => null, 'deletion_requested_by' => null])->save();
            $audit->handle($household, AuditAction::DeletionCancelled, $request->user(), $household);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deletion cancelled. Nothing was removed.')]);

        return back();
    }
}
