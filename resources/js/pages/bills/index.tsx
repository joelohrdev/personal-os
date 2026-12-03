import { Form, Head, Link, router } from '@inertiajs/react';
import BillController from '@/actions/App/Domains/Finance/Http/Controllers/BillController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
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
                        <ul className="divide-y rounded-lg border">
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

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="show-cancelled"
                        checked={showCancelled}
                        onCheckedChange={(on) =>
                            router.get(
                                index.url({
                                    query: { cancelled: on ? 1 : undefined },
                                }),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    />
                    <Label htmlFor="show-cancelled">Show cancelled</Label>
                </div>

                {canManage && (
                    <Section title="Add a bill">
                        <Form
                            {...BillController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <BillFields
                                        billKinds={billKinds}
                                        defaultCurrency={defaultCurrency}
                                        errors={errors}
                                    />
                                    <Button disabled={processing}>Add</Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

BillsIndex.layout = { breadcrumbs: [{ title: 'Bills', href: index() }] };
