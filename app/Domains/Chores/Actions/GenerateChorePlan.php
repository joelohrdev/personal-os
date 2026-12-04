<?php

namespace App\Domains\Chores\Actions;

use App\Domains\Chores\Enums\PlanSource;
use App\Domains\Chores\Models\ChorePlan;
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
 * Makes the cleaning plan for one week, Monday to Sunday, from the household's rooms. The AI
 * plans around the calendar when the person shares it; the even spread needs no AI and places
 * each room's visits apart while keeping every day's minutes level. Planning a week again
 * replaces that week's plan.
 */
class GenerateChorePlan
{
    public function __construct(private AskModel $askModel, private AiSettings $settings) {}

    public function handle(Household $household, User $user, CarbonImmutable $weekStart, PlanSource $source): ChorePlan
    {
        $rooms = Room::query()->forHousehold($household)->orderBy('name')->get();
        $days = array_map(fn (int $offset): string => $weekStart->addDays($offset)->toDateString(), range(0, 6));

        [$summary, $items] = $source === PlanSource::Ai
            ? $this->fromModel($household, $user, $rooms, $days)
            : [null, $this->spreadEvenly($rooms, $days)];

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

            return $plan;
        });
    }

    /**
     * Each visit to a room goes in its own slice of the week, on the slice's lightest day, so a
     * room cleaned three times lands roughly every other day. Longer rooms are placed first.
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
            $visits = max(1, min(7, $room->times_per_week));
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
     * @param  Collection<int, Room>  $rooms
     * @param  list<string>  $days
     * @return array{0: string, 1: list<array{room: Room, day: string, task: string}>}
     */
    private function fromModel(Household $household, User $user, Collection $rooms, array $days): array
    {
        if (! $this->settings->shares($user, AiCategory::Chores)) {
            throw new AiUnavailable('Rooms and chores are not shared with AI.');
        }

        $result = $this->askModel->handle(
            $household,
            $user,
            'Plan which rooms to clean on each day of the week from '.$days[0].' (Monday) to '.$days[6].' (Sunday). '
            .'The request lists the rooms: each must appear times_per_week times, on different days spread through the week. '
            .'Balance the minutes across the days, and keep days that are busy in the calendar records lighter. '
            .'For every visit write one short, concrete task (under 80 characters) based on what cleaning that room involves; vary the task when a room comes up more than once. '
            .'Use only the room ids given. Finish with a one or two sentence summary of how the week is balanced.',
            json_encode([
                'days' => array_map(fn (string $day): array => ['date' => $day, 'weekday' => CarbonImmutable::parse($day)->englishDayOfWeek], $days),
                'rooms' => $rooms->map(fn (Room $room): array => [
                    'room_id' => $room->id,
                    'name' => $room->name,
                    'cleaning' => $room->tasks,
                    'times_per_week' => $room->times_per_week,
                    'minutes' => $room->minutes ?? Room::DEFAULT_MINUTES,
                ])->values()->all(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            [AiCategory::Calendar],
            self::schema(),
        );

        /** @var array{summary: string, days: list<array{date: string, items: list<array{room_id: int, task: string}>}>} $answer */
        $answer = $result['answer'];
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

        return [trim($answer['summary']), $items];
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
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
            ],
            'required' => ['summary', 'days'],
            'additionalProperties' => false,
        ];
    }
}
