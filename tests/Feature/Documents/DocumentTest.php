<?php

use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Models\Document;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // Thursday 09:00 in Chicago
    Storage::fake('local');
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $this->member->id, 'role' => HouseholdRole::Member]);
});

function upload(array $data = [], ?UploadedFile $file = null, ?User $as = null): TestResponse
{
    return test()->actingAs($as ?? test()->owner)->post(route('documents.store'), [
        'category' => 'identity',
        'file' => $file ?? UploadedFile::fake()->create('Passport scan.pdf', 300, 'application/pdf'),
        ...$data,
    ]);
}

/**
 * A stored document with a real file behind it.
 */
function storedDocument(array $attributes = []): Document
{
    $document = Document::factory()->create(['household_id' => test()->household->id, ...$attributes]);
    Storage::disk('local')->put($document->path, '%PDF-1.4 test');

    return $document;
}

test('uploads are kept on the private disk under a random name, linked to a person', function () {
    $child = FamilyMember::factory()->create(['household_id' => $this->household->id]);

    upload(['family_member_id' => $child->id, 'expires_on' => '2031-04-01'])->assertSessionHasNoErrors();

    $document = Document::query()->sole();

    expect($document->title)->toBe('Passport scan')
        ->and($document->category)->toBe(DocumentCategory::Identity)
        ->and($document->family_member_id)->toBe($child->id)
        ->and($document->original_name)->toBe('Passport scan.pdf')
        ->and($document->path)->toMatch("#^households/{$this->household->id}/documents/[0-9a-f-]{36}\\.pdf$#")
        ->and($document->toArray())->not->toHaveKey('path');

    Storage::disk('local')->assertExists($document->path);

    $this->actingAs($this->owner)->get(route('family.show', $child))
        ->assertInertia(fn (Assert $page) => $page->where('documents.0.id', $document->id));
});

test('only allowed types and sizes are accepted', function (Closure $file) {
    upload(file: $file())->assertSessionHasErrors('file');

    expect(Document::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'html page' => [fn () => UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>')],
    'svg image' => [fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
    'html renamed to pdf' => [fn () => UploadedFile::fake()->createWithContent('invoice.pdf', '<html><body><script>alert(1)</script></body></html>')],
    'script in a text file' => [fn () => UploadedFile::fake()->createWithContent('notes.txt', "hello\n<script>alert(1)</script>")],
    'pdf that runs javascript' => [fn () => UploadedFile::fake()->createWithContent('form.pdf', "%PDF-1.4\n1 0 obj << /Type /Action /S /JavaScript /JS (app.alert(1)) >> endobj\n%%EOF")],
    'too large' => [fn () => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')],
]);

test('a plain text file is accepted', function () {
    upload(file: UploadedFile::fake()->createWithContent('wifi.txt', 'Network: Home'))->assertSessionHasNoErrors();

    expect(Document::query()->sole()->mime_type)->toBe('text/plain');
});

test('downloads are attachments that browsers will not sniff or render', function () {
    $document = storedDocument(['original_name' => 'policy.pdf']);

    $this->actingAs($this->member)->get(route('documents.download', $document))
        ->assertOk()
        ->assertDownload('policy.pdf')
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
});

test('private documents are hidden from everyone but the owner', function () {
    $private = storedDocument(['is_private' => true, 'title' => 'Will']);
    storedDocument(['title' => 'Home insurance']);

    $this->actingAs($this->member)->get(route('documents.show', $private))->assertNotFound();
    $this->actingAs($this->member)->get(route('documents.download', $private))->assertNotFound();
    $this->actingAs($this->member)->get(route('documents.index'))
        ->assertInertia(fn (Assert $page) => $page->has('documents.data', 1)->where('documents.data.0.title', 'Home insurance'));

    $this->actingAs($this->owner)->get(route('documents.download', $private))->assertOk();
    $this->actingAs($this->owner)->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page->has('documents.data', 2));
});

test('household members can download shared documents but not change them', function () {
    $document = storedDocument();

    $this->actingAs($this->member)->get(route('documents.show', $document))->assertOk();
    upload(as: $this->member)->assertForbidden();
    $this->actingAs($this->member)->put(route('documents.update', $document), ['category' => 'other'])->assertForbidden();
    $this->actingAs($this->member)->delete(route('documents.destroy', $document))->assertForbidden();
});

test('another household\'s documents are not found', function (string $method, string $route) {
    $document = storedDocument();

    $this->actingAs(Household::factory()->create()->owner)->{$method}(route($route, $document), ['category' => 'other'])->assertNotFound();
})->with([
    ['get', 'documents.show'],
    ['get', 'documents.download'],
    ['put', 'documents.update'],
    ['delete', 'documents.destroy'],
]);

test('documents cannot be linked to another household\'s people or assets', function () {
    upload(['family_member_id' => FamilyMember::factory()->create()->id])->assertSessionHasErrors('family_member_id');

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('expiry reminders go to the owner 60, 30 and 7 days ahead and follow changes', function () {
    upload(['expires_on' => '2027-03-01'])->assertSessionHasNoErrors();
    $document = Document::query()->sole();

    expect(Reminder::query()->orderBy('scheduled_at')->get()->map(fn (Reminder $reminder) => [$reminder->recipient_user_id, $reminder->scheduled_at->toDateString(), $reminder->title])->all())->toBe([
        [$this->owner->id, '2026-12-31', 'Passport scan expires Mar 1, 2027'],
        [$this->owner->id, '2027-01-30', 'Passport scan expires Mar 1, 2027'],
        [$this->owner->id, '2027-02-22', 'Passport scan expires Mar 1, 2027'],
    ]);

    $this->actingAs($this->owner)->put(route('documents.update', $document), ['category' => 'identity', 'title' => 'Passport', 'expires_on' => ''])->assertSessionHasNoErrors();

    expect(Reminder::query()->where('status', ReminderStatus::Pending)->count())->toBe(0)
        ->and($document->refresh()->title)->toBe('Passport');
});

test('deleting a document removes the file and its reminders', function () {
    upload(['expires_on' => '2027-03-01']);
    $document = Document::query()->sole();

    $this->actingAs($this->owner)->delete(route('documents.destroy', $document));

    Storage::disk('local')->assertMissing($document->path);
    expect(Reminder::query()->where('status', ReminderStatus::Pending)->count())->toBe(0);
});

test('the list can show only what has expired or expires soon', function () {
    storedDocument(['title' => 'Old', 'expires_on' => '2026-11-01']);
    storedDocument(['title' => 'Soon', 'expires_on' => '2027-01-15']);
    storedDocument(['title' => 'Later', 'expires_on' => '2028-01-01']);
    storedDocument(['title' => 'Never']);

    $this->actingAs($this->owner)->get(route('documents.index', ['expiring' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('expiringCount', 2)
            ->has('documents.data', 2)
            ->where('documents.data.0.title', 'Old')
            ->where('documents.data.1.title', 'Soon'));
});
