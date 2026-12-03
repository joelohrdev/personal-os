import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { MarkdownHint } from '@/features/journal/markdown-hint';
import { options } from '@/lib/format';
import type { LearningItem, LearningKind, LearningStatus } from '@/types';

export function LearningFields({
    item,
    kinds,
    statuses,
    lifeAreas,
    errors,
}: {
    item?: LearningItem;
    kinds: LearningKind[];
    statuses: LearningStatus[];
    lifeAreas: { id: number; name: string }[];
    errors: Record<string, string | undefined>;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-3">
            <TextField
                label="Title"
                name="title"
                required
                defaultValue={item?.title ?? ''}
                error={errors.title}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Kind"
                name="kind"
                defaultValue={item?.kind ?? 'note'}
                options={options(kinds)}
                error={errors.kind}
            />
            <TextField
                label="Link"
                name="url"
                type="url"
                defaultValue={item?.url ?? ''}
                placeholder="https://"
                error={errors.url}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Status"
                name="status"
                defaultValue={item?.status ?? 'to_explore'}
                options={options(statuses)}
                error={errors.status}
            />
            <TextareaField
                label="Notes"
                name="body"
                rows={6}
                defaultValue={item?.body ?? ''}
                error={errors.body}
                wrapperClassName="sm:col-span-3"
            />
            <div className="sm:col-span-3">
                <MarkdownHint />
            </div>
            <TextField
                label="Tags"
                name="tags"
                defaultValue={item?.tags.join(', ') ?? ''}
                placeholder="cooking, finance"
                error={errors.tags}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Life area"
                name="life_area_id"
                defaultValue={item?.life_area_id ?? ''}
                placeholder="None"
                options={lifeAreas.map((area) => ({
                    value: area.id,
                    label: area.name,
                }))}
                error={errors.life_area_id}
            />
        </div>
    );
}
