import { Form, Head } from '@inertiajs/react';
import RecipeController from '@/actions/App/Domains/Meals/Http/Controllers/RecipeController';
import { DeleteButton } from '@/components/delete-button';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { RecipeFields } from '@/features/meals/recipe-fields';
import { ShopForm } from '@/features/meals/shop-form';
import { index as meals } from '@/routes/meals';
import { destroy, index } from '@/routes/recipes';
import type { Recipe, ShoppingListSummary } from '@/types';

type Props = {
    recipe: Recipe & { ingredient_lines: string[] };
    lists: ShoppingListSummary[];
    canManage: boolean;
};

export default function RecipeShow({ recipe, lists, canManage }: Props) {
    return (
        <>
            <Head title={recipe.title} />
            <Page
                title={recipe.title}
                description={[
                    recipe.servings && `Serves ${recipe.servings}`,
                    recipe.prep_minutes && `${recipe.prep_minutes} minutes`,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    canManage && (
                        <DeleteButton
                            href={destroy(recipe.id)}
                            title={`Delete ${recipe.title}?`}
                            description="Meals already planned with it keep their name."
                        />
                    )
                }
            >
                <Section title="Ingredients">
                    {recipe.ingredient_lines.length === 0 ? (
                        <EmptyState>No ingredients listed.</EmptyState>
                    ) : (
                        <div className="space-y-3">
                            <ul className="list-disc space-y-1 pl-5 text-sm">
                                {recipe.ingredient_lines.map((line, i) => (
                                    <li key={i}>{line}</li>
                                ))}
                            </ul>
                            <ShopForm
                                action={RecipeController.shop.form(recipe.id)}
                                lists={lists}
                                label="Add to shopping list"
                            />
                        </div>
                    )}
                </Section>

                {recipe.instructions && (
                    <Section title="Method">
                        <p className="text-sm whitespace-pre-line">
                            {recipe.instructions}
                        </p>
                    </Section>
                )}

                {recipe.source_url && (
                    <p className="text-sm">
                        <a
                            href={recipe.source_url}
                            target="_blank"
                            rel="noopener noreferrer nofollow"
                            className="underline"
                        >
                            Original recipe
                        </a>
                    </p>
                )}

                {canManage && (
                    <Section title="Edit">
                        <Form
                            key={recipe.id}
                            {...RecipeController.update.form(recipe.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <RecipeFields
                                        recipe={recipe}
                                        errors={errors}
                                    />
                                    <Button disabled={processing}>Save</Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

RecipeShow.layout = {
    breadcrumbs: [
        { title: 'Meals', href: meals() },
        { title: 'Recipes', href: index() },
    ],
};
