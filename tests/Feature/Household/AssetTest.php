<?php

use App\Domains\Household\Actions\ScheduleRenewalReminders;
use App\Domains\Household\Enums\AssetType;
use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\AssetDocument;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // Thursday 09:00 in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->car = Asset::factory()->create(['household_id' => $this->household->id, 'type' => AssetType::Vehicle, 'name' => 'Civic']);
});

function oilChange(array $attributes = []): MaintenanceItem
{
    return MaintenanceItem::factory()->create([
        'asset_id' => test()->car->id,
        'title' => 'Oil change',
        'recurrence_rule' => 'FREQ=MONTHLY;INTERVAL=6',
        'mode' => 'after_completion',
        'starts_on' => '2027-03-01',
        'due_on' => '2027-03-01',
        'mileage_interval' => 5000,
        'due_mileage' => 45000,
        ...$attributes,
    ]);
}

test('vehicle details, warranty and insurance are saved', function () {
    $this->actingAs($this->owner)->put(route('assets.update', $this->car), [
        'type' => 'vehicle',
        'name' => 'Civic',
        'brand' => 'Honda',
        'license_plate' => 'ABC 123',
        'registration_expires_on' => '2027-01-15',
        'insurance_provider' => 'Acme Mutual',
        'insurance_expires_on' => '2027-06-30',
        'warranty_expires_on' => '2028-05-01',
        'purchase_price' => '18500.00',
    ])->assertSessionHasNoErrors();

    expect($this->car->refresh()->only('brand', 'license_plate', 'insurance_provider'))->toBe(['brand' => 'Honda', 'license_plate' => 'ABC 123', 'insurance_provider' => 'Acme Mutual'])
        ->and($this->car->registration_expires_on?->toDateString())->toBe('2027-01-15');
});

test('mileage readings keep the highest as current', function () {
    $this->actingAs($this->owner)->post(route('assets.mileage.store', $this->car), ['mileage' => 44100, 'recorded_on' => '2026-12-01'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('assets.mileage.store', $this->car), ['mileage' => 43000, 'recorded_on' => '2026-11-01'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('assets.mileage.store', $this->car), ['mileage' => 100, 'recorded_on' => '2026-12-04'])->assertSessionHasErrors('recorded_on');

    expect($this->car->refresh()->current_mileage)->toBe(44100)
        ->and($this->car->mileageReadings()->count())->toBe(2);
});

test('maintenance can be scheduled by date, by mileage, or both, but not neither', function (array $input, ?string $error) {
    $response = $this->actingAs($this->owner)->post(route('maintenance.store'), ['asset_id' => $this->car->id, 'title' => 'Tires', 'mode' => 'after_completion', ...$input]);

    $error === null ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors($error);
})->with([
    'mileage only' => [['mileage_interval' => 7500, 'due_mileage' => 52000], null],
    'both' => [['repeat' => 'YEARLY', 'repeat_interval' => 1, 'due_on' => '2027-06-01', 'mileage_interval' => 7500, 'due_mileage' => 52000], null],
    'neither' => [[], 'repeat'],
    'mileage without a threshold' => [['mileage_interval' => 7500], 'due_mileage'],
]);

test('a mileage-only item is due once the odometer reaches it', function () {
    $item = oilChange(['recurrence_rule' => null, 'starts_on' => null, 'due_on' => null]);

    $this->actingAs($this->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->has('maintenance', 0));

    $this->car->recordMileage(45200, '2026-12-02');

    $this->actingAs($this->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('maintenance.0.id', $item->id));
    $this->actingAs($this->owner)->get(route('assets.show', $this->car))->assertInertia(fn (Assert $page) => $page->where('maintenance.0.is_due', true));
});

test('logging a service records mileage and moves both thresholds', function () {
    $item = oilChange();

    $this->actingAs($this->owner)->post(route('maintenance.complete', $item), [
        'completed_on' => '2026-12-02',
        'mileage' => 44800,
        'occurrence' => '2027-03-01',
    ])->assertSessionHasNoErrors();

    $item->refresh();

    expect($item->due_mileage)->toBe(49800)
        ->and($item->due_on?->toDateString())->toBe('2027-06-02')
        ->and($this->car->refresh()->current_mileage)->toBe(44800);

    $this->actingAs($this->owner)->get(route('assets.show', $this->car))
        ->assertInertia(fn (Assert $page) => $page
            ->where('history.0.title', 'Oil change')
            ->where('history.0.mileage', 44800)
            ->where('mileage.0.mileage', 44800));
});

test('a mileage-only service is logged once per day', function () {
    $item = oilChange(['recurrence_rule' => null, 'starts_on' => null, 'due_on' => null]);

    $this->actingAs($this->owner)->post(route('maintenance.complete', $item), ['completed_on' => '2026-12-02', 'mileage' => 45100]);
    $this->actingAs($this->owner)->post(route('maintenance.complete', $item), ['completed_on' => '2026-12-02', 'mileage' => 45100]);

    expect($item->logs()->count())->toBe(1)
        ->and($item->refresh()->due_mileage)->toBe(50100);
});

test('renewals list what ends soon or ended recently', function () {
    $this->car->forceFill(['registration_expires_on' => '2026-12-20', 'insurance_expires_on' => '2026-11-20', 'warranty_expires_on' => '2027-06-01'])->save();
    Asset::factory()->create(['household_id' => $this->household->id, 'warranty_expires_on' => '2027-01-10', 'archived_at' => now()]);

    $this->actingAs($this->owner)->get(route('assets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('renewals', 2)
            ->where('renewals.0.kind', 'insurance')
            ->where('renewals.0.days_left', -13)
            ->where('renewals.1.kind', 'registration')
            ->where('renewals.1.days_left', 17));
});

test('renewal reminders go to the owner 30 and 7 days ahead and follow date changes', function () {
    $this->actingAs($this->owner)->put(route('assets.update', $this->car), ['type' => 'vehicle', 'name' => 'Civic', 'registration_expires_on' => '2027-01-15'])->assertSessionHasNoErrors();

    expect(Reminder::query()->orderBy('scheduled_at')->get()->map(fn (Reminder $reminder) => [$reminder->recipient_user_id, $reminder->scheduled_at->toIso8601String(), $reminder->title])->all())->toBe([
        [$this->owner->id, '2026-12-16T15:00:00+00:00', 'Registration for Civic ends Jan 15, 2027'],
        [$this->owner->id, '2027-01-08T15:00:00+00:00', 'Registration for Civic ends Jan 15, 2027'],
    ]);

    app(ScheduleRenewalReminders::class)->handleAll();
    expect(Reminder::query()->count())->toBe(2);

    $this->actingAs($this->owner)->put(route('assets.update', $this->car), ['type' => 'vehicle', 'name' => 'Civic', 'registration_expires_on' => '2027-01-05']);

    expect(Reminder::query()->where('status', ReminderStatus::Pending)->orderBy('scheduled_at')->pluck('scheduled_at')->map->toIso8601String()->all())
        ->toBe(['2026-12-06T15:00:00+00:00', '2026-12-29T15:00:00+00:00'])
        ->and(Reminder::query()->where('status', ReminderStatus::Cancelled)->count())->toBe(2);
});

test('receipts are stored privately and only household members can download them', function () {
    Storage::fake('local');

    $this->actingAs($this->owner)->post(route('assets.documents.store', $this->car), [
        'kind' => 'receipt',
        'file' => UploadedFile::fake()->create('receipt.pdf', 200, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $document = AssetDocument::query()->sole();
    Storage::disk('local')->assertExists($document->path);

    expect($document->path)->toStartWith("households/{$this->household->id}/assets/{$this->car->id}/")
        ->and($document->toArray())->not->toHaveKey('path');

    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($member)->get(route('assets.documents.show', $document))->assertOk()->assertDownload('receipt.pdf');
    $this->actingAs(Household::factory()->create()->owner)->get(route('assets.documents.show', $document))->assertNotFound();
    $this->actingAs($member)->delete(route('assets.documents.destroy', $document))->assertForbidden();

    $this->actingAs($this->owner)->delete(route('assets.documents.destroy', $document));
    Storage::disk('local')->assertMissing($document->path);
});

test('only pdfs and photos up to 10 MB are accepted', function (UploadedFile $file) {
    Storage::fake('local');

    $this->actingAs($this->owner)
        ->post(route('assets.documents.store', $this->car), ['kind' => 'receipt', 'file' => $file])
        ->assertSessionHasErrors('file');
})->with([
    'script' => [fn () => UploadedFile::fake()->createWithContent('run.php', '<?php echo 1;')],
    'too large' => [fn () => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')],
]);

test('another household\'s assets are not found', function (string $method, Closure $route, array $data = []) {
    Storage::fake('local');

    $this->actingAs(Household::factory()->create()->owner)->{$method}($route(), $data)->assertNotFound();
})->with([
    ['get', fn () => route('assets.show', test()->car)],
    ['put', fn () => route('assets.update', test()->car), ['type' => 'vehicle', 'name' => 'x']],
    ['post', fn () => route('assets.archive', test()->car)],
    ['post', fn () => route('assets.mileage.store', test()->car), ['mileage' => 1, 'recorded_on' => '2026-12-01']],
    ['post', fn () => route('assets.documents.store', test()->car), ['kind' => 'receipt']],
]);

test('household members can view assets but only the owner can change them', function () {
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($member)->get(route('assets.show', $this->car))->assertOk();
    $this->actingAs($member)->post(route('assets.mileage.store', $this->car), ['mileage' => 1, 'recorded_on' => '2026-12-01'])->assertForbidden();
    $this->actingAs($member)->put(route('assets.update', $this->car), ['type' => 'vehicle', 'name' => 'x'])->assertForbidden();
});

test('archiving hides an asset and its maintenance and cancels its reminders', function () {
    $this->actingAs($this->owner)->put(route('assets.update', $this->car), ['type' => 'vehicle', 'name' => 'Civic', 'insurance_expires_on' => '2027-03-01']);
    oilChange();

    $this->actingAs($this->owner)->post(route('assets.archive', $this->car));

    expect(Reminder::query()->where('status', ReminderStatus::Pending)->count())->toBe(0);
    $this->actingAs($this->owner)->get(route('assets.index'))->assertInertia(fn (Assert $page) => $page->has('assets', 0));
    $this->actingAs($this->owner)->get(route('maintenance.index'))->assertInertia(fn (Assert $page) => $page->has('items', 0));
});
