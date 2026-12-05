import { Check } from 'lucide-react';
import { useInstant } from '@/hooks/use-instant';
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
    const [shown, setShown] = useInstant(day);
    const toggle = () =>
        shown.value !== null
            ? setShown(
                  { value: null, done: false },
                  'delete',
                  destroy.url({ habit: habitId, date: day.date }),
              )
            : setShown(
                  { value: '1', done: true },
                  'put',
                  update.url({ habit: habitId, date: day.date }),
              );

    return (
        <button
            type="button"
            disabled={disabled}
            onClick={toggle}
            aria-pressed={shown.done}
            aria-label={`${name} on ${day.date}: ${shown.done ? 'done' : shown.value !== null ? `logged ${shown.value}` : 'not done'}`}
            title={day.date}
            className={cn(
                'flex items-center justify-center rounded border transition-colors disabled:cursor-default',
                size === 'sm' ? 'size-5' : 'size-8',
                shown.done
                    ? 'border-primary bg-primary text-primary-foreground'
                    : shown.value !== null
                      ? 'border-primary/50 bg-primary/20'
                      : shown.scheduled
                        ? 'hover:bg-accent'
                        : 'border-dashed opacity-40',
            )}
        >
            {shown.done && (
                <Check className={size === 'sm' ? 'size-3' : 'size-4'} />
            )}
        </button>
    );
}
