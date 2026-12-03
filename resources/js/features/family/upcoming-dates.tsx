import { Cake, CalendarHeart } from 'lucide-react';
import { formatDate } from '@/lib/format';
import type { UpcomingDate } from '@/types';

export function UpcomingDates({ dates }: { dates: UpcomingDate[] }) {
    if (dates.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No birthdays or important dates in the next 60 days.
            </p>
        );
    }

    return (
        <ul className="space-y-1 text-sm">
            {dates.map((date) => {
                const Icon = date.kind === 'birthday' ? Cake : CalendarHeart;

                return (
                    <li key={date.key} className="flex items-center gap-2">
                        <Icon
                            aria-hidden
                            className="size-4 text-muted-foreground"
                        />
                        <span className="w-16 text-muted-foreground">
                            {formatDate(date.date)}
                        </span>
                        <span>{date.title}</span>
                        {date.years !== null && date.years > 0 && (
                            <span className="text-muted-foreground">
                                ({date.kind === 'birthday' ? 'turns ' : ''}
                                {date.years})
                            </span>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}
