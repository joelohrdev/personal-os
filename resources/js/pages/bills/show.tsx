import { Form, Head, router } from '@inertiajs/react';
import BillController from '@/actions/App/Domains/Finance/Http/Controllers/BillController';
import { DeleteButton } from '@/components/delete-button';
import { TextareaField, TextField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { BillFields } from '@/features/finance/bill-fields';
import { BillStatus } from '@/features/finance/bill-status';
import { money } from '@/features/finance/money';
import { formatDate, label } from '@/lib/format';
import { destroy, index } from '@/routes/bills';
import { destroy as destroyPayment } from '@/routes/bills/payments';
import type { Bill, BillKind, BillPayment } from '@/types';

type Props = {
    bill: Bill;
    payments: BillPayment[];
    billKinds: BillKind[];
    canManage: boolean;
};

export default function BillShow({
    bill,
    payments: history,
    billKinds,
    canManage,
}: Props) {
    return (
        <>
            <Head title={bill.name} />
            <Page
                title={bill.name}
                description={[
                    label(bill.kind),
                    money(bill.amount, bill.currency),
                    bill.monthly_cost &&
                        `about ${money(bill.monthly_cost, bill.currency)} a month`,
                    bill.autopay ? 'Autopay' : null,
                    bill.cancelled ? 'Cancelled' : null,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    canManage && (
                        <DeleteButton
                            href={destroy(bill.id)}
                            title={`Delete ${bill.name}?`}
                            description="Its payment history is removed too. To keep the history, mark it cancelled instead."
                        />
                    )
                }
            >
                <p className="text-sm">
                    <BillStatus bill={bill} />
                    {!bill.next_due_on && !bill.cancelled && (
                        <span className="text-muted-foreground">
                            Nothing due.
                        </span>
                    )}
                </p>

                {canManage && !bill.cancelled && (
                    <Section title="Record a payment">
                        <Form
                            {...BillController.storePayment.form(bill.id)}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        <TextField
                                            label={`Amount (${bill.currency})`}
                                            name="amount"
                                            inputMode="decimal"
                                            required
                                            defaultValue={bill.amount}
                                            error={errors.amount}
                                        />
                                        <TextField
                                            label="Paid on"
                                            name="paid_on"
                                            type="date"
                                            required
                                            error={errors.paid_on}
                                        />
                                        <TextareaField
                                            label="Notes"
                                            name="notes"
                                            error={errors.notes}
                                        />
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        Records a payment already made. A
                                        repeating bill moves on to its next due
                                        date.
                                    </p>
                                    <Button disabled={processing}>
                                        Record payment
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}

                <Section title="Payment history">
                    {history.length === 0 ? (
                        <EmptyState>No payments recorded.</EmptyState>
                    ) : (
                        <ul className="divide-y rounded-lg border text-sm">
                            {history.map((payment) => (
                                <li
                                    key={payment.id}
                                    className="flex items-center justify-between gap-3 p-3"
                                >
                                    <span>
                                        {formatDate(payment.paid_on, {
                                            month: 'short',
                                            day: 'numeric',
                                            year: 'numeric',
                                        })}
                                        {payment.notes && (
                                            <span className="text-muted-foreground">
                                                {' · '}
                                                {payment.notes}
                                            </span>
                                        )}
                                    </span>
                                    <span className="flex items-center gap-2">
                                        <span className="tabular-nums">
                                            {money(
                                                payment.amount,
                                                payment.currency,
                                            )}
                                        </span>
                                        {canManage && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    router.delete(
                                                        destroyPayment.url(
                                                            payment.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Remove
                                            </Button>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                {canManage && (
                    <Section title="Details">
                        <Form
                            key={bill.id}
                            {...BillController.update.form(bill.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <BillFields
                                        bill={bill}
                                        billKinds={billKinds}
                                        errors={errors}
                                    />
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="hidden"
                                            name="cancelled"
                                            value="0"
                                        />
                                        <Checkbox
                                            id="cancelled"
                                            name="cancelled"
                                            value="1"
                                            defaultChecked={bill.cancelled}
                                        />
                                        <Label htmlFor="cancelled">
                                            Cancelled: no more reminders,
                                            history kept
                                        </Label>
                                    </div>
                                    <Button disabled={processing}>Save</Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

BillShow.layout = { breadcrumbs: [{ title: 'Bills', href: index() }] };
