import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Bill } from '@/types';

export function BillStatus({ bill }: { bill: Bill }) {
    if (!bill.next_due_on || bill.cancelled) {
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
