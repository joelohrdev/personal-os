import { Form, Head, Link, router } from '@inertiajs/react';
import RecipeController from '@/actions/App/Domains/Meals/Http/Controllers/RecipeController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { RecipeFields } from '@/features/meals/recipe-fields';
import { index as meals } from '@/routes/meals';
import { index, show } from '@/routes/recipes';

type Props = {
    search: string;
    recipes: {
        id: number;
        title: string;
        servings: number | null;
        prep_minutes: number | null;
    }[];
    canManage: boolean;
};

export default function RecipesIndex({ search, recipes, canManage }: Props) {
    return (
        <>
            <Head title="Recipes" />
            <Page
                title="Recipes"
                description="The household's recipes. Plan them into the week and send their ingredients to a shopping list."
            >
                <Input
                    type="search"
                    defaultValue={search}
                    placeholder="Search titles and ingredients"
                    aria-label="Search recipes"
                    onChange={(event) =>
                        router.get(
                            index.url({
                                query: {
                                    search: event.target.value || undefined,
                                },
                            }),
                            {},
                            { preserveState: true, replace: true },
                        )
                    }
                />

                {recipes.length === 0 ? (
                    <EmptyState>
                        {search ? 'No recipes match.' : 'No recipes yet.'}
                    </EmptyState>
                ) : (
                    <ul className="divide-y rounded-lg border text-sm">
                        {recipes.map((recipe) => (
                            <li key={recipe.id}>
                                <Link
                                    href={show(recipe.id)}
                                    className="flex justify-between gap-2 p-3 hover:bg-accent"
                                >
                                    <span className="font-medium">
                                        {recipe.title}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {[
                                            recipe.servings &&
                                                `serves ${recipe.servings}`,
                                            recipe.prep_minutes &&
                                                `${recipe.prep_minutes} min`,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {canManage && (
                    <Section title="Add a recipe">
                        <Form
                            {...RecipeController.store.form()}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <RecipeFields errors={errors} />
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

RecipesIndex.layout = {
    breadcrumbs: [
        { title: 'Meals', href: meals() },
        { title: 'Recipes', href: index() },
    ],
};
