<?php

namespace App\Domains\Journal\Http\Controllers;

use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Household;
use App\Domains\Journal\Enums\LearningKind;
use App\Domains\Journal\Enums\LearningStatus;
use App\Domains\Journal\Http\Requests\LearningItemRequest;
use App\Domains\Journal\Models\LearningItem;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'tag' => ['nullable', 'string', 'max:32'],
            'kind' => ['nullable', Rule::enum(LearningKind::class)],
            'status' => ['nullable', Rule::enum(LearningStatus::class)],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $tag = mb_strtolower(trim((string) ($filters['tag'] ?? '')));
        $kind = (string) ($filters['kind'] ?? '');
        $status = (string) ($filters['status'] ?? '');

        return Inertia::render('learning/index', [
            'filters' => ['search' => $search, 'tag' => $tag, 'kind' => $kind, 'status' => $status],
            ...$this->options(),
            'tags' => $this->tagsOf($user),
            'items' => LearningItem::query()->whereBelongsTo($user)
                ->matching($search, $tag)
                ->when($kind !== '', fn (Builder $query) => $query->where('kind', $kind))
                ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
                ->orderByRaw("case status when 'in_progress' then 0 when 'to_explore' then 1 else 2 end")
                ->latest('updated_at')->latest('id')
                ->paginate(30, ['id', 'kind', 'status', 'title', 'url', 'body', 'tags', 'updated_at'])
                ->withQueryString()
                ->through(fn (LearningItem $item): array => [
                    ...$item->only('id', 'kind', 'status', 'title', 'url', 'tags'),
                    'excerpt' => Str::limit(Str::squish((string) $item->body), 160),
                ]),
            'lifeAreas' => $this->lifeAreas($this->household($request)),
        ]);
    }

    public function store(LearningItemRequest $request): RedirectResponse
    {
        $item = new LearningItem($request->noteAttributes());
        $item->household()->associate($request->household());
        $item->user()->associate($request->user());
        $this->stampFinished($item);
        $item->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved to learning.')]);

        return back();
    }

    public function show(Request $request, LearningItem $item): Response
    {
        Gate::authorize('view', $item);

        return Inertia::render('learning/show', [
            'item' => [...$item->load('lifeArea:id,name,color')->toArray(), 'body_html' => $item->body_html],
            ...$this->options(),
            'lifeAreas' => $this->lifeAreas($this->household($request), $item->life_area_id),
        ]);
    }

    public function update(LearningItemRequest $request, LearningItem $item): RedirectResponse
    {
        $item->fill($request->noteAttributes());
        $this->stampFinished($item);
        $item->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function destroy(LearningItem $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $item->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deleted.')]);

        return to_route('learning.index');
    }

    private function stampFinished(LearningItem $item): void
    {
        if ($item->status === LearningStatus::Done && $item->finished_at === null) {
            $item->forceFill(['finished_at' => now()]);
        } elseif ($item->status !== LearningStatus::Done) {
            $item->forceFill(['finished_at' => null]);
        }
    }

    /**
     * @return array{kinds: list<string>, statuses: list<string>}
     */
    private function options(): array
    {
        return [
            'kinds' => array_column(LearningKind::cases(), 'value'),
            'statuses' => array_column(LearningStatus::cases(), 'value'),
        ];
    }

    /**
     * @return list<string>
     */
    private function tagsOf(User $user): array
    {
        return array_values(LearningItem::query()->whereBelongsTo($user)->pluck('tags')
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
