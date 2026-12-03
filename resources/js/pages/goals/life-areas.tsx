import { Form, Head, router } from '@inertiajs/react';
import LifeAreaController from '@/actions/App/Domains/Goals/Http/Controllers/LifeAreaController';
import { TextField } from '@/components/form-fields';
import { Page, Section } from '@/components/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
            >
                <ul className="divide-y rounded-lg border">
                    {areas.map((area) => (
                        <li key={area.id} className="p-3">
                            <Form
                                {...LifeAreaController.update.form(area.id)}
                                options={{ preserveScroll: true }}
                                className="flex flex-wrap items-end gap-3"
                            >
                                {({ errors, processing }) => (
                                    <fieldset
                                        disabled={!canManage}
                                        className="contents"
                                    >
                                        <TextField
                                            label="Name"
                                            id={`area-name-${area.id}`}
                                            name="name"
                                            defaultValue={area.name}
                                            error={errors.name}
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
                                        <span className="pb-2 text-sm text-muted-foreground">
                                            {area.open_goals_count} open{' '}
                                            {area.open_goals_count === 1
                                                ? 'goal'
                                                : 'goals'}
                                        </span>
                                        {area.archived_at && (
                                            <Badge variant="secondary">
                                                Archived
                                            </Badge>
                                        )}
                                        {canManage && (
                                            <span className="ml-auto flex gap-2">
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    disabled={processing}
                                                >
                                                    Save
                                                </Button>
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
                                                                archived:
                                                                    !area.archived_at,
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
                                    </fieldset>
                                )}
                            </Form>
                        </li>
                    ))}
                </ul>

                {canManage && (
                    <Section title="Add a life area">
                        <Form
                            {...LifeAreaController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <TextField
                                        label="Name"
                                        id="new-area-name"
                                        name="name"
                                        required
                                        error={errors.name}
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

LifeAreas.layout = {
    breadcrumbs: [
        { title: 'Goals', href: goals() },
        { title: 'Life areas', href: index() },
    ],
};
