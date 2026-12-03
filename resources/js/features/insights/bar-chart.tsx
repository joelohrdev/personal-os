import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { formatDate } from '@/lib/format';
import type { InsightPoint } from '@/types';

/**
 * A small bar chart. Empty buckets show as a gap, never as zero, so missing data
 * is not mistaken for a bad day.
 */
export function BarChart({
    points,
    max,
    unit = '',
    hrefFor,
}: {
    points: InsightPoint[];
    max?: number;
    unit?: string;
    hrefFor?: (point: InsightPoint) => NonNullable<InertiaLinkProps['href']>;
}) {
    const top = Math.max(
        max ?? 0,
        ...points.map((point) => point.value ?? 0),
        1,
    );

    return (
        <ol
            className="flex h-24 items-end gap-px rounded-md border p-1"
            aria-label="Chart"
        >
            {points.map((point) => {
                const text = `${formatDate(point.date, { month: 'short', day: 'numeric' })}: ${
                    point.value === null ? 'no data' : `${point.value}${unit}`
                }`;
                const bar = (
                    <span
                        className={
                            point.value === null
                                ? 'block h-1 w-full rounded-sm bg-muted'
                                : 'block w-full rounded-sm bg-primary/70 group-hover:bg-primary'
                        }
                        style={
                            point.value === null
                                ? undefined
                                : {
                                      height: `${Math.max(4, (point.value / top) * 100)}%`,
                                  }
                        }
                    />
                );

                return (
                    <li
                        key={point.date}
                        className="group flex h-full min-w-0 flex-1 items-end"
                        title={text}
                    >
                        {hrefFor ? (
                            <Link
                                href={hrefFor(point)}
                                className="flex h-full w-full items-end"
                                aria-label={text}
                            >
                                {bar}
                            </Link>
                        ) : (
                            <span className="flex h-full w-full items-end">
                                <span className="sr-only">{text}</span>
                                {bar}
                            </span>
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

export function Meter({
    percent,
    color,
}: {
    percent: number | null;
    color?: string | null;
}) {
    return (
        <span className="block h-2 w-full overflow-hidden rounded-full bg-muted">
            {percent !== null && (
                <span
                    className="block h-full rounded-full bg-primary/70"
                    style={{
                        width: `${Math.min(100, percent)}%`,
                        backgroundColor: color ?? undefined,
                    }}
                />
            )}
        </span>
    );
}
