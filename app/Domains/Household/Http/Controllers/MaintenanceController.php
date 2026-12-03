<?php

namespace App\Domains\Household\Http\Controllers;

use App\Domains\Household\Actions\CompleteMaintenanceItem;
use App\Domains\Household\Actions\ScheduleRenewalReminders;
use App\Domains\Household\Enums\AssetType;
use App\Domains\Household\Http\Requests\AssetRequest;
use App\Domains\Household\Http\Requests\CompleteMaintenanceRequest;
use App\Domains\Household\Http\Requests\MaintenanceItemRequest;
use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\MaintenanceItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    public function index(Request $request): Response
    {
        $household = $this->household($request);

        return Inertia::render('maintenance/index', [
            'today' => $request->user()->localDate(),
            'items' => MaintenanceItem::query()->forHousehold($household)
                ->with('asset:id,name,type,current_mileage')
                ->whereHas('asset', fn ($query) => $query->whereNull('archived_at'))
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')
                ->get(['id', 'asset_id', 'title', 'recurrence_rule', 'mode', 'due_on', 'mileage_interval', 'due_mileage', 'provider']),
            'assets' => Asset::query()->forHousehold($household)->whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'type']),
            'assetTypes' => array_column(AssetType::cases(), 'value'),
            'canManage' => $request->user()->can('create', MaintenanceItem::class),
        ]);
    }

    public function storeAsset(AssetRequest $request, ScheduleRenewalReminders $reminders): RedirectResponse
    {
        Gate::authorize('create', Asset::class);

        $asset = new Asset($request->validated());
        $asset->household()->associate($request->household())->save();
        $reminders->handle($asset);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added :name.', ['name' => $asset->name])]);

        return back();
    }

    public function store(MaintenanceItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceItem::class);

        $item = new MaintenanceItem($request->itemAttributes());
        $item->household()->associate($request->household())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance item added.')]);

        return back();
    }

    public function show(Request $request, MaintenanceItem $item): Response
    {
        Gate::authorize('view', $item);

        $rule = $item->rule();

        return Inertia::render('maintenance/show', [
            'item' => [
                ...$item->only('id', 'asset_id', 'title', 'provider', 'notes', 'mileage_interval', 'due_mileage'),
                'due_on' => $item->due_on?->toDateString(),
                'mode' => $item->mode->value,
                'repeat' => $rule?->frequency->value ?? '',
                'repeat_interval' => $rule->interval ?? 3,
                'asset' => $item->asset->only('id', 'name', 'type', 'current_mileage'),
            ],
            'logs' => $item->logs()->latest('completed_on')->latest('id')->limit(50)->get(),
            'assets' => Asset::query()->forHousehold($this->household($request))->orderBy('name')->get(['id', 'name']),
            'today' => $request->user()->localDate(),
            'canManage' => $request->user()->can('update', $item),
        ]);
    }

    public function update(MaintenanceItemRequest $request, MaintenanceItem $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        $attributes = $request->itemAttributes();

        // Keep the original series anchor unless the schedule itself changed.
        if ($attributes['recurrence_rule'] === $item->recurrence_rule && $attributes['mode'] === $item->mode) {
            unset($attributes['starts_on']);
        }

        $item->update($attributes);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function complete(CompleteMaintenanceRequest $request, MaintenanceItem $item, CompleteMaintenanceItem $completeMaintenanceItem): RedirectResponse
    {
        Gate::authorize('update', $item);

        $completeMaintenanceItem->handle($item, $request->user(), $request->details(), $request->input('occurrence'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Logged. Next due :date.', ['date' => $item->due_on?->toFormattedDateString() ?? '—'])]);

        return back();
    }

    public function destroy(MaintenanceItem $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $item->delete();

        return to_route('maintenance.index');
    }
}
