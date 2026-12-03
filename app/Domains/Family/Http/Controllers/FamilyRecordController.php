<?php

namespace App\Domains\Family\Http\Controllers;

use App\Domains\Family\Actions\ScheduleCheckIn;
use App\Domains\Family\Http\Requests\FamilyRecordRequest;
use App\Domains\Family\Models\FamilyContact;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\GiftIdea;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Contacts, important dates, gift ideas and check-ins that hang off the family hub.
 */
class FamilyRecordController extends Controller
{
    public function storeContact(FamilyRecordRequest $request): RedirectResponse
    {
        return $this->create($request, new FamilyContact($request->validated()), __('Contact added.'));
    }

    public function storeDate(FamilyRecordRequest $request): RedirectResponse
    {
        $date = CarbonImmutable::parse($request->string('date')->toString());

        return $this->create($request, new ImportantDate([
            'family_member_id' => $request->validated('family_member_id'),
            'title' => $request->validated('title'),
            'month' => $date->month,
            'day' => $date->day,
            'year' => $request->boolean('year_known') ? $date->year : null,
        ]), __('Date added.'));
    }

    public function storeGift(FamilyRecordRequest $request): RedirectResponse
    {
        return $this->create($request, new GiftIdea($request->validated()), __('Gift idea saved.'));
    }

    public function updateGift(FamilyRecordRequest $request, GiftIdea $gift): RedirectResponse
    {
        Gate::authorize('update', $gift);

        $gift->update($request->validated());

        return back();
    }

    public function storeCheckIn(FamilyRecordRequest $request, FamilyMember $member, ScheduleCheckIn $scheduleCheckIn): RedirectResponse
    {
        Gate::authorize('update', $member);
        Gate::authorize('create', Task::class);

        $scheduleCheckIn->handle($request->household(), $request->user(), $member, $request->integer('every_days'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Check-in reminder added to your tasks.')]);

        return back();
    }

    public function destroyContact(FamilyContact $contact): RedirectResponse
    {
        return $this->delete($contact);
    }

    public function destroyDate(ImportantDate $date): RedirectResponse
    {
        return $this->delete($date);
    }

    public function destroyGift(GiftIdea $gift): RedirectResponse
    {
        return $this->delete($gift);
    }

    private function create(FamilyRecordRequest $request, FamilyContact|ImportantDate|GiftIdea $record, string $message): RedirectResponse
    {
        Gate::authorize('create', $record::class);

        $record->household()->associate($request->household())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function delete(Model $record): RedirectResponse
    {
        Gate::authorize('delete', $record);

        $record->delete();

        return back();
    }
}
