import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import FamilyMemberController from '@/actions/App/Domains/Family/Http/Controllers/FamilyMemberController';
import FamilyRecordController from '@/actions/App/Domains/Family/Http/Controllers/FamilyRecordController';
import { DeleteButton } from '@/components/delete-button';
import { TextField } from '@/components/form-fields';
import { Page, Section } from '@/components/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { ContactForm } from '@/features/family/contact-form';
import { DocumentList } from '@/features/documents/document-list';
import { UploadDocumentForm } from '@/features/documents/upload-form';
import { ContactList } from '@/features/family/contact-list';
import { MemberFields } from '@/features/family/member-fields';
import { formatDate, label } from '@/lib/format';
import { cn } from '@/lib/utils';
import { show as showEvent } from '@/routes/calendar/events';
import { destroy, index } from '@/routes/family';
import { destroy as destroyDate } from '@/routes/family/dates';
import {
    destroy as destroyGift,
    update as updateGift,
} from '@/routes/family/gifts';
import { show as showTask } from '@/routes/tasks';
import type {
    DocumentCategory,
    StoredDocument,
    FamilyContact,
    FamilyMember,
    GiftIdea,
    ImportantDate,
    Task,
    TimelineEntry,
} from '@/types';

type Props = {
    member: FamilyMember;
    today: string;
    timeline: TimelineEntry[];
    tasks: Pick<Task, 'id' | 'title' | 'due_on'>[];
    contacts: FamilyContact[];
    importantDates: ImportantDate[];
    gifts: GiftIdea[];
    checkIn: { id: number; due_on: string | null } | null;
    documents: StoredDocument[];
    documentCategories: DocumentCategory[];
    relationships: string[];
    accounts: { value: number; label: string }[];
    canManage: boolean;
};

const filters = ['all', 'events', 'tasks', 'dates'] as const;

const matches = (filter: (typeof filters)[number], entry: TimelineEntry) =>
    filter === 'all' ||
    (filter === 'events' && entry.kind === 'event') ||
    (filter === 'tasks' && ['task', 'completed'].includes(entry.kind)) ||
    (filter === 'dates' && ['birthday', 'date'].includes(entry.kind));

function entryLink(entry: TimelineEntry) {
    if (entry.id === null) {
        return null;
    }

    return entry.kind === 'event'
        ? showEvent(entry.id, {
              query: entry.occurrence ? { occurrence: entry.occurrence } : {},
          })
        : showTask(entry.id);
}

export default function FamilyShow({
    member,
    today,
    timeline,
    tasks,
    contacts,
    importantDates,
    gifts,
    checkIn,
    documents,
    documentCategories,
    relationships,
    accounts,
    canManage,
}: Props) {
    const [filter, setFilter] = useState<(typeof filters)[number]>('all');
    const visible = timeline.filter((entry) => matches(filter, entry));

    return (
        <>
            <Head title={member.name} />
            <Page
                title={member.name}
                actions={
                    canManage && (
                        <DeleteButton
                            href={destroy(member.id)}
                            title={`Delete ${member.name}?`}
                            description="The profile is removed. Linked tasks and events are kept without this person."
                        />
                    )
                }
            >
                <Section title="Timeline">
                    <div
                        role="group"
                        aria-label="Filter timeline"
                        className="flex gap-1"
                    >
                        {filters.map((value) => (
                            <Button
                                key={value}
                                size="sm"
                                variant={
                                    filter === value ? 'secondary' : 'ghost'
                                }
                                aria-pressed={filter === value}
                                onClick={() => setFilter(value)}
                            >
                                {label(value)}
                            </Button>
                        ))}
                    </div>
                    {visible.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing from the last 30 days or the next 60.
                        </p>
                    ) : (
                        <ol className="space-y-1 text-sm">
                            {visible.map((entry) => {
                                const href = entryLink(entry);

                                return (
                                    <li
                                        key={entry.key}
                                        className={cn(
                                            'flex gap-2',
                                            entry.date < today &&
                                                'text-muted-foreground',
                                        )}
                                    >
                                        <span className="w-28 shrink-0">
                                            {formatDate(entry.date, {
                                                weekday: 'short',
                                                month: 'short',
                                                day: 'numeric',
                                            })}{' '}
                                            {entry.time}
                                        </span>
                                        {href ? (
                                            <Link
                                                href={href}
                                                className="underline"
                                            >
                                                {entry.title}
                                            </Link>
                                        ) : (
                                            <span>{entry.title}</span>
                                        )}
                                        {entry.kind === 'completed' && (
                                            <Badge variant="outline">
                                                Done
                                            </Badge>
                                        )}
                                        {entry.category &&
                                            entry.category !== 'general' && (
                                                <Badge variant="secondary">
                                                    {label(entry.category)}
                                                </Badge>
                                            )}
                                    </li>
                                );
                            })}
                        </ol>
                    )}
                </Section>

                <Section title="Open tasks">
                    {tasks.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No open tasks.
                        </p>
                    )}
                    <ul className="text-sm">
                        {tasks.map((task) => (
                            <li key={task.id}>
                                <Link
                                    href={showTask(task.id)}
                                    className="underline"
                                >
                                    {task.title}
                                </Link>{' '}
                                {task.due_on && (
                                    <span className="text-muted-foreground">
                                        Due {formatDate(task.due_on)}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </Section>

                <Section title="Check-ins">
                    {checkIn ? (
                        <p className="text-sm">
                            Next check-in{' '}
                            <Link
                                href={showTask(checkIn.id)}
                                className="underline"
                            >
                                {checkIn.due_on
                                    ? formatDate(checkIn.due_on)
                                    : 'scheduled'}
                            </Link>
                            .
                        </p>
                    ) : (
                        canManage && (
                            <Form
                                {...FamilyRecordController.storeCheckIn.form(
                                    member.id,
                                )}
                                options={{ preserveScroll: true }}
                                className="flex items-end gap-2"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <TextField
                                            label="Check in every (days)"
                                            id="check-in-days"
                                            name="every_days"
                                            type="number"
                                            min={1}
                                            max={365}
                                            defaultValue={14}
                                            error={errors.every_days}
                                        />
                                        <Button
                                            disabled={processing}
                                            variant="outline"
                                        >
                                            Start check-ins
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )
                    )}
                </Section>

                <Section title="Important dates">
                    <ul className="text-sm">
                        {importantDates.map((date) => (
                            <li
                                key={date.id}
                                className="flex items-center gap-2"
                            >
                                <span>
                                    {date.title} ·{' '}
                                    {formatDate(
                                        `${date.year ?? 2000}-${String(date.month).padStart(2, '0')}-${String(date.day).padStart(2, '0')}`,
                                        date.year
                                            ? {
                                                  year: 'numeric',
                                                  month: 'short',
                                                  day: 'numeric',
                                              }
                                            : {
                                                  month: 'short',
                                                  day: 'numeric',
                                              },
                                    )}
                                </span>
                                {canManage && (
                                    <DeleteButton
                                        href={destroyDate(date.id)}
                                        title={`Delete ${date.title}?`}
                                        description="The date is removed."
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                    {canManage && (
                        <Form
                            {...FamilyRecordController.storeDate.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="family_member_id"
                                        value={member.id}
                                    />
                                    <TextField
                                        label="Title"
                                        id="date-title"
                                        name="title"
                                        required
                                        placeholder="Anniversary"
                                        error={errors.title}
                                    />
                                    <TextField
                                        label="Date"
                                        id="date-date"
                                        name="date"
                                        type="date"
                                        required
                                        error={errors.date}
                                    />
                                    <div className="flex items-center gap-2 pb-2">
                                        <input
                                            type="hidden"
                                            name="year_known"
                                            value="0"
                                        />
                                        <Checkbox
                                            id="date-year-known"
                                            name="year_known"
                                            value="1"
                                            defaultChecked
                                        />
                                        <Label htmlFor="date-year-known">
                                            Count years
                                        </Label>
                                    </div>
                                    <Button
                                        disabled={processing}
                                        variant="outline"
                                    >
                                        Add date
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Section>

                <Section title="Gift ideas">
                    <ul className="divide-y rounded-lg border text-sm empty:hidden">
                        {gifts.map((gift) => (
                            <li
                                key={gift.id}
                                className="flex items-center gap-3 p-3"
                            >
                                <span className="flex-1">
                                    {gift.url ? (
                                        <a
                                            href={gift.url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="underline"
                                        >
                                            {gift.idea}
                                        </a>
                                    ) : (
                                        gift.idea
                                    )}
                                    {gift.occasion && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            · {gift.occasion}
                                        </span>
                                    )}
                                </span>
                                <select
                                    aria-label={`Status of ${gift.idea}`}
                                    disabled={!canManage}
                                    value={gift.status}
                                    className="rounded-md border bg-transparent px-2 py-1"
                                    onChange={(event) =>
                                        router.patch(
                                            updateGift.url(gift.id),
                                            { status: event.target.value },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {['idea', 'bought', 'given'].map(
                                        (status) => (
                                            <option key={status} value={status}>
                                                {label(status)}
                                            </option>
                                        ),
                                    )}
                                </select>
                                {canManage && (
                                    <DeleteButton
                                        href={destroyGift(gift.id)}
                                        title={`Delete ${gift.idea}?`}
                                        description="The gift idea is removed."
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                    {canManage && (
                        <Form
                            {...FamilyRecordController.storeGift.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="family_member_id"
                                        value={member.id}
                                    />
                                    <TextField
                                        label="Idea"
                                        id="gift-idea"
                                        name="idea"
                                        required
                                        error={errors.idea}
                                    />
                                    <TextField
                                        label="Occasion"
                                        id="gift-occasion"
                                        name="occasion"
                                        error={errors.occasion}
                                    />
                                    <TextField
                                        label="Link"
                                        id="gift-url"
                                        name="url"
                                        type="url"
                                        error={errors.url}
                                    />
                                    <Button
                                        disabled={processing}
                                        variant="outline"
                                    >
                                        Save idea
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Section>

                <Section title="Documents">
                    {documents.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No documents for {member.name}.
                        </p>
                    ) : (
                        <DocumentList
                            documents={documents}
                            today={today}
                            showLinks={false}
                        />
                    )}
                    {canManage && (
                        <UploadDocumentForm
                            categories={documentCategories}
                            fixedMemberId={member.id}
                            defaultCategory="identity"
                        />
                    )}
                </Section>

                <Section title="Contacts">
                    <ContactList contacts={contacts} canManage={canManage} />
                    {canManage && <ContactForm memberId={member.id} />}
                </Section>

                <Section title="Profile">
                    <Form
                        {...FamilyMemberController.update.form(member.id)}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <fieldset
                                disabled={!canManage}
                                className="space-y-4"
                            >
                                <MemberFields
                                    member={member}
                                    relationships={relationships}
                                    accounts={accounts}
                                    errors={errors}
                                />
                                {canManage && (
                                    <Button disabled={processing}>Save</Button>
                                )}
                            </fieldset>
                        )}
                    </Form>
                </Section>
            </Page>
        </>
    );
}

FamilyShow.layout = { breadcrumbs: [{ title: 'Family', href: index() }] };
