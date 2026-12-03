<?php

namespace App\Domains\Family\Queries;

use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Identity\Models\Household;
use Carbon\CarbonImmutable;

/**
 * Birthdays and other yearly dates in the coming days.
 *
 * @phpstan-type UpcomingDate array{key: string, kind: 'birthday'|'date', title: string, date: string, member_id: int|null, member: string|null, years: int|null}
 */
class UpcomingDates
{
    /**
     * @return list<UpcomingDate>
     */
    public function handle(Household $household, string $today, int $days, ?int $memberId = null): array
    {
        $from = CarbonImmutable::parse($today);
        $until = $from->addDays($days);
        $dates = [];

        $members = FamilyMember::query()->forHousehold($household)->whereNotNull('birthday')
            ->when($memberId, fn ($query) => $query->whereKey($memberId))
            ->get(['id', 'name', 'birthday']);

        foreach ($members as $member) {
            $birthday = CarbonImmutable::parse((string) $member->birthday?->toDateString());
            $next = $this->nextOccurrence($birthday->month, $birthday->day, $from);

            if ($next->lessThanOrEqualTo($until)) {
                $dates[] = ['key' => "birthday-{$member->id}", 'kind' => 'birthday', 'title' => "{$member->name}’s birthday", 'date' => $next->toDateString(), 'member_id' => $member->id, 'member' => $member->name, 'years' => $next->year - $birthday->year];
            }
        }

        $importantDates = ImportantDate::query()->forHousehold($household)->with('familyMember:id,name')
            ->when($memberId, fn ($query) => $query->where('family_member_id', $memberId))
            ->get();

        foreach ($importantDates as $important) {
            $next = $this->nextOccurrence($important->month, $important->day, $from);

            if ($next->lessThanOrEqualTo($until)) {
                $dates[] = ['key' => "date-{$important->id}", 'kind' => 'date', 'title' => $important->title, 'date' => $next->toDateString(), 'member_id' => $important->family_member_id, 'member' => $important->familyMember?->name, 'years' => $important->year === null ? null : $next->year - $important->year];
            }
        }

        usort($dates, fn (array $a, array $b): int => [$a['date'], $a['title']] <=> [$b['date'], $b['title']]);

        return $dates;
    }

    /**
     * 29 February is observed on 28 February in other years.
     */
    private function nextOccurrence(int $month, int $day, CarbonImmutable $from): CarbonImmutable
    {
        foreach ([$from->year, $from->year + 1] as $year) {
            $date = CarbonImmutable::create($year, $month, checkdate($month, $day, $year) ? $day : 28);

            if ($date !== null && $date->greaterThanOrEqualTo($from->startOfDay())) {
                return $date;
            }
        }

        return $from->addYear();
    }
}
