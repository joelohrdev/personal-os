import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { MarkdownHint } from '@/features/journal/markdown-hint';
import { options } from '@/lib/format';
import type { JournalEntry, JournalEntryKind } from '@/types';

export function JournalFields({
    entry,
    today,
    kinds,
    lifeAreas,
    errors,
}: {
    entry?: JournalEntry;
    today: string;
    kinds: JournalEntryKind[];
    lifeAreas: { id: number; name: string }[];
    errors: Record<string, string | undefined>;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-3">
            <TextField
                label="Title"
                name="title"
                defaultValue={entry?.title ?? ''}
                placeholder="Optional"
                error={errors.title}
                wrapperClassName="sm:col-span-3"
            />
            <TextareaField
                label="Entry"
                name="body"
                rows={8}
                required
                defaultValue={entry?.body ?? ''}
                error={errors.body}
                wrapperClassName="sm:col-span-3"
            />
            <div className="sm:col-span-3">
                <MarkdownHint />
            </div>
            <TextField
                label="Date"
                name="local_date"
                type="date"
                defaultValue={entry?.local_date ?? today}
                error={errors.local_date}
            />
            <SelectField
                label="Kind"
                name="kind"
                defaultValue={entry?.kind ?? 'entry'}
                options={options(kinds)}
                error={errors.kind}
            />
            <SelectField
                label="Life area"
                name="life_area_id"
                defaultValue={entry?.life_area_id ?? ''}
                placeholder="None"
                options={lifeAreas.map((area) => ({
                    value: area.id,
                    label: area.name,
                }))}
                error={errors.life_area_id}
            />
            <TextField
                label="Tags"
                name="tags"
                defaultValue={entry?.tags.join(', ') ?? ''}
                placeholder="family, travel"
                error={errors.tags}
                wrapperClassName="sm:col-span-3"
            />
        </div>
    );
}
