<?php

namespace App\Domains\Journal\Http\Controllers;

use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Household;
use App\Domains\Journal\Enums\JournalEntryKind;
use App\Domains\Journal\Http\Requests\JournalEntryRequest;
use App\Domains\Journal\Models\JournalEntry;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'tag' => ['nullable', 'string', 'max:32'],
            'kind' => ['nullable', Rule::enum(JournalEntryKind::class)],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $tag = mb_strtolower(trim((string) ($filters['tag'] ?? '')));
        $kind = (string) ($filters['kind'] ?? '');
        $today = CarbonImmutable::parse($user->localDate());

        return Inertia::render('journal/index', [
            'today' => $today->toDateString(),
            'filters' => ['search' => $search, 'tag' => $tag, 'kind' => $kind],
            'kinds' => array_column(JournalEntryKind::cases(), 'value'),
            'tags' => $this->tagsOf($user),
            'entries' => JournalEntry::query()->whereBelongsTo($user)
                ->matching($search, $tag)
                ->when($kind !== '', fn (Builder $query) => $query->where('kind', $kind))
                ->latest('local_date')->latest('id')
                ->paginate(20, ['id', 'kind', 'local_date', 'title', 'body', 'tags'])
                ->withQueryString()
                ->through(fn (JournalEntry $entry): array => $this->summary($entry)),
            'onThisDay' => JournalEntry::query()->whereBelongsTo($user)
                ->whereMonth('local_date', $today->month)->whereDay('local_date', $today->day)
                ->where('local_date', '<', $today->toDateString())
                ->latest('local_date')->limit(5)
                ->get(['id', 'kind', 'local_date', 'title', 'body', 'tags'])
                ->map(fn (JournalEntry $entry): array => $this->summary($entry)),
            'lifeAreas' => $this->lifeAreas($this->household($request)),
        ]);
    }

    public function store(JournalEntryRequest $request): RedirectResponse
    {
        $entry = new JournalEntry($request->noteAttributes());
        $entry->household()->associate($request->household());
        $entry->user()->associate($request->user())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry saved.')]);

        return to_route('journal.show', $entry);
    }

    public function show(Request $request, JournalEntry $entry): Response
    {
        Gate::authorize('view', $entry);

        return Inertia::render('journal/show', [
            'entry' => [...$entry->load('lifeArea:id,name,color')->toArray(), 'body_html' => $entry->body_html],
            'kinds' => array_column(JournalEntryKind::cases(), 'value'),
            'lifeAreas' => $this->lifeAreas($this->household($request), $entry->life_area_id),
        ]);
    }

    public function update(JournalEntryRequest $request, JournalEntry $entry): RedirectResponse
    {
        $entry->update($request->noteAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry saved.')]);

        return back();
    }

    public function destroy(JournalEntry $entry): RedirectResponse
    {
        Gate::authorize('delete', $entry);

        $entry->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry deleted.')]);

        return to_route('journal.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(JournalEntry $entry): array
    {
        return [
            ...$entry->only('id', 'kind', 'title', 'tags'),
            'local_date' => $entry->local_date->toDateString(),
            'excerpt' => Str::limit(Str::squish($entry->body), 200),
        ];
    }

    /**
     * @return list<string>
     */
    private function tagsOf(User $user): array
    {
        return array_values(JournalEntry::query()->whereBelongsTo($user)->pluck('tags')
            ->flatten()->map(fn (mixed $tag): string => (string) $tag)->unique()->sort()->values()->all());
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function lifeAreas(Household $household, ?int $currentId = null): array
    {
        return array_values(LifeArea::query()->forHousehold($household)
            ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('id', $currentId))
            ->orderBy('position')->orderBy('name')->get(['id', 'name'])
            ->map(fn (LifeArea $area): array => ['id' => $area->id, 'name' => $area->name])->all());
    }
}
