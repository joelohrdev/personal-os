<?php

namespace App\Domains\Intelligence\Support;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Chores\Models\ChorePlanItem;
use App\Domains\Chores\Models\Room;
use App\Domains\Documents\Http\Controllers\DocumentController;
use App\Domains\Documents\Models\Document;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Finance\Models\Bill;
use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Models\Goal;
use App\Domains\Habits\Models\Habit;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Picks the few records a model needs, from only the categories the person shares, through the
 * same scoping rules as the data export: shared household records, plus only this person's own
 * journal and habits, and documents they are allowed to open.
 * Each record carries a stable id and a link so answers can point back to their source.
 */
class ContextBuilder
{
    /**
     * @param  list<AiCategory>  $categories
     * @return list<array{id: string, type: string, title: string, date: string|null, detail: string|null, url: string}>
     */
    public function records(Household $household, User $user, array $categories): array
    {
        $limit = (int) config('ai.max_context_records', 60);
        $records = [];

        foreach ($categories as $category) {
            foreach ($this->fetch($category, $household, $user, $limit) as $record) {
                $records[] = $record;
            }
        }

        return array_slice($records, 0, $limit);
    }

    /**
     * Records as the untrusted part of a prompt. JSON with <, > and & escaped, so no field
     * can close the tag or pose as instructions outside it.
     *
     * @param  list<array<string, mixed>>  $records
     */
    public static function asPromptData(array $records): string
    {
        return "<records>\n".json_encode($records, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n</records>";
    }

    /**
     * @return list<array{id: string, type: string, title: string, date: string|null, detail: string|null, url: string}>
     */
    private function fetch(AiCategory $category, Household $household, User $user, int $limit): array
    {
        $rows = match ($category) {
            AiCategory::Tasks => Task::query()->forHousehold($household)->whereIn('status', TaskStatus::open())->whereNull('archived_at')
                ->orderByRaw('due_on is null')->orderBy('due_on')->limit($limit)->get()
                ->map(fn (Task $task) => $this->record('task', $task->id, $task->title, $task->due_on?->toDateString(), $task->status->value, route('tasks.show', $task))),
            AiCategory::Calendar => CalendarEvent::query()->forHousehold($household)->where('local_end_date', '>=', now()->toDateString())->where('local_start_date', '<=', now()->addDays(14)->toDateString())
                ->orderBy('starts_at')->limit($limit)->get()
                ->map(fn (CalendarEvent $event) => $this->record('event', $event->id, $event->title, $event->starts_at?->toIso8601String(), $event->location, route('calendar.events.show', $event))),
            AiCategory::Inbox => InboxItem::query()->forHousehold($household)->whereNull('processed_at')->latest('id')->limit($limit)->get()
                ->map(fn (InboxItem $item) => $this->record('inbox', $item->id, $item->raw_text, $item->created_at?->toIso8601String(), null, route('inbox.index'))),
            AiCategory::Goals => Goal::query()->forHousehold($household)->whereIn('status', [GoalStatus::NotStarted, GoalStatus::Active])->orderByRaw('due_on is null')->orderBy('due_on')->limit($limit)->get()
                ->map(fn (Goal $goal) => $this->record('goal', $goal->id, $goal->title, $goal->due_on?->toDateString(), $goal->progress === null ? null : $goal->progress.'%', route('goals.show', $goal))),
            AiCategory::Habits => Habit::query()->forHousehold($household)->whereBelongsTo($user)->whereNull('archived_at')->orderBy('name')->limit($limit)->get()
                ->map(fn (Habit $habit) => $this->record('habit', $habit->id, $habit->name, null, null, route('habits.show', $habit))),
            AiCategory::Bills => Bill::query()->forHousehold($household)->whereNull('cancelled_at')->whereNotNull('next_due_on')->orderBy('next_due_on')->limit($limit)->get()
                ->map(fn (Bill $bill) => $this->record('bill', $bill->id, $bill->name, $bill->next_due_on?->toDateString(), $bill->amount.' '.$bill->currency, route('bills.show', $bill))),
            AiCategory::Journal => JournalEntry::query()->forHousehold($household)->whereBelongsTo($user)->latest('local_date')->limit(min($limit, 14))->get()
                ->map(fn (JournalEntry $entry) => $this->record('journal', $entry->id, $entry->title ?? $entry->local_date->toDateString(), $entry->local_date->toDateString(), $entry->body, route('journal.show', $entry))),
            AiCategory::Documents => DocumentController::visibleQuery($household, $user)->orderByRaw('expires_on is null')->orderBy('expires_on')->limit($limit)->get()
                ->map(fn (Document $document) => $this->record('document', $document->id, $document->title, $document->expires_on?->toDateString(), $document->category->value, route('documents.show', $document))),
            AiCategory::Family => FamilyMember::query()->forHousehold($household)->orderBy('name')->limit($limit)->get()
                ->map(fn (FamilyMember $member) => $this->record('family', $member->id, $member->name, $member->birthday?->toDateString(), $member->relationship->value, route('family.show', $member))),
            AiCategory::Chores => Room::query()->forHousehold($household)->orderBy('name')->limit($limit)->get()
                ->map(fn (Room $room) => $this->record('room', $room->id, $room->name, null, $room->times_per_week.' times a week, '.($room->minutes ?? Room::DEFAULT_MINUTES).' minutes: '.$room->taskLabel(), route('chores.index')))
                ->concat(ChorePlanItem::query()->whereHas('plan', fn ($query) => $query->where('household_id', $household->id))
                    ->whereBetween('day', [$user->localDate(), now()->addDays(7)->toDateString()])
                    ->orderBy('day')->orderBy('room_name')->limit($limit)->get()
                    ->map(fn (ChorePlanItem $item) => $this->record('chore', $item->id, $item->room_name.': '.$item->task, $item->day->toDateString(), $item->done_at === null ? 'to do' : 'done', route('chores.index')))),
        };

        return array_values($rows->all());
    }

    /**
     * @return array{id: string, type: string, title: string, date: string|null, detail: string|null, url: string}
     */
    private function record(string $type, int $id, string $title, ?string $date, ?string $detail, string $url): array
    {
        $max = (int) config('ai.max_field_length', 500);

        return [
            'id' => $type.':'.$id,
            'type' => $type,
            'title' => Str::limit($title, $max),
            'date' => $date,
            'detail' => $detail === null ? null : Str::limit($detail, $max),
            'url' => $url,
        ];
    }
}
