import { Form, Head, Link, router } from '@inertiajs/react';
import MealPlanController from '@/actions/App/Domains/Meals/Http/Controllers/MealPlanController';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { ShopForm } from '@/features/meals/shop-form';
import { formatDate, label } from '@/lib/format';
import { cn } from '@/lib/utils';
import { destroy, index } from '@/routes/meals';
import { index as recipes, show as showRecipe } from '@/routes/recipes';
import type { MealPlanEntry, MealSlot, ShoppingListSummary } from '@/types';

type Props = {
    today: string;
    week: { start: string; end: string; previous: string; next: string };
    entries: MealPlanEntry[];
    recipes: { id: number; title: string }[];
    lists: ShoppingListSummary[];
    slots: MealSlot[];
    canManage: boolean;
};

const addDays = (date: string, days: number): string => {
    const value = new Date(`${date}T00:00:00Z`);
    value.setUTCDate(value.getUTCDate() + days);

    return value.toISOString().slice(0, 10);
};

export default function MealsIndex({
    today,
    week,
    entries,
    recipes: recipeOptions,
    lists,
    slots,
    canManage,
}: Props) {
    const days = Array.from({ length: 7 }, (_, offset) =>
        addDays(week.start, offset),
    );

    return (
        <>
            <Head title="Meals" />
            <Page
                title="Meal plan"
                description={`Week of ${formatDate(week.start, { month: 'long', day: 'numeric' })}`}
                actions={
                    <div className="flex gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={index({ query: { week: week.previous } })}
                            >
                                Previous
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={index({ query: { week: week.next } })}>
                                Next
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={recipes()}>Recipes</Link>
                        </Button>
                    </div>
                }
            >
                <ShopForm
                    action={MealPlanController.shop.form()}
                    lists={lists}
                    extra={{ week: week.start }}
                    label="Add this week's ingredients to the list"
                />

                <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    {days.map((day) => {
                        const meals = entries.filter(
                            (entry) => entry.planned_on === day,
                        );

                        return (
                            <section
                                key={day}
                                className={cn(
                                    'space-y-2 rounded-lg border p-3 text-sm',
                                    day === today && 'border-primary',
                                )}
                            >
                                <h2 className="font-medium">
                                    {formatDate(day, {
                                        weekday: 'long',
                                        month: 'short',
                                        day: 'numeric',
                                    })}
                                </h2>
                                {meals.length === 0 ? (
                                    <p className="text-muted-foreground">
                                        Nothing planned.
                                    </p>
                                ) : (
                                    <ul className="space-y-1">
                                        {meals.map((meal) => (
                                            <li
                                                key={meal.id}
                                                className="flex items-center justify-between gap-2"
                                            >
                                                <span>
                                                    <span className="text-muted-foreground">
                                                        {label(meal.slot)}:{' '}
                                                    </span>
                                                    {meal.recipe_id ? (
                                                        <Link
                                                            href={showRecipe(
                                                                meal.recipe_id,
                                                            )}
                                                            className="underline"
                                                        >
                                                            {meal.title}
                                                        </Link>
                                                    ) : (
                                                        meal.title
                                                    )}
                                                </span>
                                                {canManage && (
                                                    <button
                                                        type="button"
                                                        className="text-xs text-muted-foreground hover:text-foreground"
                                                        aria-label={`Remove ${meal.title}`}
                                                        onClick={() =>
                                                            router.delete(
                                                                destroy.url(
                                                                    meal.id,
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Remove
                                                    </button>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </section>
                        );
                    })}
                </div>

                {canManage && (
                    <Section title="Plan a meal">
                        <Form
                            {...MealPlanController.store.form()}
                            resetOnSuccess={['title', 'notes']}
                            options={{ preserveScroll: true }}
                            className="flex flex-wrap items-end gap-2 text-sm"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <select
                                        name="planned_on"
                                        aria-label="Day"
                                        defaultValue={
                                            days.includes(today)
                                                ? today
                                                : week.start
                                        }
                                        className="h-9 rounded-md border bg-transparent px-2"
                                    >
                                        {days.map((day) => (
                                            <option key={day} value={day}>
                                                {formatDate(day, {
                                                    weekday: 'short',
                                                    month: 'short',
                                                    day: 'numeric',
                                                })}
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        name="slot"
                                        aria-label="Meal"
                                        defaultValue="dinner"
                                        className="h-9 rounded-md border bg-transparent px-2"
                                    >
                                        {slots.map((slot) => (
                                            <option key={slot} value={slot}>
                                                {label(slot)}
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        name="recipe_id"
                                        aria-label="Recipe"
                                        defaultValue=""
                                        className="h-9 rounded-md border bg-transparent px-2"
                                    >
                                        <option value="">No recipe</option>
                                        {recipeOptions.map((recipe) => (
                                            <option
                                                key={recipe.id}
                                                value={recipe.id}
                                            >
                                                {recipe.title}
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        name="title"
                                        aria-label="Or a name"
                                        placeholder="Or a name, e.g. Leftovers"
                                        maxLength={255}
                                        className="h-9 rounded-md border bg-transparent px-2"
                                    />
                                    <Button disabled={processing}>Add</Button>
                                    {(errors.title || errors.recipe_id) && (
                                        <p className="w-full text-destructive-foreground">
                                            {errors.title ?? errors.recipe_id}
                                        </p>
                                    )}
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

MealsIndex.layout = { breadcrumbs: [{ title: 'Meals', href: index() }] };
