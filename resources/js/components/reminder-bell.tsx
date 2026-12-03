import { Link, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/reminders';

export function ReminderBell() {
    const { unreadReminders } = usePage().props;

    return (
        <Button asChild variant="ghost" size="sm" className="relative">
            <Link
                href={index()}
                aria-label={
                    unreadReminders
                        ? `Reminders, ${unreadReminders} new`
                        : 'Reminders'
                }
            >
                <Bell />
                {unreadReminders > 0 && (
                    <span className="absolute -top-0.5 -right-0.5 min-w-4 rounded-full bg-primary px-1 text-[10px] text-primary-foreground">
                        {unreadReminders}
                    </span>
                )}
            </Link>
        </Button>
    );
}
