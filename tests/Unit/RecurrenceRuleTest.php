<?php

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;

test('occurrences follow the rule within a bounded range', function (RecurrenceRule $rule, string $from, string $to, array $expected) {
    expect($rule->occurrences('2027-01-31', $from, $to))->toBe($expected);
})->with([
    'every other day' => [new RecurrenceRule(RecurrenceFrequency::Daily, 2), '2027-02-01', '2027-02-06', ['2027-02-02', '2027-02-04', '2027-02-06']],
    'weekly on chosen days' => [new RecurrenceRule(RecurrenceFrequency::Weekly, weekdays: [1, 3]), '2027-01-31', '2027-02-10', ['2027-02-01', '2027-02-03', '2027-02-08', '2027-02-10']],
    'monthly skips short months' => [new RecurrenceRule(RecurrenceFrequency::Monthly), '2027-01-01', '2027-05-31', ['2027-01-31', '2027-03-31', '2027-05-31']],
    'count limits the series' => [new RecurrenceRule(RecurrenceFrequency::Daily, count: 3), '2027-02-01', '2027-02-28', ['2027-02-01', '2027-02-02']],
    'until ends the series' => [new RecurrenceRule(RecurrenceFrequency::Daily, until: '2027-02-02'), '2027-02-01', '2027-02-28', ['2027-02-01', '2027-02-02']],
]);

test('a yearly series on 29 February only occurs in leap years', function () {
    $rule = new RecurrenceRule(RecurrenceFrequency::Yearly);

    expect($rule->occurrences('2028-02-29', '2028-01-01', '2033-01-01'))->toBe(['2028-02-29', '2032-02-29']);
});

test('the last occurrence is known only for a bounded series', function () {
    expect((new RecurrenceRule(RecurrenceFrequency::Weekly, count: 3))->lastOccurrence('2027-01-31'))->toBe('2027-02-14')
        ->and((new RecurrenceRule(RecurrenceFrequency::Weekly))->lastOccurrence('2027-01-31'))->toBeNull();
});

test('rules round-trip through their RRULE text', function () {
    $rule = new RecurrenceRule(RecurrenceFrequency::Weekly, 2, [5, 1], '2027-06-30', null);

    expect($rule->toString())->toBe('FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,FR;UNTIL=20270630')
        ->and(RecurrenceRule::parse($rule->toString()))->toEqual(new RecurrenceRule(RecurrenceFrequency::Weekly, 2, [1, 5], '2027-06-30'));
});
