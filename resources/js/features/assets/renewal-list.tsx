import { Link } from '@inertiajs/react';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { show } from '@/routes/assets';
import type { Renewal } from '@/types';

export function RenewalList({
    renewals,
    showAsset = true,
}: {
    renewals: Renewal[];
    showAsset?: boolean;
}) {
    return (
        <ul className="divide-y rounded-lg border text-sm">
            {renewals.map((renewal) => (
                <li key={`${renewal.asset_id}-${renewal.kind}`}>
                    <Link
                        href={show(renewal.asset_id)}
                        className="flex justify-between gap-3 p-3 hover:bg-accent"
                    >
                        <span>
                            {renewal.label}
                            {showAsset && ` · ${renewal.asset}`}
                        </span>
                        <span
                            className={cn(
                                'shrink-0',
                                renewal.days_left < 0
                                    ? 'text-destructive'
                                    : renewal.days_left <= 14
                                      ? 'font-medium'
                                      : 'text-muted-foreground',
                            )}
                        >
                            {renewal.days_left < 0
                                ? `Ended ${formatDate(renewal.date, { month: 'short', day: 'numeric', year: 'numeric' })}`
                                : renewal.days_left === 0
                                  ? 'Ends today'
                                  : `Ends ${formatDate(renewal.date, { month: 'short', day: 'numeric', year: 'numeric' })} · ${renewal.days_left} d`}
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
