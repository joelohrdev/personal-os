<?php

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Documents\Models\Document;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Finance\Models\Bill;
use App\Domains\Goals\Models\Goal;
use App\Domains\Habits\Models\Habit;
use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Meals\Models\Recipe;
use App\Domains\Meals\Models\ShoppingList;
use App\Domains\Privacy\Actions\PruneExpiredRecords;
use App\Domains\Privacy\Actions\PurgeHousehold;
use App\Domains\Projects\Models\Project;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    Storage::fake('local');
    $this->household = Household::factory()->create(['name' => 'The Lohrs']);
    $this->owner = $this->household->owner;
    $this->member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $this->member->id, 'role' => HouseholdRole::Member]);
});

/**
 * Download the export as $user and return the ZIP's files by name.
 *
 * @return array<string, string>
 */
function exportFor(User $user): array
{
    $response = test()->actingAs($user)->post(route('data.export'))->assertOk();
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $files = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $files[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }

    return $files;
}

function exportableDocument(array $attributes = []): Document
{
    $document = Document::factory()->create(['household_id' => test()->household->id, ...$attributes]);
    Storage::disk('local')->put($document->path, 'file body');

    return $document;
}

test('an export holds the household\'s shared records and only the exporter\'s own private ones', function () {
    Task::factory()->create(['household_id' => $this->household->id, 'title' => 'Shared task']);
    JournalEntry::factory()->create(['household_id' => $this->household->id, 'user_id' => $this->member->id, 'title' => 'Mine', 'local_date' => '2026-12-01']);
    JournalEntry::factory()->create(['household_id' => $this->household->id, 'user_id' => $this->owner->id, 'title' => 'Owner secret']);
    Habit::factory()->create(['household_id' => $this->household->id, 'user_id' => $this->owner->id]);
    exportableDocument(['title' => 'Lease', 'original_name' => 'lease.pdf']);
    exportableDocument(['title' => 'Private will', 'is_private' => true]);
    Task::factory()->create(['title' => 'Other household']);
    Calendar::factory()->create(['household_id' => $this->household->id, 'name' => 'Family']);

    $files = exportFor($this->member);
    $data = json_decode($files['data.json'], true);

    expect(array_column($data['records']['tasks'], 'title'))->toBe(['Shared task'])
        ->and(array_column($data['records']['journal_entries'], 'title'))->toBe(['Mine'])
        ->and($data['records']['habits'])->toBe([])
        ->and(array_column($data['records']['documents'], 'title'))->toBe(['Lease'])
        ->and($data['records']['documents'][0])->not->toHaveKey('path')
        ->and($files)->toHaveKeys(['README.md', 'csv/tasks.csv', 'journal/2026-12-01-'.JournalEntry::query()->where('title', 'Mine')->value('id').'-mine.md'])
        ->and(collect(array_keys($files))->first(fn (string $name) => str_starts_with($name, 'documents/')))->toEndWith('-lease.pdf')
        ->and(collect(array_keys($files))->first(fn (string $name) => str_starts_with($name, 'calendars/')))->toEndWith('.ics')
        ->and($this->household->auditLogs()->where('action', AuditAction::DataExported)->where('actor_id', $this->member->id)->exists())->toBeTrue();
});

test('the owner\'s export includes private documents', function () {
    exportableDocument(['title' => 'Private will', 'is_private' => true]);

    $data = json_decode(exportFor($this->owner)['data.json'], true);

    expect(array_column($data['records']['documents'], 'title'))->toBe(['Private will']);
});

test('exported CSV cells cannot run as spreadsheet formulas', function () {
    Task::factory()->create(['household_id' => $this->household->id, 'title' => '=HYPERLINK("http://evil")']);

    expect(exportFor($this->owner)['csv/tasks.csv'])->toContain("'=HYPERLINK");
});

test('deleting the household needs the owner, their password and the exact name', function (Closure $actor, array $input, int|string $outcome) {
    $response = $this->actingAs($actor())->post(route('data.deletion.store'), $input);

    is_int($outcome) ? $response->assertStatus($outcome) : $response->assertSessionHasErrors($outcome);

    expect($this->household->refresh()->deletion_scheduled_for)->toBeNull();
})->with([
    'a member' => [fn () => test()->member, ['password' => 'password', 'confirmation' => 'The Lohrs'], 403],
    'wrong name' => [fn () => test()->owner, ['password' => 'password', 'confirmation' => 'the lohrs'], 'confirmation'],
    'wrong password' => [fn () => test()->owner, ['password' => 'nope', 'confirmation' => 'The Lohrs'], 'password'],
]);

test('deletion waits out a grace period and can be cancelled', function () {
    $this->actingAs($this->owner)->post(route('data.deletion.store'), ['password' => 'password', 'confirmation' => 'The Lohrs'])->assertSessionHasNoErrors();

    expect($this->household->refresh()->deletion_scheduled_for?->toDateString())->toBe('2026-12-17')
        ->and(app(PurgeHousehold::class)->handleDue())->toBe(0);

    $this->actingAs($this->owner)->delete(route('data.deletion.destroy'))->assertSessionHasNoErrors();

    expect($this->household->refresh()->deletion_scheduled_for)->toBeNull()
        ->and($this->household->auditLogs()->pluck('action')->map->value->all())->toContain('household.deletion_scheduled', 'household.deletion_cancelled');
});

test('purging removes every household record, file and member account, and nothing of other households', function () {
    $household = $this->household;
    $parent = Task::factory()->create(['household_id' => $household->id, 'creator_id' => $this->member->id]);
    $child = Task::factory()->create(['household_id' => $household->id, 'parent_id' => $parent->id]);
    $child->completions()->create(['occurrence_key' => 'once', 'completed_at' => now(), 'completed_by' => $this->member->id]);
    Reminder::factory()->create(['subject_id' => $parent->id]);
    InboxItem::factory()->create(['household_id' => $household->id, 'created_by' => $this->member->id]);
    MaintenanceItem::factory()->create(['asset_id' => Asset::factory()->create(['household_id' => $household->id])->id]);
    CalendarEvent::factory()->create(['household_id' => $household->id, 'calendar_id' => Calendar::factory()->create(['household_id' => $household->id])->id]);
    $document = exportableDocument(['family_member_id' => FamilyMember::factory()->create(['household_id' => $household->id])->id]);
    $goal = Goal::factory()->create(['household_id' => $household->id]);
    Goal::factory()->create(['household_id' => $household->id, 'parent_id' => $goal->id]);
    Project::factory()->create(['household_id' => $household->id, 'goal_id' => $goal->id]);
    Habit::factory()->create(['household_id' => $household->id])->logs()->create(['local_date' => '2026-12-01', 'value' => '1']);
    JournalEntry::factory()->create(['household_id' => $household->id, 'user_id' => $this->member->id]);
    Bill::factory()->create(['household_id' => $household->id])->payments()->create(['amount' => '1', 'currency' => 'USD', 'paid_on' => '2026-12-01']);
    $recipe = Recipe::factory()->create(['household_id' => $household->id]);
    ShoppingList::defaultFor($household)->items()->create(['name' => 'Milk', 'recipe_id' => $recipe->id]);
    $otherTask = Task::factory()->create();
    $household->forceFill(['deletion_scheduled_for' => now()->subMinute()])->save();

    expect(app(PurgeHousehold::class)->handleDue())->toBe(1);

    foreach (PurgeHousehold::TABLES as $table) {
        expect(DB::table($table)->where('household_id', $household->id)->count())->toBe(0, $table);
    }

    expect(Household::query()->whereKey($household->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey([$this->owner->id, $this->member->id])->count())->toBe(0)
        ->and(Storage::disk('local')->exists($document->path))->toBeFalse()
        ->and($otherTask->fresh())->not->toBeNull();
});

test('every table that holds household records is covered by the purge', function () {
    $tables = collect(Schema::getTables(DB::connection()->getDatabaseName()))->pluck('name')
        ->filter(fn (string $table) => Schema::hasColumn($table, 'household_id'))
        ->reject(fn (string $table) => $table === 'household_memberships')
        ->sort()->values()->all();

    expect(collect(PurgeHousehold::TABLES)->sort()->values()->all())->toBe($tables);
});

test('a member can delete their own account even after creating tasks and inbox items', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'creator_id' => $this->member->id]);
    InboxItem::factory()->create(['household_id' => $this->household->id, 'created_by' => $this->member->id]);

    $this->actingAs($this->member)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    expect($this->member->fresh())->toBeNull()
        ->and($task->refresh()->creator_id)->toBeNull();
});

test('sensitive notes are encrypted at rest and survive a key rotation', function () {
    $member = FamilyMember::factory()->create(['household_id' => $this->household->id, 'notes' => 'Allergic to penicillin']);

    expect(DB::table('family_members')->where('id', $member->id)->value('notes'))->not->toContain('penicillin')
        ->and($member->refresh()->notes)->toBe('Allergic to penicillin');

    $oldKey = config('app.key');
    $newKey = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
    config(['app.key' => $newKey, 'app.previous_keys' => [$oldKey]]);
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstance('encrypter');

    $this->artisan('privacy:reencrypt')->assertSuccessful();

    config(['app.previous_keys' => []]);
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstance('encrypter');

    expect(Crypt::decryptString(DB::table('family_members')->where('id', $member->id)->value('notes')))->toBe('Allergic to penicillin');
});

test('the retention job removes old finished reminders and ticked-off items but keeps the rest', function () {
    $old = Reminder::factory()->create(['status' => ReminderStatus::Sent, 'scheduled_at' => now()->subDays(181)]);
    $recent = Reminder::factory()->create(['status' => ReminderStatus::Sent, 'scheduled_at' => now()->subDays(10)]);
    $pending = Reminder::factory()->create(['status' => ReminderStatus::Pending, 'scheduled_at' => now()->subDays(400)]);
    $list = ShoppingList::defaultFor($this->household);
    $list->items()->create(['name' => 'Old'])->forceFill(['checked_at' => now()->subDays(31)])->save();
    $list->items()->create(['name' => 'Open']);

    app(PruneExpiredRecords::class)->handle();

    expect(Reminder::query()->pluck('id')->sort()->values()->all())->toBe(collect([$recent->id, $pending->id])->sort()->values()->all())
        ->and($list->items()->pluck('name')->all())->toBe(['Open']);
});
