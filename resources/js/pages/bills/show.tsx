import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Receipt } from 'lucide-react';
import BillController from '@/actions/App/Domains/Finance/Http/Controllers/BillController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import { TextareaField, TextField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { BillFields } from '@/features/finance/bill-fields';
import { BillStatus } from '@/features/finance/bill-status';
import { money } from '@/features/finance/money';
import { formatDate, label } from '@/lib/format';
import { destroy, index } from '@/routes/bills';
import { destroy as destroyPayment } from '@/routes/bills/payments';
import type { Bill, BillKind, BillPayment } from '@/types';

type Props = {
    today: string;
    bill: Bill;
    payments: BillPayment[];
    billKinds: BillKind[];
    canManage: boolean;
};

export default function BillShow({
    today,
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
                        <div className="flex gap-2">
                            <DeleteButton
                                href={destroy(bill.id)}
                                title={`Delete ${bill.name}?`}
                                description="Its payment history is removed too. To keep the history, mark it cancelled instead."
                            />
                            <EditBillDialog bill={bill} billKinds={billKinds} />
                            {!bill.cancelled && (
                                <RecordPaymentDialog
                                    bill={bill}
                                    today={today}
                                />
                            )}
                        </div>
                    )
                }
            >
                <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    <BillStatus bill={bill} />
                    {bill.status === 'paid' && bill.next_due_on && (
                        <span className="text-muted-foreground">
                            Next due {formatDate(bill.next_due_on)}
                        </span>
                    )}
                    {!bill.next_due_on && !bill.paid_for && !bill.cancelled && (
                        <span className="text-muted-foreground">
                            Nothing due.
                        </span>
                    )}
                </p>

                <Section title="Payment history">
                    {history.length === 0 ? (
                        <EmptyState>No payments recorded.</EmptyState>
                    ) : (
                        <ul className="divide-y surface text-sm">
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
            </Page>
        </>
    );
}

function RecordPaymentDialog({ bill, today }: { bill: Bill; today: string }) {
    return (
        <FormDialog
            title="Record a payment"
            description="Records a payment already made. A repeating bill moves on to its next due date."
            trigger={
                <Button size="sm">
                    <Receipt aria-hidden />
                    Record payment
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...BillController.storePayment.form(bill.id)}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-2">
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
                                    defaultValue={today}
                                    error={errors.paid_on}
                                />
                                <TextareaField
                                    label="Notes"
                                    name="notes"
                                    error={errors.notes}
                                    wrapperClassName="sm:col-span-2"
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Record payment
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditBillDialog({
    bill,
    billKinds,
}: {
    bill: Bill;
    billKinds: BillKind[];
}) {
    return (
        <FormDialog
            title={`Edit ${bill.name}`}
            className="sm:max-w-2xl"
            trigger={
                <Button variant="outline" size="sm">
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    key={bill.id}
                    {...BillController.update.form(bill.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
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
                                    Cancelled: no more reminders, history kept
                                </Label>
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

BillShow.layout = { breadcrumbs: [{ title: 'Bills', href: index() }] };
