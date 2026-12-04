import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import FamilyMemberController from '@/actions/App/Domains/Family/Http/Controllers/FamilyMemberController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { ContactForm } from '@/features/family/contact-form';
import { ContactList } from '@/features/family/contact-list';
import { MemberFields } from '@/features/family/member-fields';
import { UpcomingDates } from '@/features/family/upcoming-dates';
import { TaskRow } from '@/features/tasks/task-row';
import { formatDate, formatTime } from '@/lib/format';
import { index, show } from '@/routes/family';
import type {
    CalendarEntry,
    FamilyContact,
    FamilyMember,
    Task,
    UpcomingDate,
} from '@/types';

type MemberCard = Pick<
    FamilyMember,
    'id' | 'name' | 'relationship' | 'color'
> & {
    open_tasks_count: number;
    next_event: CalendarEntry | null;
};

type Props = {
    members: MemberCard[];
    upcomingDates: UpcomingDate[];
    emergencyContacts: FamilyContact[];
    chores: (Task & {
        assignee: { id: number; name: string; color: string };
    })[];
    today: string;
    relationships: string[];
    accounts: { value: number; label: string }[];
    canManage: boolean;
};

export default function FamilyIndex({
    members,
    upcomingDates,
    emergencyContacts,
    chores,
    today,
    relationships,
    accounts,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Family" />
            <Page
                title="Family"
                description="The people your plans are about."
                actions={
                    canManage && (
                        <FormDialog
                            title="Add a person"
                            className="sm:max-w-2xl"
                            trigger={
                                <Button size="sm">
                                    <Plus aria-hidden />
                                    Add a person
                                </Button>
                            }
                        >
                            {(close) => (
                                <Form
                                    {...FamilyMemberController.store.form()}
                                    resetOnSuccess
                                    onSuccess={close}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <MemberFields
                                                relationships={relationships}
                                                accounts={accounts}
                                                errors={errors}
                                            />
                                            <DialogFooter>
                                                <Button
                                                    disabled={processing}
                                                    data-test="add-member-button"
                                                >
                                                    Add person
                                                </Button>
                                            </DialogFooter>
                                        </>
                                    )}
                                </Form>
                            )}
                        </FormDialog>
                    )
                }
            >
                {members.length === 0 ? (
                    <EmptyState>No family profiles yet.</EmptyState>
                ) : (
                    <ul className="grid gap-3 sm:grid-cols-2">
                        {members.map((member) => (
                            <li key={member.id}>
                                <Link
                                    href={show(member.id)}
                                    className="block surface p-3 hover:bg-accent"
                                >
                                    <span className="flex items-center gap-2">
                                        <span
                                            aria-hidden
                                            className="size-3 rounded-full"
                                            style={{
                                                backgroundColor: member.color,
                                            }}
                                        />
                                        <span className="font-medium">
                                            {member.name}
                                        </span>
                                        <span className="text-sm text-muted-foreground capitalize">
                                            {member.relationship}
                                        </span>
                                    </span>
                                    <span className="mt-1 block text-sm text-muted-foreground">
                                        {member.next_event
                                            ? `Next: ${member.next_event.title}, ${formatDate(member.next_event.start_date)} ${formatTime(member.next_event.start_time)}`
                                            : 'Nothing this week'}
                                        {' · '}
                                        {member.open_tasks_count} open{' '}
                                        {member.open_tasks_count === 1
                                            ? 'task'
                                            : 'tasks'}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <Section title="Coming up">
                    <UpcomingDates dates={upcomingDates} />
                </Section>

                <Section title="Chores and shared responsibilities">
                    {chores.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Repeating tasks assigned to someone show here.
                        </p>
                    ) : (
                        <ul className="divide-y surface">
                            {chores.map((chore) => (
                                <TaskRow
                                    key={chore.id}
                                    task={{
                                        ...chore,
                                        title: `${chore.title} · ${chore.assignee.name}`,
                                    }}
                                    today={today}
                                    canManage={canManage}
                                />
                            ))}
                        </ul>
                    )}
                </Section>

                <Section title="Emergency contacts">
                    <ContactList
                        contacts={emergencyContacts}
                        canManage={canManage}
                        showPerson
                    />
                    {canManage && (
                        <FormDialog
                            title="Add a contact"
                            description="Tick Emergency contact for it to show here."
                            className="sm:max-w-2xl"
                            trigger={
                                <Button variant="outline" size="sm">
                                    <Plus aria-hidden />
                                    Add contact
                                </Button>
                            }
                        >
                            {(close) => <ContactForm onSuccess={close} />}
                        </FormDialog>
                    )}
                </Section>
            </Page>
        </>
    );
}

FamilyIndex.layout = { breadcrumbs: [{ title: 'Family', href: index() }] };
