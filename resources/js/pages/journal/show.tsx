import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import JournalController from '@/actions/App/Domains/Journal/Http/Controllers/JournalController';
import { DeleteButton } from '@/components/delete-button';
import { Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { JournalFields } from '@/features/journal/journal-fields';
import { NoteBody } from '@/features/journal/note-body';
import { TagList } from '@/features/journal/tag-list';
import { formatDate } from '@/lib/format';
import { destroy, index } from '@/routes/journal';
import type { JournalEntry, JournalEntryKind } from '@/types';

type Props = {
    entry: JournalEntry;
    kinds: JournalEntryKind[];
    lifeAreas: { id: number; name: string }[];
};

export default function JournalShow({ entry, kinds, lifeAreas }: Props) {
    const [editing, setEditing] = useState(false);
    const date = formatDate(entry.local_date, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });

    return (
        <>
            <Head title={entry.title ?? date} />
            <Page
                title={entry.title ?? date}
                description={[
                    entry.title ? date : null,
                    entry.kind === 'memory' ? 'Memory' : null,
                    entry.life_area?.name,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setEditing(!editing)}
                        >
                            {editing ? 'Cancel' : 'Edit'}
                        </Button>
                        <DeleteButton
                            href={destroy(entry.id)}
                            title="Delete this entry?"
                            description="The entry is deleted for good."
                        />
                    </div>
                }
            >
                {editing ? (
                    <Form
                        {...JournalController.update.form(entry.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setEditing(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <JournalFields
                                    entry={entry}
                                    today={entry.local_date}
                                    kinds={kinds}
                                    lifeAreas={lifeAreas}
                                    errors={errors}
                                />
                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <>
                        <NoteBody html={entry.body_html} />
                        <TagList
                            tags={entry.tags}
                            hrefFor={(tag) => index({ query: { tag } })}
                        />
                    </>
                )}
            </Page>
        </>
    );
}

JournalShow.layout = { breadcrumbs: [{ title: 'Journal', href: index() }] };
