import { Form, Head, router } from '@inertiajs/react';
import { ArrowLeftRight, Pencil } from 'lucide-react';
import SavingsGoalController from '@/actions/App/Domains/Finance/Http/Controllers/SavingsGoalController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import { TextareaField, TextField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { money } from '@/features/finance/money';
import {
    SavingsFields,
    SavingsProgress,
} from '@/features/finance/savings-fields';
import { formatDate } from '@/lib/format';
import { destroy, index } from '@/routes/savings';
import { destroy as destroyContribution } from '@/routes/savings/contributions';
import type { SavingsContribution, SavingsGoal } from '@/types';

type Props = {
    goal: SavingsGoal;
    contributions: SavingsContribution[];
    canManage: boolean;
};

export default function SavingsShow({
    goal,
    contributions: history,
    canManage,
}: Props) {
    return (
        <>
            <Head title={goal.name} />
            <Page
                title={goal.name}
                description={`${money(goal.saved, goal.currency)} of ${money(goal.target_amount, goal.currency)} saved`}
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <DeleteButton
                                href={destroy(goal.id)}
                                title={`Delete ${goal.name}?`}
                                description="Its history is removed too. To keep it, archive the goal instead."
                            />
                            <EditGoalDialog goal={goal} />
                            <ContributionDialog goal={goal} />
                        </div>
                    )
                }
            >
                <div className="space-y-2 text-sm">
                    <SavingsProgress goal={goal} />
                    <p className="text-muted-foreground">
                        {goal.percent ?? 0}% ·{' '}
                        {money(goal.remaining, goal.currency)} to go
                        {goal.target_on &&
                            ` · target ${formatDate(goal.target_on, { month: 'long', day: 'numeric', year: 'numeric' })}`}
                        {goal.monthly_needed &&
                            ` · ${money(goal.monthly_needed, goal.currency)} a month for ${goal.months_left} month${goal.months_left === 1 ? '' : 's'}`}
                    </p>
                </div>

                <Section title="History">
                    {history.length === 0 ? (
                        <EmptyState>Nothing recorded yet.</EmptyState>
                    ) : (
                        <ul className="divide-y surface text-sm">
                            {history.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex items-center justify-between gap-3 p-3"
                                >
                                    <span>
                                        {formatDate(entry.contributed_on, {
                                            month: 'short',
                                            day: 'numeric',
                                            year: 'numeric',
                                        })}
                                        {entry.notes && (
                                            <span className="text-muted-foreground">
                                                {' · '}
                                                {entry.notes}
                                            </span>
                                        )}
                                    </span>
                                    <span className="flex items-center gap-2">
                                        <span className="tabular-nums">
                                            {money(entry.amount, goal.currency)}
                                        </span>
                                        {canManage && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    router.delete(
                                                        destroyContribution.url(
                                                            entry.id,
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

function ContributionDialog({ goal }: { goal: SavingsGoal }) {
    return (
        <FormDialog
            title="Add or withdraw"
            description="Use a negative amount to record a withdrawal."
            trigger={
                <Button size="sm">
                    <ArrowLeftRight aria-hidden />
                    Add or withdraw
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...SavingsGoalController.storeContribution.form(goal.id)}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <TextField
                                    label={`Amount (${goal.currency})`}
                                    name="amount"
                                    inputMode="decimal"
                                    required
                                    placeholder="Negative to withdraw"
                                    error={errors.amount}
                                />
                                <TextField
                                    label="On"
                                    name="contributed_on"
                                    type="date"
                                    required
                                    error={errors.contributed_on}
                                />
                                <TextareaField
                                    label="Notes"
                                    name="notes"
                                    error={errors.notes}
                                    wrapperClassName="sm:col-span-2"
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Record</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditGoalDialog({ goal }: { goal: SavingsGoal }) {
    return (
        <FormDialog
            title={`Edit ${goal.name}`}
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
                    key={goal.id}
                    {...SavingsGoalController.update.form(goal.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <SavingsFields goal={goal} errors={errors} />
                            <div className="flex items-center gap-2">
                                <input
                                    type="hidden"
                                    name="archived"
                                    value="0"
                                />
                                <Checkbox
                                    id="archived"
                                    name="archived"
                                    value="1"
                                    defaultChecked={goal.archived}
                                />
                                <Label htmlFor="archived">Archived</Label>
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

SavingsShow.layout = { breadcrumbs: [{ title: 'Savings', href: index() }] };
