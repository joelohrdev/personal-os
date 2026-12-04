import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import BillController from '@/actions/App/Domains/Finance/Http/Controllers/BillController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { BillFields } from '@/features/finance/bill-fields';
import { BillStatus } from '@/features/finance/bill-status';
import { money } from '@/features/finance/money';
import { label } from '@/lib/format';
import { index, show } from '@/routes/bills';
import type { Bill, BillKind } from '@/types';

type Props = {
    today: string;
    showCancelled: boolean;
    bills: Bill[];
    monthlyTotals: { currency: string; amount: string }[];
    billKinds: BillKind[];
    defaultCurrency: string;
    canManage: boolean;
};

export default function BillsIndex({
    showCancelled,
    bills,
    monthlyTotals,
    billKinds,
    defaultCurrency,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Bills" />
            <Page
                title="Bills & subscriptions"
                description="Recurring bills, subscriptions and renewals, tracked by hand. Nothing here connects to a bank or makes a payment."
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={index.url({
                                    query: {
                                        cancelled: showCancelled
                                            ? undefined
                                            : 1,
                                    },
                                })}
                                preserveScroll
                                aria-pressed={showCancelled}
                            >
                                {showCancelled
                                    ? 'Hide cancelled'
                                    : 'Show cancelled'}
                            </Link>
                        </Button>
                        {canManage && (
                            <FormDialog
                                title="Add a bill"
                                description="A bill, subscription or renewal to keep track of."
                                className="sm:max-w-2xl"
                                trigger={
                                    <Button size="sm">
                                        <Plus aria-hidden />
                                        Add a bill
                                    </Button>
                                }
                            >
                                {(close) => (
                                    <Form
                                        {...BillController.store.form()}
                                        resetOnSuccess
                                        options={{ preserveScroll: true }}
                                        onSuccess={close}
                                        className="space-y-4"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <BillFields
                                                    billKinds={billKinds}
                                                    defaultCurrency={
                                                        defaultCurrency
                                                    }
                                                    errors={errors}
                                                />
                                                <DialogFooter>
                                                    <Button
                                                        disabled={processing}
                                                    >
                                                        Add bill
                                                    </Button>
                                                </DialogFooter>
                                            </>
                                        )}
                                    </Form>
                                )}
                            </FormDialog>
                        )}
                    </div>
                }
            >
                {monthlyTotals.length > 0 && (
                    <p className="text-sm text-muted-foreground">
                        About{' '}
                        {monthlyTotals
                            .map((total) => money(total.amount, total.currency))
                            .join(' + ')}{' '}
                        a month in repeating costs.
                    </p>
                )}

                <Section title="Bills">
                    {bills.length === 0 ? (
                        <EmptyState>Nothing tracked yet.</EmptyState>
                    ) : (
                        <ul className="divide-y surface">
                            {bills.map((bill) => (
                                <li key={bill.id}>
                                    <Link
                                        href={show(bill.id)}
                                        className="flex flex-wrap justify-between gap-2 p-3 text-sm hover:bg-accent"
                                    >
                                        <span>
                                            <span className="font-medium">
                                                {bill.name}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {' · '}
                                                {label(bill.kind)}
                                                {bill.autopay && ' · autopay'}
                                                {bill.cancelled &&
                                                    ' · cancelled'}
                                            </span>
                                        </span>
                                        <span className="flex gap-3">
                                            <BillStatus bill={bill} />
                                            <span className="tabular-nums">
                                                {money(
                                                    bill.amount,
                                                    bill.currency,
                                                )}
                                            </span>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
            </Page>
        </>
    );
}

BillsIndex.layout = { breadcrumbs: [{ title: 'Bills', href: index() }] };
