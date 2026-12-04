import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import LifeAreaController from '@/actions/App/Domains/Goals/Http/Controllers/LifeAreaController';
import { FormDialog } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import { Page } from '@/components/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { index as goals } from '@/routes/goals';
import { index, update } from '@/routes/life-areas';
import type { LifeArea } from '@/types';

type Props = {
    areas: LifeArea[];
    canManage: boolean;
};

export default function LifeAreas({ areas, canManage }: Props) {
    return (
        <>
            <Head title="Life areas" />
            <Page
                title="Life areas"
                description="Lasting areas of responsibility. Archive the ones you don’t use; their goals and tasks are kept."
                actions={canManage && <AddLifeAreaDialog />}
            >
                <ul className="divide-y surface">
                    {areas.map((area) => (
                        <li
                            key={area.id}
                            className="flex flex-wrap items-center gap-3 p-3"
                        >
                            <span
                                aria-hidden
                                className="size-3 shrink-0 rounded-full"
                                style={{ backgroundColor: area.color }}
                            />
                            <span className="min-w-0 font-medium break-words">
                                {area.name}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {area.open_goals_count} open{' '}
                                {area.open_goals_count === 1 ? 'goal' : 'goals'}
                            </span>
                            {area.archived_at && (
                                <Badge variant="secondary">Archived</Badge>
                            )}
                            {canManage && (
                                <span className="ml-auto flex gap-2">
                                    <EditLifeAreaDialog area={area} />
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.put(
                                                update.url(area.id),
                                                {
                                                    name: area.name,
                                                    color: area.color,
                                                    archived: !area.archived_at,
                                                },
                                                {
                                                    preserveScroll: true,
                                                },
                                            )
                                        }
                                    >
                                        {area.archived_at
                                            ? 'Restore'
                                            : 'Archive'}
                                    </Button>
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            </Page>
        </>
    );
}

function AddLifeAreaDialog() {
    return (
        <FormDialog
            title="Add a life area"
            trigger={
                <Button size="sm">
                    <Plus aria-hidden />
                    Add a life area
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...LifeAreaController.store.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="flex flex-wrap items-end gap-3">
                                <TextField
                                    label="Name"
                                    id="new-area-name"
                                    name="name"
                                    required
                                    error={errors.name}
                                    wrapperClassName="flex-1"
                                />
                                <TextField
                                    label="Color"
                                    id="new-area-color"
                                    name="color"
                                    type="color"
                                    defaultValue="#64748b"
                                    error={errors.color}
                                    className="w-16 p-1"
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Add</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditLifeAreaDialog({ area }: { area: LifeArea }) {
    return (
        <FormDialog
            title={`Edit ${area.name}`}
            trigger={
                <Button size="sm" variant="ghost">
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...LifeAreaController.update.form(area.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="flex flex-wrap items-end gap-3">
                                <TextField
                                    label="Name"
                                    id={`area-name-${area.id}`}
                                    name="name"
                                    defaultValue={area.name}
                                    error={errors.name}
                                    wrapperClassName="flex-1"
                                />
                                <TextField
                                    label="Color"
                                    id={`area-color-${area.id}`}
                                    name="color"
                                    type="color"
                                    defaultValue={area.color}
                                    error={errors.color}
                                    className="w-16 p-1"
                                />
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

LifeAreas.layout = {
    breadcrumbs: [
        { title: 'Goals', href: goals() },
        { title: 'Life areas', href: index() },
    ],
};
