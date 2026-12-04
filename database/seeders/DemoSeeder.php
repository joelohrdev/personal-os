<?php

namespace Database\Seeders;

use App\Domains\Calendar\Actions\SaveCalendarEvent;
use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Chores\Actions\GenerateChorePlan;
use App\Domains\Chores\Enums\PlanSource;
use App\Domains\Chores\Models\Room;
use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Models\Document;
use App\Domains\Family\Enums\GiftStatus;
use App\Domains\Family\Enums\Relationship;
use App\Domains\Family\Models\FamilyContact;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\GiftIdea;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Finance\Enums\BillKind;
use App\Domains\Finance\Models\Bill;
use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Goals\Enums\GoalLevel;
use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Models\Habit;
use App\Domains\Household\Enums\AssetType;
use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Identity\Actions\CreateOwner;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Projects\Enums\ProjectStatus;
use App\Domains\Projects\Models\Project;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Tasks\Enums\RecurrenceMode;
use App\Domains\Tasks\Enums\TaskPriority;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A lived-in household for trying the app locally. Dates are relative to today, so the Today
 * page, calendar and reminders always have something current to show.
 *
 * Sign in with any of these (password "password"):
 * - demo@example.com  owner
 * - alex@example.com  adult, can edit household records
 * - sam@example.com   member, view only
 */
class DemoSeeder extends Seeder
{
    public const string TIMEZONE = 'America/Chicago';

    public const string PASSWORD = 'password';

    private CarbonImmutable $today;

    public function run(CreateOwner $createOwner, SaveCalendarEvent $saveCalendarEvent, GenerateChorePlan $generateChorePlan): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo seeder never runs in production.');
        }

        if (User::query()->where('email', 'demo@example.com')->exists()) {
            $this->command?->warn('Demo data already exists. Run migrate:fresh --seed to start over.');

            return;
        }

        $this->today = CarbonImmutable::now(self::TIMEZONE)->startOfDay();

        $owner = $createOwner->handle('Jordan Rivera', 'demo@example.com', self::PASSWORD, 'The Riveras', self::TIMEZONE);
        $household = $owner->currentHousehold() ?? throw new RuntimeException('The owner has no household.');
        $alex = $this->member($household, 'Alex Rivera', 'alex@example.com', HouseholdRole::Adult);
        $this->member($household, 'Sam Rivera', 'sam@example.com', HouseholdRole::Member);

        $family = $this->family($household, $owner, $alex);
        $this->calendar($household, $saveCalendarEvent, $family);
        $this->tasks($household, $owner, $family);
        $this->goalsAndHabits($household, $owner);
        $this->finances($household);
        $this->shopping($household, $owner);
        $this->chores($household, $owner, $generateChorePlan);
        $this->homeAndDocuments($household, $family);
        $this->journal($household, $owner);

        $this->command?->info('Demo household ready. Sign in as demo@example.com, alex@example.com or sam@example.com with password "password".');
    }

    private function date(int $days): string
    {
        return $this->today->addDays($days)->toDateString();
    }

    private function member(Household $household, string $name, string $email, HouseholdRole $role): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD, 'timezone' => self::TIMEZONE]);
        $household->memberships()->create(['user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    /**
     * @return array<string, FamilyMember>
     */
    private function family(Household $household, User $owner, User $alex): array
    {
        $people = [
            'jordan' => ['name' => 'Jordan', 'relationship' => Relationship::Me, 'birthday' => '1987-04-12', 'color' => '#2563eb', 'user_id' => $owner->id],
            'alex' => ['name' => 'Alex', 'relationship' => Relationship::Partner, 'birthday' => '1988-'.$this->today->addDays(9)->format('m-d'), 'color' => '#db2777', 'user_id' => $alex->id],
            'maya' => ['name' => 'Maya', 'relationship' => Relationship::Child, 'birthday' => '2016-09-03', 'color' => '#16a34a'],
            'leo' => ['name' => 'Leo', 'relationship' => Relationship::Child, 'birthday' => '2019-02-21', 'color' => '#ea580c'],
            'grandma' => ['name' => 'Grandma Rose', 'relationship' => Relationship::Parent, 'birthday' => '1952-06-30', 'color' => '#7c3aed'],
        ];

        $members = [];

        foreach ($people as $key => $attributes) {
            $members[$key] = FamilyMember::factory()->create(['household_id' => $household->id, ...$attributes]);
        }

        $members['maya']->forceFill(['notes' => 'Allergic to peanuts. Carries an EpiPen in her school bag.'])->save();
        $contacts = [
            ['family_member_id' => $members['maya']->id, 'name' => 'Ms. Patel', 'relationship' => 'Teacher', 'email' => 'patel@school.example', 'is_emergency' => false],
            ['family_member_id' => $members['leo']->id, 'name' => 'Dr. Chen', 'relationship' => 'Pediatrician', 'phone' => '555-0142', 'is_emergency' => true],
            ['family_member_id' => null, 'name' => 'Neighbour Sue', 'relationship' => 'Neighbour', 'phone' => '555-0199', 'is_emergency' => true],
        ];

        foreach ($contacts as $contact) {
            FamilyContact::query()->forceCreate(['household_id' => $household->id, ...$contact]);
        }

        $anniversary = $this->today->addDays(20);
        ImportantDate::query()->forceCreate(['household_id' => $household->id, 'title' => 'Wedding anniversary', 'month' => $anniversary->month, 'day' => $anniversary->day, 'year' => 2012]);
        GiftIdea::query()->forceCreate(['household_id' => $household->id, 'family_member_id' => $members['alex']->id, 'idea' => 'Pottery class voucher', 'occasion' => 'Birthday', 'status' => GiftStatus::Idea]);
        GiftIdea::query()->forceCreate(['household_id' => $household->id, 'family_member_id' => $members['maya']->id, 'idea' => 'Microscope kit', 'occasion' => 'Holidays', 'status' => GiftStatus::Bought]);

        return $members;
    }

    /**
     * @param  array<string, FamilyMember>  $family
     */
    private function calendar(Household $household, SaveCalendarEvent $saveCalendarEvent, array $family): void
    {
        $home = Calendar::factory()->create(['household_id' => $household->id, 'name' => 'Family', 'color' => '#2563eb', 'timezone' => self::TIMEZONE]);
        $school = Calendar::factory()->create(['household_id' => $household->id, 'name' => 'School', 'color' => '#16a34a', 'timezone' => self::TIMEZONE]);

        $events = [
            [$school, 'Maya: swim practice', 0, '16:30', '17:30', EventCategory::Activity, ['maya']],
            [$home, 'Dentist: Leo', 1, '09:15', '10:00', EventCategory::Appointment, ['leo']],
            [$school, 'Parent-teacher conference', 2, '15:00', '15:30', EventCategory::School, ['maya', 'jordan']],
            [$home, 'Dinner with Grandma Rose', 3, '18:00', '20:00', EventCategory::Outing, ['grandma']],
            [$school, 'School concert', 6, '18:30', '20:00', EventCategory::School, ['maya', 'leo']],
            [$home, 'Pick up Leo from soccer', 4, '17:00', '17:30', EventCategory::Pickup, ['leo']],
        ];

        foreach ($events as [$calendar, $title, $day, $start, $end, $category, $people]) {
            $saveCalendarEvent->handle($household, new EventDetails(
                calendarId: $calendar->id,
                title: $title,
                allDay: false,
                startDate: $this->date($day),
                endDate: $this->date($day),
                startTime: $start,
                endTime: $end,
                timezone: self::TIMEZONE,
                familyMemberIds: array_map(fn (string $key): int => $family[$key]->id, $people),
                category: $category,
            ));
        }

        $saveCalendarEvent->handle($household, new EventDetails(
            calendarId: $school->id,
            title: 'Winter break',
            allDay: true,
            startDate: $this->date(12),
            endDate: $this->date(25),
            startTime: null,
            endTime: null,
            timezone: self::TIMEZONE,
            category: EventCategory::School,
        ));
    }

    /**
     * @param  array<string, FamilyMember>  $family
     */
    private function tasks(Household $household, User $owner, array $family): void
    {
        $task = fn (array $attributes): Task => Task::factory()->create(['household_id' => $household->id, 'creator_id' => $owner->id, ...$attributes]);

        $task(['title' => 'Renew car registration', 'due_on' => $this->date(-2), 'priority' => TaskPriority::High]);
        $task(['title' => 'Sign Maya\'s field trip form', 'due_on' => $this->date(0), 'priority' => TaskPriority::High, 'assignee_family_member_id' => $family['maya']->id]);
        $task(['title' => 'Book flights for spring break', 'due_on' => $this->date(5)]);
        $task(['title' => 'Call plumber about the dripping tap', 'status' => TaskStatus::Waiting]);
        $task(['title' => 'Plan Alex\'s birthday dinner', 'scheduled_on' => $this->date(3), 'status' => TaskStatus::Scheduled]);
        $task(['title' => 'Sort the garage shelves', 'status' => TaskStatus::Someday, 'priority' => TaskPriority::Low]);
        $task(['title' => 'Order new school shoes for Leo', 'status' => TaskStatus::Completed, 'completed_at' => now()->subDay()]);

        $chore = $task(['title' => 'Take out the recycling', 'due_on' => $this->date(1), 'assignee_family_member_id' => $family['maya']->id]);
        $chore->recurrence()->create(['recurrence_rule' => 'FREQ=WEEKLY;INTERVAL=1', 'mode' => RecurrenceMode::Fixed, 'timezone' => self::TIMEZONE, 'starts_on' => $this->date(1)]);

        foreach (['Ask about summer camp dates', 'Idea: family board game night every Friday?', 'Return library books, buy printer ink'] as $text) {
            InboxItem::factory()->create(['household_id' => $household->id, 'created_by' => $owner->id, 'raw_text' => $text]);
        }
    }

    private function goalsAndHabits(Household $household, User $owner): void
    {
        $health = LifeArea::query()->forHousehold($household)->orderBy('position')->first();
        $goal = Goal::factory()->create(['household_id' => $household->id, 'life_area_id' => $health?->id, 'level' => GoalLevel::Annual, 'title' => 'Run a half marathon', 'status' => GoalStatus::Active, 'due_on' => $this->today->addMonths(5)->toDateString()]);
        $goal->milestones()->createMany([
            ['title' => 'Run 10 km without stopping', 'due_on' => $this->date(30), 'position' => 1],
            ['title' => 'Sign up for the race', 'due_on' => $this->date(60), 'position' => 2],
        ]);
        Goal::factory()->create(['household_id' => $household->id, 'level' => GoalLevel::Quarter, 'title' => 'Save for a summer road trip', 'status' => GoalStatus::Active]);
        Project::factory()->create(['household_id' => $household->id, 'goal_id' => $goal->id, 'title' => 'Training plan', 'objective' => 'Three runs a week, building to 21 km.', 'status' => ProjectStatus::Active, 'target_on' => $this->today->addMonths(5)->toDateString()]);

        $habits = [
            Habit::factory()->create(['household_id' => $household->id, 'user_id' => $owner->id, 'name' => 'Run', 'schedule' => HabitSchedule::Weekly, 'times_per_week' => 3, 'goal_id' => $goal->id, 'starts_on' => $this->date(-21)]),
            Habit::factory()->create(['household_id' => $household->id, 'user_id' => $owner->id, 'name' => 'Read 20 minutes', 'schedule' => HabitSchedule::Daily, 'starts_on' => $this->date(-21)]),
        ];

        foreach (range(1, 14) as $daysAgo) {
            if ($daysAgo % 2 === 0) {
                $habits[0]->logs()->create(['local_date' => $this->date(-$daysAgo), 'value' => '1']);
            }

            if ($daysAgo % 5 !== 0) {
                $habits[1]->logs()->create(['local_date' => $this->date(-$daysAgo), 'value' => '1']);
            }
        }
    }

    private function finances(Household $household): void
    {
        $bills = [
            ['name' => 'Mortgage', 'kind' => BillKind::Bill, 'amount' => '1850.00', 'next_due_on' => $this->date(-1)],
            ['name' => 'Electricity', 'kind' => BillKind::Bill, 'amount' => '118.40', 'next_due_on' => $this->date(4), 'autopay' => true],
            ['name' => 'Internet', 'kind' => BillKind::Bill, 'amount' => '65.00', 'next_due_on' => $this->date(11)],
            ['name' => 'Streaming', 'kind' => BillKind::Subscription, 'amount' => '15.49', 'next_due_on' => $this->date(6)],
            ['name' => 'Car insurance', 'kind' => BillKind::Bill, 'amount' => '640.00', 'recurrence_rule' => 'FREQ=MONTHLY;INTERVAL=6', 'next_due_on' => $this->date(40)],
        ];

        foreach ($bills as $attributes) {
            $bill = Bill::factory()->create(['household_id' => $household->id, ...$attributes]);
            $bill->payments()->create(['amount' => $bill->amount, 'currency' => 'USD', 'paid_on' => $this->today->subMonth()->toDateString()]);
        }

        $trip = SavingsGoal::factory()->create(['household_id' => $household->id, 'name' => 'Summer road trip', 'target_amount' => '3000.00', 'target_on' => $this->today->addMonths(6)->toDateString()]);
        $trip->contributions()->createMany([
            ['amount' => '400.00', 'contributed_on' => $this->date(-45)],
            ['amount' => '250.00', 'contributed_on' => $this->date(-15)],
        ]);
        SavingsGoal::factory()->create(['household_id' => $household->id, 'name' => 'Emergency fund', 'target_amount' => '10000.00'])
            ->contributions()->create(['amount' => '6200.00', 'contributed_on' => $this->date(-90)]);
    }

    private function shopping(Household $household, User $owner): void
    {
        $list = ShoppingList::defaultFor($household);

        foreach (['Milk', 'Eggs', 'Bananas', 'Coffee', 'Dish soap'] as $item) {
            $list->items()->create(['name' => $item, 'added_by' => $owner->id]);
        }

        $list->items()->create(['name' => 'Bread', 'added_by' => $owner->id])->forceFill(['checked_at' => now()])->save();
    }

    private function chores(Household $household, User $owner, GenerateChorePlan $generateChorePlan): void
    {
        $rooms = [
            ['name' => 'Kitchen', 'tasks' => 'Wipe counters, clean the hob, sweep and mop the floor', 'times_per_week' => 3, 'minutes' => 25],
            ['name' => 'Bathroom', 'tasks' => 'Scrub the sink, toilet and shower, change towels', 'times_per_week' => 2, 'minutes' => 30],
            ['name' => 'Living room', 'tasks' => 'Dust shelves, vacuum the rug, tidy cushions', 'times_per_week' => 1, 'minutes' => 30],
            ['name' => 'Bedrooms', 'tasks' => 'Change sheets, vacuum, put laundry away', 'times_per_week' => 1, 'minutes' => 40],
            ['name' => 'Hallway', 'tasks' => 'Sort shoes, sweep the entry', 'times_per_week' => 1, 'minutes' => 10],
        ];

        foreach ($rooms as $room) {
            Room::factory()->create(['household_id' => $household->id, ...$room]);
        }

        $generateChorePlan->handle($household, $owner, $this->today->startOfWeek(CarbonImmutable::MONDAY), PlanSource::Even);
    }

    /**
     * @param  array<string, FamilyMember>  $family
     */
    private function homeAndDocuments(Household $household, array $family): void
    {
        $house = Asset::factory()->create(['household_id' => $household->id, 'type' => AssetType::Home, 'name' => 'House']);
        $car = Asset::factory()->create(['household_id' => $household->id, 'type' => AssetType::Vehicle, 'name' => 'Family car']);

        MaintenanceItem::factory()->create(['asset_id' => $house->id, 'title' => 'Replace furnace filter', 'starts_on' => $this->date(-80), 'due_on' => $this->date(-3)]);
        MaintenanceItem::factory()->create(['asset_id' => $house->id, 'title' => 'Clean gutters', 'recurrence_rule' => 'FREQ=MONTHLY;INTERVAL=6', 'starts_on' => $this->date(20), 'due_on' => $this->date(20)]);
        MaintenanceItem::factory()->create(['asset_id' => $car->id, 'title' => 'Oil change', 'recurrence_rule' => 'FREQ=MONTHLY;INTERVAL=6', 'starts_on' => $this->date(9), 'due_on' => $this->date(9)]);

        $documents = [
            ['title' => 'Home insurance policy', 'category' => DocumentCategory::Insurance, 'asset_id' => $house->id, 'expires_on' => $this->date(45)],
            ['title' => 'Maya passport', 'category' => DocumentCategory::Identity, 'family_member_id' => $family['maya']->id, 'expires_on' => $this->today->addYears(2)->toDateString()],
            ['title' => 'Car warranty', 'category' => DocumentCategory::Warranty, 'asset_id' => $car->id, 'expires_on' => $this->date(25)],
            ['title' => 'Wills', 'category' => DocumentCategory::Legal, 'is_private' => true],
        ];

        foreach ($documents as $attributes) {
            $document = Document::factory()->create(['household_id' => $household->id, 'original_name' => str($attributes['title'])->slug().'.txt', 'mime_type' => 'text/plain', ...$attributes]);
            Storage::disk(Document::DISK)->put($document->path, "Demo file for {$document->title}.\n");
            $document->forceFill(['size' => Storage::disk(Document::DISK)->size($document->path)])->save();
        }
    }

    private function journal(Household $household, User $owner): void
    {
        JournalEntry::factory()->create(['household_id' => $household->id, 'user_id' => $owner->id, 'local_date' => $this->date(-1), 'title' => 'Good week', 'body' => "Finally fixed the fence gate. Maya's swim times are improving.\n\nNeed to sort out the spring break flights before prices go up."]);
        JournalEntry::factory()->create(['household_id' => $household->id, 'user_id' => $owner->id, 'local_date' => $this->date(-4), 'title' => null, 'body' => 'Long day. Ran 8 km before work, which helped.']);
    }
}
