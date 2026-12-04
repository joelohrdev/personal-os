import { Form, Head } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import LearningController from '@/actions/App/Domains/Journal/Http/Controllers/LearningController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import { Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { LearningFields } from '@/features/journal/learning-fields';
import { NoteBody } from '@/features/journal/note-body';
import { TagList } from '@/features/journal/tag-list';
import { label } from '@/lib/format';
import { destroy, index } from '@/routes/learning';
import type { LearningItem, LearningKind, LearningStatus } from '@/types';

type Props = {
    item: LearningItem;
    kinds: LearningKind[];
    statuses: LearningStatus[];
    lifeAreas: { id: number; name: string }[];
};

export default function LearningShow({
    item,
    kinds,
    statuses,
    lifeAreas,
}: Props) {
    return (
        <>
            <Head title={item.title} />
            <Page
                title={item.title}
                description={[
                    label(item.kind),
                    label(item.status),
                    item.life_area?.name,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    <div className="flex gap-2">
                        <DeleteButton
                            href={destroy(item.id)}
                            title={`Delete ${item.title}?`}
                            description="This note is deleted for good."
                        />
                        <FormDialog
                            title={`Edit ${item.title}`}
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
                                    key={item.updated_at}
                                    {...LearningController.update.form(item.id)}
                                    options={{ preserveScroll: true }}
                                    onSuccess={close}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <LearningFields
                                                item={item}
                                                kinds={kinds}
                                                statuses={statuses}
                                                lifeAreas={lifeAreas}
                                                errors={errors}
                                            />
                                            <DialogFooter>
                                                <Button disabled={processing}>
                                                    Save
                                                </Button>
                                            </DialogFooter>
                                        </>
                                    )}
                                </Form>
                            )}
                        </FormDialog>
                    </div>
                }
            >
                {item.url && (
                    <a
                        href={item.url}
                        target="_blank"
                        rel="noopener noreferrer nofollow"
                        className="truncate text-sm underline"
                    >
                        {item.url}
                    </a>
                )}
                <NoteBody html={item.body_html} />
                <TagList
                    tags={item.tags}
                    hrefFor={(tag) => index({ query: { tag } })}
                />
            </Page>
        </>
    );
}

LearningShow.layout = { breadcrumbs: [{ title: 'Learning', href: index() }] };
