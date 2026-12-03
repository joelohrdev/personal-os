import { Form, Head } from '@inertiajs/react';
import LearningController from '@/actions/App/Domains/Journal/Http/Controllers/LearningController';
import { DeleteButton } from '@/components/delete-button';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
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
                    <DeleteButton
                        href={destroy(item.id)}
                        title={`Delete ${item.title}?`}
                        description="This note is deleted for good."
                    />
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

                <Section title="Edit">
                    <Form
                        key={item.updated_at}
                        {...LearningController.update.form(item.id)}
                        options={{ preserveScroll: true }}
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
                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                </Section>
            </Page>
        </>
    );
}

LearningShow.layout = { breadcrumbs: [{ title: 'Learning', href: index() }] };
