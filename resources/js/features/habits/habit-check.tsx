import { router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { destroy, update } from '@/routes/habits/logs';
import { cn } from '@/lib/utils';
import type { HabitDay } from '@/types';

/**
 * Marks a day as done at the habit's target, or clears it. Habits with a unit are logged with a value on the habit page.
 */
export function HabitCheck({
    habitId,
    name,
    day,
    size = 'md',
    disabled = false,
}: {
    habitId: number;
    name: string;
    day: HabitDay;
    size?: 'sm' | 'md';
    disabled?: boolean;
}) {
    const toggle = () =>
        day.value !== null
            ? router.delete(destroy.url({ habit: habitId, date: day.date }), {
                  preserveScroll: true,
              })
            : router.put(
                  update.url({ habit: habitId, date: day.date }),
                  {},
                  { preserveScroll: true },
              );

    return (
        <button
            type="button"
            disabled={disabled}
            onClick={toggle}
            aria-pressed={day.done}
            aria-label={`${name} on ${day.date}: ${day.done ? 'done' : day.value !== null ? `logged ${day.value}` : 'not done'}`}
            title={day.date}
            className={cn(
                'flex items-center justify-center rounded border transition-colors disabled:cursor-default',
                size === 'sm' ? 'size-5' : 'size-8',
                day.done
                    ? 'border-primary bg-primary text-primary-foreground'
                    : day.value !== null
                      ? 'border-primary/50 bg-primary/20'
                      : day.scheduled
                        ? 'hover:bg-accent'
                        : 'border-dashed opacity-40',
            )}
        >
            {day.done && (
                <Check className={size === 'sm' ? 'size-3' : 'size-4'} />
            )}
        </button>
    );
}
