<?php

namespace App\Domains\Calendar\Actions;

use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\CalendarSubscription;
use App\Domains\Calendar\Support\FeedUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * One-way sync from an ICS feed into the subscription's calendar. The provider's UID is the
 * identity: new UIDs are added, changed ones updated in place, missing ones removed. ETag and
 * Last-Modified act as the sync cursor. Failures are recorded and, after repeated failures,
 * the subscription pauses. Nothing is ever written back to the provider.
 */
class SyncCalendarSubscription
{
    /** Largest feed accepted, in bytes. */
    public const int MAX_BYTES = 2_000_000;

    public function __construct(private ParseIcsFile $parseIcsFile, private SaveCalendarEvent $saveCalendarEvent) {}

    /**
     * @return array{status: 'unchanged'|'synced'|'failed', added: int, updated: int, removed: int}
     */
    public function handle(CalendarSubscription $subscription): array
    {
        try {
            $contents = $this->fetch($subscription);
        } catch (RuntimeException|ConnectionException $exception) {
            return $this->fail($subscription, $exception instanceof ConnectionException ? __('The feed could not be reached.') : $exception->getMessage());
        }

        if ($contents === null) {
            $subscription->forceFill(['last_synced_at' => now(), 'last_error' => null, 'error_count' => 0])->save();

            return ['status' => 'unchanged', 'added' => 0, 'updated' => 0, 'removed' => 0];
        }

        $calendar = $subscription->calendar;
        $parsed = $this->parseIcsFile->handle($contents, $calendar->timezone)['events'];

        return DB::transaction(function () use ($subscription, $calendar, $parsed, $contents): array {
            $existing = $subscription->events()->get()->keyBy('ical_uid');
            $seen = [];
            $added = 0;
            $updated = 0;

            foreach ($parsed as $event) {
                if (isset($seen[$event['uid']])) {
                    continue;
                }

                $seen[$event['uid']] = true;
                $current = $existing->get($event['uid']);
                $saved = $this->saveCalendarEvent->handle($calendar->household, new EventDetails(
                    calendarId: $calendar->id,
                    title: $event['title'],
                    allDay: $event['all_day'],
                    startDate: $event['start_date'],
                    endDate: $event['end_date'],
                    startTime: $event['start_time'],
                    endTime: $event['end_time'],
                    timezone: $event['timezone'],
                    location: $event['location'],
                    notes: $event['notes'],
                    recurrence: $event['rule'] === null ? null : RecurrenceRule::parse($event['rule']),
                    category: EventCategory::from($event['category']),
                ), $current);

                $saved->forceFill(['ical_uid' => $event['uid'], 'subscription_id' => $subscription->id])->save();
                $saved->exceptions()->delete();

                foreach ($event['exdates'] as $date) {
                    $saved->exceptions()->create(['occurrence_key' => $date, 'cancelled' => true]);
                }

                $current === null ? $added++ : $updated++;
            }

            $removed = $subscription->events()->whereNotIn('ical_uid', array_map('strval', array_keys($seen)))->get()
                ->each(fn (CalendarEvent $event) => $event->delete())
                ->count();

            $subscription->forceFill([
                'content_hash' => hash('sha256', $contents),
                'last_synced_at' => now(),
                'last_error' => null,
                'error_count' => 0,
            ])->save();

            return ['status' => 'synced', 'added' => $added, 'updated' => $updated, 'removed' => $removed];
        });
    }

    /**
     * Sync every active subscription; one failing feed never stops the others.
     */
    public function handleAll(): int
    {
        $count = 0;

        CalendarSubscription::query()->whereNull('paused_at')->with('calendar.household')->each(function (CalendarSubscription $subscription) use (&$count): void {
            $this->handle($subscription);
            $count++;
        });

        return $count;
    }

    /**
     * The feed body, or null when it has not changed since the last sync.
     */
    private function fetch(CalendarSubscription $subscription): ?string
    {
        $pinned = FeedUrl::pinnedAddress($subscription->url) ?? throw new RuntimeException(__('The feed address is not allowed.'));

        $response = Http::timeout(15)
            ->withHeaders(array_filter([
                'Accept' => 'text/calendar',
                'If-None-Match' => $subscription->etag,
                'If-Modified-Since' => $subscription->last_modified,
            ]))
            ->withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$pinned['host']}:443:{$pinned['ip']}"]],
            ])
            ->get($subscription->url);

        if ($response->status() === 304) {
            return null;
        }

        if (! $response->successful()) {
            throw new RuntimeException(__('The feed answered with HTTP :status.', ['status' => $response->status()]));
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_BYTES) {
            throw new RuntimeException(__('The feed is too large.'));
        }

        if (! str_contains($body, 'BEGIN:VCALENDAR')) {
            throw new RuntimeException(__('The address did not return a calendar.'));
        }

        $subscription->forceFill(['etag' => $response->header('ETag') ?: null, 'last_modified' => $response->header('Last-Modified') ?: null]);

        return $subscription->content_hash === hash('sha256', $body) ? null : $body;
    }

    /**
     * @return array{status: 'failed', added: int, updated: int, removed: int}
     */
    private function fail(CalendarSubscription $subscription, string $message): array
    {
        $errors = $subscription->error_count + 1;

        $subscription->forceFill([
            'last_error' => mb_substr($message, 0, 250),
            'error_count' => $errors,
            'paused_at' => $errors >= CalendarSubscription::MAX_ERRORS ? now() : null,
        ])->save();

        return ['status' => 'failed', 'added' => 0, 'updated' => 0, 'removed' => 0];
    }
}
