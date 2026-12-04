import { CircleCheck } from 'lucide-react';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Bill } from '@/types';

/**
 * Where a bill stands: paid (until the due date it covered passes), overdue, due soon or
 * simply due.
 */
export function BillStatus({ bill }: { bill: Bill }) {
    if (bill.cancelled) {
        return null;
    }

    if (bill.status === 'paid' && bill.paid_for) {
        return (
            <span
                className="inline-flex items-center gap-1 font-medium text-emerald-700 dark:text-emerald-400"
                title={
                    bill.next_due_on
                        ? `Next due ${formatDate(bill.next_due_on)}`
                        : undefined
                }
            >
                <CircleCheck aria-hidden className="size-4" />
                Paid for {formatDate(bill.paid_for)}
            </span>
        );
    }

    if (!bill.next_due_on) {
        return null;
    }

    return (
        <span
            className={cn(
                'text-muted-foreground',
                bill.status === 'overdue' && 'text-destructive-foreground',
                bill.status === 'due_soon' && 'font-medium text-foreground',
            )}
        >
            {bill.status === 'overdue' ? 'Was due' : 'Due'}{' '}
            {formatDate(bill.next_due_on)}
        </span>
    );
}
