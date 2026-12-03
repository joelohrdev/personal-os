import { Form, Head, Link } from '@inertiajs/react';
import FamilyMemberController from '@/actions/App/Domains/Family/Http/Controllers/FamilyMemberController';
import { DeleteButton } from '@/components/delete-button';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { MemberFields } from '@/features/family/member-fields';
import { formatDate } from '@/lib/format';
import { show as showEvent } from '@/routes/calendar/events';
import { destroy, index } from '@/routes/family';
import { show as showTask } from '@/routes/tasks';
import type { CalendarEntry, FamilyMember, Task } from '@/types';

type Props = {
    member: FamilyMember;
    events: CalendarEntry[];
    tasks: Pick<Task, 'id' | 'title' | 'due_on'>[];
    relationships: string[];
    canManage: boolean;
};

export default function FamilyShow({
    member,
    events,
    tasks,
    relationships,
    canManage,
}: Props) {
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
                <Form
                    {...FamilyMemberController.update.form(member.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <fieldset disabled={!canManage} className="space-y-4">
                            <MemberFields
                                member={member}
                                relationships={relationships}
                                errors={errors}
                            />
                            {canManage && (
                                <Button disabled={processing}>Save</Button>
                            )}
                        </fieldset>
                    )}
                </Form>

                <Section title="Upcoming events">
                    {events.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Nothing in the next 60 days.
                        </p>
                    )}
                    <ul className="text-sm">
                        {events.map((event) => (
                            <li key={event.key}>
                                <Link
                                    href={showEvent(event.id)}
                                    className="underline"
                                >
                                    {event.title}
                                </Link>{' '}
                                <span className="text-muted-foreground">
                                    {formatDate(event.start_date)}{' '}
                                    {event.start_time}
                                </span>
                            </li>
                        ))}
                    </ul>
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
            </Page>
        </>
    );
}

FamilyShow.layout = { breadcrumbs: [{ title: 'Family', href: index() }] };
