import { Form, Head, Link } from '@inertiajs/react';
import InboxController from '@/actions/App/Domains/Inbox/Http/Controllers/InboxController';
import { FormDialog } from '@/components/form-dialog';
import { SelectField, TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogClose, DialogFooter } from '@/components/ui/dialog';
import { openQuickCapture } from '@/features/inbox/quick-capture';
import { SplitSuggestion } from '@/features/inbox/split-suggestion';
import { options } from '@/lib/format';
import { index } from '@/routes/inbox';
import { show } from '@/routes/tasks';
import type { InboxItem, Paginated } from '@/types';

function PendingItem({
    item,
    canManage,
    canSuggest,
}: {
    item: InboxItem;
    canManage: boolean;
    canSuggest: boolean;
}) {
    return (
        <li className="space-y-3 p-3">
            <p className="text-sm break-words whitespace-pre-wrap">
                {item.raw_text}
            </p>
            {canManage && (
                <div className="flex gap-2">
                    <MakeTaskDialog item={item} />
                    <Form
                        {...InboxController.process.form(item.id)}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="resolution"
                                    value="dismiss"
                                />
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    disabled={processing}
                                >
                                    Dismiss
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            )}
            {canManage && canSuggest && <SplitSuggestion itemId={item.id} />}
        </li>
    );
}

function MakeTaskDialog({ item }: { item: InboxItem }) {
    return (
        <FormDialog
            title="Make a task"
            trigger={
                <Button size="sm" variant="secondary">
                    Make task
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...InboxController.process.form(item.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-3">
                                <input
                                    type="hidden"
                                    name="resolution"
                                    value="task"
                                />
                                <TextField
                                    label="Title"
                                    id={`title-${item.id}`}
                                    name="title"
                                    required
                                    maxLength={255}
                                    defaultValue={item.raw_text
                                        .split('\n')[0]
                                        .slice(0, 255)}
                                    error={errors.title}
                                    wrapperClassName="sm:col-span-3"
                                />
                                <SelectField
                                    label="Priority"
                                    id={`priority-${item.id}`}
                                    name="priority"
                                    defaultValue="normal"
                                    options={options(['low', 'normal', 'high'])}
                                    error={errors.priority}
                                />
                                <TextField
                                    label="Planned for"
                                    id={`scheduled-${item.id}`}
                                    name="scheduled_on"
                                    type="date"
                                    error={errors.scheduled_on}
                                />
                                <TextField
                                    label="Due"
                                    id={`due-${item.id}`}
                                    name="due_on"
                                    type="date"
                                    error={errors.due_on}
                                />
                                <InputError message={errors.resolution} />
                            </div>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="ghost" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button
                                    disabled={processing}
                                    data-test="create-task-from-item-button"
                                >
                                    Create task
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

type Props = {
    items: Paginated<InboxItem>;
    processed: InboxItem[];
    canManage: boolean;
    canSuggest: boolean;
};

export default function InboxIndex({
    items,
    processed,
    canManage,
    canSuggest,
}: Props) {
    return (
        <>
            <Head title="Inbox" />
            <Page
                title="Inbox"
                description="Turn each capture into something actionable, or let it go."
                actions={
                    canManage && (
                        <Button onClick={openQuickCapture}>Capture</Button>
                    )
                }
            >
                {items.data.length === 0 ? (
                    <EmptyState>Your inbox is clear.</EmptyState>
                ) : (
                    <ul className="divide-y surface">
                        {items.data.map((item) => (
                            <PendingItem
                                key={item.id}
                                item={item}
                                canManage={canManage}
                                canSuggest={canSuggest}
                            />
                        ))}
                    </ul>
                )}

                <div className="flex justify-between">
                    {items.prev_page_url ? (
                        <Link
                            href={items.prev_page_url}
                            className="text-sm underline"
                        >
                            Previous
                        </Link>
                    ) : (
                        <span />
                    )}
                    {items.next_page_url && (
                        <Link
                            href={items.next_page_url}
                            className="text-sm underline"
                        >
                            Next
                        </Link>
                    )}
                </div>

                {processed.length > 0 && (
                    <Section title="Recently processed">
                        <ul className="divide-y surface text-sm text-muted-foreground">
                            {processed.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex justify-between gap-3 p-3"
                                >
                                    <span className="truncate">
                                        {item.raw_text}
                                    </span>
                                    {item.target_type === 'task' &&
                                    item.target_id ? (
                                        <Link
                                            href={show(item.target_id)}
                                            className="shrink-0 underline"
                                        >
                                            Task
                                        </Link>
                                    ) : (
                                        <span className="shrink-0">
                                            Dismissed
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}
            </Page>
        </>
    );
}

InboxIndex.layout = { breadcrumbs: [{ title: 'Inbox', href: index() }] };
