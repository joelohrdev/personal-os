<?php

namespace App\Domains\Household\Http\Controllers;

use App\Domains\Household\Actions\ScheduleRenewalReminders;
use App\Domains\Household\Enums\AssetDocumentKind;
use App\Domains\Household\Enums\AssetType;
use App\Domains\Household\Http\Requests\AssetDocumentRequest;
use App\Domains\Household\Http\Requests\AssetRequest;
use App\Domains\Household\Http\Requests\MileageReadingRequest;
use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\AssetDocument;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Household\Models\MaintenanceLog;
use App\Domains\Household\Queries\UpcomingRenewals;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function index(Request $request, UpcomingRenewals $renewals): Response
    {
        $household = $this->household($request);
        $showArchived = $request->boolean('archived');

        return Inertia::render('assets/index', [
            'today' => $request->user()->localDate(),
            'showArchived' => $showArchived,
            'assets' => Asset::query()->forHousehold($household)
                ->when(! $showArchived, fn (Builder $query) => $query->whereNull('archived_at'))
                ->withCount('maintenanceItems', 'documents')
                ->orderBy('type')->orderBy('name')
                ->get(['id', 'type', 'name', 'brand', 'model', 'license_plate', 'current_mileage', 'warranty_expires_on', 'registration_expires_on', 'insurance_expires_on', 'archived_at']),
            'renewals' => $renewals->handle($household, $request->user()->localDate()),
            'assetTypes' => array_column(AssetType::cases(), 'value'),
            'canManage' => $request->user()->can('create', Asset::class),
        ]);
    }

    public function show(Request $request, Asset $asset): Response
    {
        Gate::authorize('view', $asset);

        $today = $request->user()->localDate();
        $items = $asset->maintenanceItems()->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')
            ->get(['id', 'asset_id', 'title', 'due_on', 'due_mileage', 'mileage_interval', 'recurrence_rule', 'provider']);

        return Inertia::render('assets/show', [
            'today' => $today,
            'asset' => $asset,
            'maintenance' => $items->map(fn (MaintenanceItem $item): array => [
                ...$item->only('id', 'title', 'due_mileage', 'mileage_interval', 'provider'),
                'due_on' => $item->due_on?->toDateString(),
                'is_due' => $item->isDue($today, $asset->current_mileage),
            ]),
            'history' => MaintenanceLog::query()
                ->whereIn('maintenance_item_id', $items->pluck('id'))
                ->join('maintenance_items', 'maintenance_items.id', '=', 'maintenance_logs.maintenance_item_id')
                ->latest('completed_on')->latest('maintenance_logs.id')
                ->limit(50)
                ->get(['maintenance_logs.id', 'maintenance_logs.maintenance_item_id', 'maintenance_items.title', 'completed_on', 'cost', 'maintenance_logs.provider', 'mileage', 'maintenance_logs.notes']),
            'mileage' => $asset->mileageReadings()->latest('recorded_on')->latest('id')->limit(20)->get(['id', 'recorded_on', 'mileage', 'notes']),
            'documents' => $asset->documents()->latest()->get(['id', 'kind', 'original_name', 'mime_type', 'size', 'created_at']),
            'assetTypes' => array_column(AssetType::cases(), 'value'),
            'documentKinds' => array_column(AssetDocumentKind::cases(), 'value'),
            'canManage' => $request->user()->can('update', $asset),
        ]);
    }

    public function update(AssetRequest $request, Asset $asset, ScheduleRenewalReminders $reminders): RedirectResponse
    {
        Gate::authorize('update', $asset);

        $asset->update($request->validated());
        $reminders->handle($asset);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function archive(Asset $asset, ScheduleRenewalReminders $reminders): RedirectResponse
    {
        Gate::authorize('update', $asset);

        $asset->forceFill(['archived_at' => $asset->archived_at === null ? now() : null])->save();
        $reminders->handle($asset);

        Inertia::flash('toast', ['type' => 'success', 'message' => $asset->archived_at ? __('Archived. Its history is kept.') : __('Restored.')]);

        return back();
    }

    public function storeMileage(MileageReadingRequest $request, Asset $asset): RedirectResponse
    {
        $asset->recordMileage($request->integer('mileage'), $request->string('recorded_on')->toString(), $request->user()->id, $request->input('notes'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mileage recorded.')]);

        return back();
    }

    public function storeDocument(AssetDocumentRequest $request, Asset $asset): RedirectResponse
    {
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs(
            sprintf('households/%d/assets/%d', $asset->getAttribute('household_id'), $asset->id),
            Str::uuid()->toString().'.'.$extension,
            AssetDocument::DISK,
        );

        $asset->documents()->create([
            'kind' => $request->string('kind')->toString(),
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'path' => $path,
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File added.')]);

        return back();
    }

    public function showDocument(AssetDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document->asset);

        return Storage::disk(AssetDocument::DISK)->download($document->path, $document->original_name);
    }

    public function destroyDocument(AssetDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document->asset);

        Storage::disk(AssetDocument::DISK)->delete($document->path);
        $document->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File deleted.')]);

        return back();
    }
}
