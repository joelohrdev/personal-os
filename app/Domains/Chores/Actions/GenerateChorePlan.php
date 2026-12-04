<?php

namespace App\Domains\Chores\Actions;

use App\Domains\Chores\Enums\PlanSource;
use App\Domains\Chores\Models\ChorePlan;
use App\Domains\Chores\Models\ChorePlanItem;
use App\Domains\Chores\Models\ChoreRule;
use App\Domains\Chores\Models\Room;
use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Actions\AskModel;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Exceptions\AiUnavailable;
use App\Domains\Intelligence\Support\AiSettings;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes and changes the cleaning plan for one week, Monday to Sunday, from the household's
 * rooms and things to clean. The AI chooses how often anything without a set frequency is
 * cleaned, plans around the calendar when it is shared, and follows the household's remembered
 * rules. The even spread needs no AI. Planning a week again replaces that week's plan.
 */
class GenerateChorePlan
{
    private const string PLANNING = 'Plan which rooms and things to clean on each day of the week. '
        .'Each entry in "rooms" must appear times_per_week times, on different days spread through the week. When times_per_week is null, choose a sensible number for that kind of space or chore yourself (a litter box or kitchen often, a guest room rarely). '
        .'Follow every rule in "rules" exactly; they are the household\'s standing preferences. '
        .'Balance the minutes across the days, and keep days that are busy in the calendar records lighter. '
        .'For every visit write one short, concrete task (under 80 characters) based on what the cleaning involves; vary the task when something comes up more than once. '
        .'Use only the room ids given. Write a one or two sentence summary of how the week is laid out.';

    public function __construct(private AskModel $askModel, private AiSettings $settings) {}

    public function handle(Household $household, User $user, CarbonImmutable $weekStart, PlanSource $source): ChorePlan
    {
        $rooms = $this->rooms($household);
        $days = $this->days($weekStart);

        if ($source === PlanSource::Even) {
            return $this->save($household, $user, $weekStart, $source, null, $this->spreadEvenly($rooms, $days));
        }

        $answer = $this->ask($household, $user, $rooms, $days, 'The week runs from '.$days[0].' (Monday) to '.$days[6].' (Sunday). '.self::PLANNING, [], self::schema());

        return $this->save($household, $user, $weekStart, $source, trim($answer['summary']), $this->itemsFrom($answer, $rooms, $days));
    }

    /**
     * Change an existing week as the person asks. A lasting preference ("every Friday") is
     * remembered for future weeks; a one-off change ("skip the kitchen Wednesday") is not.
     * Chores already ticked off stay ticked when they keep their room and day.
     */
    public function revise(ChorePlan $plan, User $user, string $request): ChorePlan
    {
        $household = Household::query()->findOrFail($plan->household_id);
        $rooms = $this->rooms($household);
        $days = $this->days(CarbonImmutable::parse($plan->week_start));

        $current = $plan->items()->orderBy('day')->get()->map(fn (ChorePlanItem $item): array => [
            'date' => $item->day->toDateString(),
            'room_id' => $item->room_id,
            'room' => $item->room_name,
            'task' => $item->task,
            'done' => $item->done_at !== null,
        ])->all();

        $answer = $this->ask($household, $user, $rooms, $days,
            'The week runs from '.$days[0].' (Monday) to '.$days[6].' (Sunday). "current_plan" is this week\'s plan and "change" is what the person wants different. '
            .'Return the whole week again with that change made, keeping everything the change does not touch where it is. '
            .'Then decide whether the change is a lasting preference for every week (for example "litter boxes every Friday" or "never clean on Sundays") or only about this week (for example "skip the kitchen on Wednesday, I am away"). '
            .'If it is lasting, set "remember" to a short rule in the person\'s terms, under 120 characters, such as "Clean the litter boxes every Friday"; otherwise set it to null. '
            .'Follow the existing rules too, unless the change replaces one; list the rule_id of every rule the change replaces or contradicts in "forget_rule_ids". Summarise in one or two sentences what changed.',
            ['current_plan' => $current, 'change' => $request],
            self::schema(withRule: true),
        );

        $items = $this->itemsFrom($answer, $rooms, $days);
        $done = $plan->items()->whereNotNull('done_at')->get()
            ->keyBy(fn (ChorePlanItem $item): string => $item->room_id.'|'.$item->day->toDateString());
        $rule = is_string($answer['remember'] ?? null) ? Str::limit(trim($answer['remember']), 200, '') : '';
        $forget = array_values(array_filter($answer['forget_rule_ids'] ?? [], 'is_int'));

        return DB::transaction(function () use ($household, $user, $plan, $answer, $items, $done, $rule, $forget): ChorePlan {
            ChoreRule::query()->forHousehold($household)->whereKey($forget)->delete();

            if ($rule !== '') {
                $remembered = new ChoreRule;
                $remembered->forceFill(['household_id' => $household->id, 'rule' => $rule, 'created_by' => $user->id])->save();
            }

            $saved = $this->save($household, $user, CarbonImmutable::parse($plan->week_start), PlanSource::Ai, trim($answer['summary']), $items);

            foreach ($saved->items as $item) {
                $previous = $done->get($item->room_id.'|'.$item->day->toDateString());

                if ($previous instanceof ChorePlanItem) {
                    $item->forceFill(['done_at' => $previous->done_at, 'done_by' => $previous->done_by])->save();
                }
            }

            return $saved;
        });
    }

    /**
     * Each visit goes in its own slice of the week, on the slice's lightest day, so something
     * cleaned three times lands roughly every other day. Longer jobs are placed first.
     *
     * @param  Collection<int, Room>  $rooms
     * @param  list<string>  $days
     * @return list<array{room: Room, day: string, task: string}>
     */
    public function spreadEvenly(Collection $rooms, array $days): array
    {
        $load = array_fill(0, 7, 0);
        $items = [];

        foreach ($rooms->sortByDesc(fn (Room $room): int => $room->minutes ?? Room::DEFAULT_MINUTES) as $room) {
            $visits = $room->visitsPerWeek();
            $minutes = $room->minutes ?? Room::DEFAULT_MINUTES;

            for ($visit = 0; $visit < $visits; $visit++) {
                $day = intdiv($visit * 7, $visits);

                for ($candidate = $day + 1; $candidate < intdiv(($visit + 1) * 7, $visits); $candidate++) {
                    if ($load[$candidate] < $load[$day]) {
                        $day = $candidate;
                    }
                }

                $load[$day] += $minutes;
                $items[] = ['room' => $room, 'day' => $days[$day], 'task' => $room->taskLabel()];
            }
        }

        usort($items, fn (array $a, array $b): int => [$a['day'], $a['room']->name] <=> [$b['day'], $b['room']->name]);

        return $items;
    }

    /**
     * @return Collection<int, Room>
     */
    private function rooms(Household $household): Collection
    {
        return Room::query()->forHousehold($household)->orderBy('name')->get();
    }

    /**
     * @return list<string>
     */
    private function days(CarbonImmutable $weekStart): array
    {
        return array_map(fn (int $offset): string => $weekStart->addDays($offset)->toDateString(), range(0, 6));
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @param  list<string>  $days
     * @param  array<string, mixed>  $extra
     * @param  array<string, mixed>  $schema
     * @return array{summary: string, remember?: string|null, forget_rule_ids?: list<int>, days: list<array{date: string, items: list<array{room_id: int, task: string}>}>}
     */
    private function ask(Household $household, User $user, Collection $rooms, array $days, string $task, array $extra, array $schema): array
    {
        if (! $this->settings->shares($user, AiCategory::Chores)) {
            throw new AiUnavailable('Rooms and chores are not shared with AI.');
        }

        $result = $this->askModel->handle(
            $household,
            $user,
            $task,
            json_encode([
                'days' => array_map(fn (string $day): array => ['date' => $day, 'weekday' => CarbonImmutable::parse($day)->englishDayOfWeek], $days),
                'rooms' => $rooms->map(fn (Room $room): array => [
                    'room_id' => $room->id,
                    'name' => $room->name,
                    'cleaning' => $room->tasks,
                    'times_per_week' => $room->times_per_week,
                    'minutes' => $room->minutes ?? Room::DEFAULT_MINUTES,
                ])->values()->all(),
                'rules' => ChoreRule::query()->forHousehold($household)->oldest('id')->get()
                    ->map(fn (ChoreRule $rule): array => ['rule_id' => $rule->id, 'rule' => $rule->rule])->all(),
                ...$extra,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            [AiCategory::Calendar],
            $schema,
        );

        /** @var array{summary: string, remember?: string|null, forget_rule_ids?: list<int>, days: list<array{date: string, items: list<array{room_id: int, task: string}>}>} $answer */
        $answer = $result['answer'];

        return $answer;
    }

    /**
     * Keep only days in the week and rooms of this household.
     *
     * @param  array{days: list<array{date: string, items: list<array{room_id: int, task: string}>}>}  $answer
     * @param  Collection<int, Room>  $rooms
     * @param  list<string>  $days
     * @return list<array{room: Room, day: string, task: string}>
     */
    private function itemsFrom(array $answer, Collection $rooms, array $days): array
    {
        $byId = $rooms->keyBy('id');
        $items = [];

        foreach ($answer['days'] as $day) {
            if (! in_array($day['date'], $days, true)) {
                continue;
            }

            foreach ($day['items'] as $item) {
                $room = $byId->get($item['room_id']);
                $task = Str::limit(trim($item['task']), 250);

                if ($room instanceof Room && $task !== '') {
                    $items[] = ['room' => $room, 'day' => $day['date'], 'task' => $task];
                }
            }
        }

        if ($items === []) {
            throw new AiUnavailable('The AI plan did not use any of your rooms.');
        }

        usort($items, fn (array $a, array $b): int => $a['day'] <=> $b['day']);

        return $items;
    }

    /**
     * @param  list<array{room: Room, day: string, task: string}>  $items
     */
    private function save(Household $household, User $user, CarbonImmutable $weekStart, PlanSource $source, ?string $summary, array $items): ChorePlan
    {
        return DB::transaction(function () use ($household, $user, $weekStart, $source, $summary, $items): ChorePlan {
            $plan = ChorePlan::query()->forHousehold($household)->where('week_start', $weekStart->toDateString())->first()
                ?? new ChorePlan;

            $plan->forceFill([
                'household_id' => $household->id,
                'week_start' => $weekStart->toDateString(),
                'source' => $source,
                'summary' => $summary,
                'created_by' => $user->id,
            ])->save();

            $plan->items()->delete();
            $plan->items()->createMany(array_map(fn (array $item): array => [
                'room_id' => $item['room']->id,
                'room_name' => $item['room']->name,
                'day' => $item['day'],
                'task' => $item['task'],
            ], $items));

            return $plan->load('items');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(bool $withRule = false): array
    {
        $properties = [
            'summary' => ['type' => 'string', 'maxLength' => 600],
            'days' => [
                'type' => 'array',
                'maxItems' => 7,
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string'],
                        'items' => [
                            'type' => 'array',
                            'maxItems' => 30,
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'room_id' => ['type' => 'integer'],
                                    'task' => ['type' => 'string', 'maxLength' => 200],
                                ],
                                'required' => ['room_id', 'task'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['date', 'items'],
                    'additionalProperties' => false,
                ],
            ],
        ];

        if ($withRule) {
            $properties['remember'] = ['type' => ['string', 'null'], 'maxLength' => 200];
            $properties['forget_rule_ids'] = ['type' => 'array', 'maxItems' => 20, 'items' => ['type' => 'integer']];
        }

        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
