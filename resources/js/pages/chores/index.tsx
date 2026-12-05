import { Form, Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import ChoreController from '@/actions/App/Domains/Chores/Http/Controllers/ChoreController';
import { FormDialog } from '@/components/form-dialog';
import {
    SelectField,
    TextField,
    TextareaField,
} from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { index, plan as planWeek } from '@/routes/chores';
import { update as updateItem } from '@/routes/chores/items';
import { destroy as destroyRule } from '@/routes/chores/rules';
import { destroy as destroyRoom } from '@/routes/rooms';
import { saveInBackground } from '@/hooks/use-instant';

type Room = {
    id: number;
    name: string;
    tasks: string | null;
    times_per_week: number | null;
    minutes: number | null;
};

type PlanItem = {
    id: number;
    room_name: string;
    day: string;
    task: string;
    done: boolean;
};

type Props = {
    week: string;
    today: string;
    days: string[];
    previousWeek: string;
    nextWeek: string;
    rooms: Room[];
    rules: { id: number; rule: string }[];
    plan: {
        source: 'ai' | 'even';
        summary: string | null;
        items: PlanItem[];
    } | null;
    canManage: boolean;
    aiEnabled: boolean;
    aiSharesChores: boolean;
};

const frequencies = [1, 2, 3, 4, 5, 6, 7].map((value) => ({
    value,
    label:
        value === 7
            ? 'Every day'
            : value === 1
              ? 'Once a week'
              : `${value} times a week`,
}));

function ChoreItem({ item }: { item: PlanItem }) {
    return (
        <label
            className={cn(
                'flex cursor-pointer items-start gap-2 rounded-sm border bg-card px-2 py-1.5 text-xs leading-snug hover:bg-accent',
                item.done && 'opacity-60',
            )}
        >
            <Checkbox
                className="mt-0.5"
                checked={item.done}
                aria-label={`${item.room_name}: ${item.task}`}
                onCheckedChange={(on) =>
                    saveInBackground(
                        'patch',
                        updateItem.url(item.id),
                        { done: on === true },
                        {
                            optimistic: (props) => {
                                const plan = props.plan as Props['plan'];

                                return plan
                                    ? {
                                          plan: {
                                              ...plan,
                                              items: plan.items.map((other) =>
                                                  other.id === item.id
                                                      ? {
                                                            ...other,
                                                            done: on === true,
                                                        }
                                                      : other,
                                              ),
                                          },
                                      }
                                    : {};
                            },
                        },
                    )
                }
            />
            <span className="min-w-0">
                <span className="block font-medium break-words">
                    {item.room_name}
                </span>
                <span
                    className={cn(
                        'block break-words text-muted-foreground',
                        item.done && 'line-through',
                    )}
                >
                    {item.task}
                </span>
            </span>
        </label>
    );
}

function RoomRow({
    room,
    canManage,
    aiDecides,
}: {
    room: Room;
    canManage: boolean;
    aiDecides: boolean;
}) {
    const often =
        frequencies.find((option) => option.value === room.times_per_week)
            ?.label ?? (aiDecides ? 'AI decides how often' : 'Once a week');

    return (
        <li className="flex items-start gap-3 py-2">
            <div className="min-w-0 flex-1">
                <p className="font-medium">{room.name}</p>
                <p className="text-sm text-muted-foreground">
                    {often}
                    {room.minutes ? ` · ${room.minutes} min` : ''}
                    {room.tasks ? ` · ${room.tasks}` : ''}
                </p>
            </div>
            {canManage && (
                <div className="flex gap-1">
                    <EditRoomDialog room={room} />
                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                            router.delete(destroyRoom.url(room.id), {
                                preserveScroll: true,
                            })
                        }
                    >
                        Remove
                    </Button>
                </div>
            )}
        </li>
    );
}

function AddRoomsDialog() {
    return (
        <FormDialog
            title="Add things to clean"
            description="Rooms and chores to spread across the week, one per line."
            trigger={
                <Button size="sm">
                    <Plus aria-hidden />
                    Add things to clean
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...ChoreController.storeRoom.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <TextareaField
                                label="Add rooms and things to clean, one per line"
                                id="new-rooms"
                                name="names"
                                rows={5}
                                required
                                placeholder={
                                    'Kitchen\nBathroom\nLitter boxes\nLiving room'
                                }
                                error={errors.names}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Add to the list
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditRoomDialog({ room }: { room: Room }) {
    const prefix = `room-${room.id}`;

    return (
        <FormDialog
            title={`Edit ${room.name}`}
            className="sm:max-w-2xl"
            trigger={
                <Button size="sm" variant="ghost">
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...ChoreController.updateRoom.form(room.id)}
                    onSuccess={close}
                    options={{ preserveScroll: true }}
                    className="grid gap-3 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <TextField
                                label="Name"
                                id={`${prefix}-name`}
                                name="name"
                                required
                                defaultValue={room.name}
                                placeholder="Kitchen"
                                error={errors.name}
                            />
                            <div className="grid grid-cols-2 gap-3">
                                <SelectField
                                    label="How often"
                                    id={`${prefix}-times`}
                                    name="times_per_week"
                                    placeholder="Let AI decide"
                                    defaultValue={room.times_per_week}
                                    options={frequencies}
                                    error={errors.times_per_week}
                                />
                                <TextField
                                    label="Minutes"
                                    id={`${prefix}-minutes`}
                                    name="minutes"
                                    type="number"
                                    min={5}
                                    max={240}
                                    defaultValue={room.minutes ?? ''}
                                    placeholder="20"
                                    error={errors.minutes}
                                />
                            </div>
                            <TextareaField
                                label="What cleaning it involves"
                                id={`${prefix}-tasks`}
                                name="tasks"
                                rows={2}
                                defaultValue={room.tasks ?? ''}
                                placeholder="Wipe counters, clean the hob, mop the floor"
                                error={errors.tasks}
                                wrapperClassName="sm:col-span-2"
                            />
                            <DialogFooter className="sm:col-span-2">
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

export default function ChoresIndex({
    week,
    today,
    days,
    previousWeek,
    nextWeek,
    rooms,
    rules,
    plan,
    canManage,
    aiEnabled,
    aiSharesChores,
}: Props) {
    const canPlanWithAi = aiEnabled && aiSharesChores;
    const [planning, setPlanning] = useState<'ai' | 'even' | null>(null);
    const items = plan?.items ?? [];
    const done = items.filter((item) => item.done).length;
    const generate = (source: 'ai' | 'even') =>
        router.post(
            planWeek.url(),
            { week, source },
            {
                preserveScroll: true,
                onStart: () => setPlanning(source),
                onFinish: () => setPlanning(null),
            },
        );

    return (
        <>
            <Head title="Chores" />
            <Page
                wide
                title="Chores"
                description={`Week of ${formatDate(week, { month: 'long', day: 'numeric', year: 'numeric' })}`}
                actions={
                    canManage &&
                    rooms.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {canPlanWithAi && (
                                <Button
                                    disabled={planning !== null}
                                    onClick={() => generate('ai')}
                                >
                                    {planning === 'ai'
                                        ? 'Planning…'
                                        : plan
                                          ? 'Re-plan with AI'
                                          : 'Plan with AI'}
                                </Button>
                            )}
                            <Button
                                variant={canPlanWithAi ? 'outline' : 'default'}
                                disabled={planning !== null}
                                onClick={() => generate('even')}
                            >
                                {planning === 'even'
                                    ? 'Planning…'
                                    : 'Spread evenly'}
                            </Button>
                        </div>
                    )
                }
            >
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex gap-1">
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={index({ query: { week: previousWeek } })}
                                aria-label="Previous week"
                            >
                                ←
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href={index()}>This week</Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={index({ query: { week: nextWeek } })}
                                aria-label="Next week"
                            >
                                →
                            </Link>
                        </Button>
                    </div>
                    {plan && (
                        <p className="eyebrow text-muted-foreground">
                            {done} of {items.length} done ·{' '}
                            {plan.source === 'ai'
                                ? 'Planned by AI'
                                : 'Spread evenly'}
                        </p>
                    )}
                </div>

                {canManage && aiEnabled && !aiSharesChores && (
                    <p className="text-sm text-muted-foreground">
                        To plan with AI, turn on{' '}
                        <Link href={editAiSettings()} className="underline">
                            Rooms and the coming week’s chores
                        </Link>{' '}
                        in AI settings.
                    </p>
                )}

                {plan?.summary && (
                    <p className="max-w-3xl font-serif text-lg italic">
                        {plan.summary}
                    </p>
                )}

                {!plan ? (
                    <EmptyState>
                        {rooms.length === 0
                            ? 'Add the rooms and things you keep clean below, then plan the week.'
                            : canManage
                              ? 'No plan for this week yet. Plan it with the buttons above.'
                              : 'No plan for this week yet.'}
                    </EmptyState>
                ) : (
                    <div className="grid gap-px overflow-hidden surface xl:grid-cols-7">
                        {days.map((day) => {
                            const dayItems = items.filter(
                                (item) => item.day === day,
                            );

                            return (
                                <section
                                    key={day}
                                    aria-label={formatDate(day, {
                                        weekday: 'long',
                                        month: 'short',
                                        day: 'numeric',
                                    })}
                                    className={cn(
                                        'flex min-w-0 flex-col border-b last:border-b-0 xl:min-h-72 xl:border-r xl:border-b-0 xl:[&:nth-child(7n)]:border-r-0',
                                        day === today && 'bg-accent/40',
                                    )}
                                >
                                    <header className="flex items-baseline gap-2 border-b px-2 py-2">
                                        <span className="eyebrow text-muted-foreground">
                                            {formatDate(day, {
                                                weekday: 'short',
                                            })}
                                        </span>
                                        <span
                                            className={cn(
                                                'inline-flex size-7 items-center justify-center rounded-full font-serif text-lg',
                                                day === today &&
                                                    'bg-primary text-primary-foreground',
                                            )}
                                        >
                                            {Number(day.slice(8))}
                                        </span>
                                    </header>
                                    <div className="flex flex-1 flex-col gap-1.5 p-1.5">
                                        {dayItems.length === 0 ? (
                                            <p className="px-1 py-1 text-xs text-muted-foreground italic">
                                                Rest day
                                            </p>
                                        ) : (
                                            dayItems.map((item) => (
                                                <ChoreItem
                                                    key={item.id}
                                                    item={item}
                                                />
                                            ))
                                        )}
                                    </div>
                                </section>
                            );
                        })}
                    </div>
                )}

                {plan && canManage && canPlanWithAi && (
                    <Form
                        {...ChoreController.revise.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="flex max-w-3xl flex-col gap-2 sm:flex-row sm:items-end"
                    >
                        {({ errors, processing }) => (
                            <>
                                <input type="hidden" name="week" value={week} />
                                <TextField
                                    label="Ask AI to change the plan"
                                    id="chore-change"
                                    name="change"
                                    required
                                    maxLength={500}
                                    placeholder="Clean the litter boxes every Friday instead of Tuesday"
                                    error={errors.change}
                                    wrapperClassName="flex-1"
                                />
                                <Button disabled={processing}>
                                    {processing ? 'Updating…' : 'Update plan'}
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {rules.length > 0 && (
                    <Section title="AI remembers">
                        <ul className="max-w-3xl divide-y">
                            {rules.map((rule) => (
                                <li
                                    key={rule.id}
                                    className="flex items-center gap-3 py-2 text-sm"
                                >
                                    <span className="flex-1">{rule.rule}</span>
                                    {canManage && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                router.delete(
                                                    destroyRule.url(rule.id),
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Forget
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>
                        <p className="text-sm text-muted-foreground">
                            Every AI plan follows these. Ask for a lasting
                            change above to add one.
                        </p>
                    </Section>
                )}

                <Section title="Things to clean">
                    {rooms.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing on the list yet.
                        </p>
                    ) : (
                        <ul className="max-w-3xl divide-y">
                            {rooms.map((room) => (
                                <RoomRow
                                    key={room.id}
                                    room={room}
                                    canManage={canManage}
                                    aiDecides={canPlanWithAi}
                                />
                            ))}
                        </ul>
                    )}
                    {canManage && (
                        <div>
                            <AddRoomsDialog />
                        </div>
                    )}
                </Section>
            </Page>
        </>
    );
}

ChoresIndex.layout = { breadcrumbs: [{ title: 'Chores', href: index() }] };
