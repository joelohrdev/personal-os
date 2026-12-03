import { TextareaField, TextField } from '@/components/form-fields';
import type { Recipe } from '@/types';

export function RecipeFields({
    recipe,
    errors,
}: {
    recipe?: Recipe;
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-3">
            <TextField
                label="Title"
                name="title"
                required
                maxLength={255}
                defaultValue={recipe?.title}
                error={errors.title}
            />
            <TextField
                label="Serves"
                name="servings"
                type="number"
                min={1}
                max={100}
                defaultValue={recipe?.servings ?? ''}
                error={errors.servings}
            />
            <TextField
                label="Minutes"
                name="prep_minutes"
                type="number"
                min={0}
                max={1440}
                defaultValue={recipe?.prep_minutes ?? ''}
                error={errors.prep_minutes}
            />
            <TextareaField
                label="Ingredients, one per line"
                name="ingredients"
                rows={6}
                defaultValue={recipe?.ingredients ?? ''}
                error={errors.ingredients}
                wrapperClassName="sm:col-span-3"
            />
            <TextareaField
                label="Method"
                name="instructions"
                rows={6}
                defaultValue={recipe?.instructions ?? ''}
                error={errors.instructions}
                wrapperClassName="sm:col-span-3"
            />
            <TextField
                label="Link (optional)"
                name="source_url"
                type="url"
                defaultValue={recipe?.source_url ?? ''}
                error={errors.source_url}
                wrapperClassName="sm:col-span-3"
            />
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={recipe?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-3"
            />
        </div>
    );
}
