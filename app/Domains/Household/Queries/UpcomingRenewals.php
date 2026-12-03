<?php

namespace App\Domains\Household\Queries;

use App\Domains\Household\Enums\RenewalKind;
use App\Domains\Household\Models\Asset;
use App\Domains\Identity\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Warranties, registrations and insurance that have lapsed recently or end soon.
 *
 * @phpstan-type Renewal array{asset_id: int, asset: string, kind: string, label: string, date: string, days_left: int}
 */
class UpcomingRenewals
{
    public const int AHEAD_DAYS = 60;

    public const int BEHIND_DAYS = 30;

    /**
     * @return list<Renewal>
     */
    public function handle(Household $household, string $today): array
    {
        $day = CarbonImmutable::parse($today);
        $from = $day->subDays(self::BEHIND_DAYS)->toDateString();
        $to = $day->addDays(self::AHEAD_DAYS)->toDateString();

        $assets = Asset::query()->forHousehold($household)->whereNull('archived_at')
            ->where(function (Builder $query) use ($from, $to) {
                foreach (RenewalKind::cases() as $kind) {
                    $query->orWhereBetween($kind->column(), [$from, $to]);
                }
            })
            ->get();

        $renewals = [];

        foreach ($assets as $asset) {
            foreach (RenewalKind::cases() as $kind) {
                $date = $asset->getAttribute($kind->column());

                if ($date === null || $date->toDateString() < $from || $date->toDateString() > $to) {
                    continue;
                }

                $renewals[] = [
                    'asset_id' => $asset->id,
                    'asset' => $asset->name,
                    'kind' => $kind->value,
                    'label' => $kind->label(),
                    'date' => $date->toDateString(),
                    'days_left' => (int) $day->diffInDays(CarbonImmutable::parse($date->toDateString()), false),
                ];
            }
        }

        usort($renewals, fn (array $a, array $b): int => [$a['date'], $a['asset']] <=> [$b['date'], $b['asset']]);

        return $renewals;
    }
}
