import { Form, Head, Link, router } from '@inertiajs/react';
import SavingsGoalController from '@/actions/App/Domains/Finance/Http/Controllers/SavingsGoalController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { money } from '@/features/finance/money';
import {
    SavingsFields,
    SavingsProgress,
} from '@/features/finance/savings-fields';
import { formatDate } from '@/lib/format';
import { index, show } from '@/routes/savings';
import type { SavingsGoal } from '@/types';

type Props = {
    showArchived: boolean;
    goals: SavingsGoal[];
    defaultCurrency: string;
    canManage: boolean;
};

export default function SavingsIndex({
    showArchived,
    goals,
    defaultCurrency,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Savings" />
            <Page
                title="Savings goals"
                description="What you are saving for and how far along you are. Amounts are entered by hand."
            >
                {goals.length === 0 ? (
                    <EmptyState>No savings goals yet.</EmptyState>
                ) : (
                    <ul className="grid gap-3 sm:grid-cols-2">
                        {goals.map((goal) => (
                            <li key={goal.id}>
                                <Link
                                    href={show(goal.id)}
                                    className="block space-y-2 rounded-lg border p-4 text-sm hover:bg-accent"
                                >
                                    <div className="flex justify-between gap-2">
                                        <span className="font-medium">
                                            {goal.name}
                                            {goal.archived && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · archived
                                                </span>
                                            )}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {goal.percent ?? 0}%
                                        </span>
                                    </div>
                                    <SavingsProgress goal={goal} />
                                    <p className="text-muted-foreground">
                                        {money(goal.saved, goal.currency)} of{' '}
                                        {money(
                                            goal.target_amount,
                                            goal.currency,
                                        )}
                                        {goal.target_on &&
                                            ` by ${formatDate(goal.target_on, { month: 'short', year: 'numeric' })}`}
                                        {goal.monthly_needed &&
                                            ` · ${money(goal.monthly_needed, goal.currency)} a month to get there`}
                                    </p>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="show-archived"
                        checked={showArchived}
                        onCheckedChange={(on) =>
                            router.get(
                                index.url({
                                    query: { archived: on ? 1 : undefined },
                                }),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    />
                    <Label htmlFor="show-archived">Show archived</Label>
                </div>

                {canManage && (
                    <Section title="Add a savings goal">
                        <Form
                            {...SavingsGoalController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <SavingsFields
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

SavingsIndex.layout = { breadcrumbs: [{ title: 'Savings', href: index() }] };
