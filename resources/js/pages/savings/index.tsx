import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import SavingsGoalController from '@/actions/App/Domains/Finance/Http/Controllers/SavingsGoalController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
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
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={index.url({
                                    query: {
                                        archived: showArchived ? undefined : 1,
                                    },
                                })}
                                preserveScroll
                                aria-pressed={showArchived}
                            >
                                {showArchived
                                    ? 'Hide archived'
                                    : 'Show archived'}
                            </Link>
                        </Button>
                        {canManage && (
                            <FormDialog
                                title="Add a savings goal"
                                className="sm:max-w-2xl"
                                trigger={
                                    <Button size="sm">
                                        <Plus aria-hidden />
                                        Add a goal
                                    </Button>
                                }
                            >
                                {(close) => (
                                    <Form
                                        {...SavingsGoalController.store.form()}
                                        resetOnSuccess
                                        options={{ preserveScroll: true }}
                                        onSuccess={close}
                                        className="space-y-4"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <SavingsFields
                                                    defaultCurrency={
                                                        defaultCurrency
                                                    }
                                                    errors={errors}
                                                />
                                                <DialogFooter>
                                                    <Button
                                                        disabled={processing}
                                                    >
                                                        Add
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
                {goals.length === 0 ? (
                    <EmptyState>No savings goals yet.</EmptyState>
                ) : (
                    <ul className="grid gap-3 sm:grid-cols-2">
                        {goals.map((goal) => (
                            <li key={goal.id}>
                                <Link
                                    href={show(goal.id)}
                                    className="block space-y-2 surface p-4 text-sm hover:bg-accent"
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
            </Page>
        </>
    );
}

SavingsIndex.layout = { breadcrumbs: [{ title: 'Savings', href: index() }] };
