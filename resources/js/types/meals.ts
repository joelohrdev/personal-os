export type MealSlot = 'breakfast' | 'lunch' | 'dinner' | 'snack';

export type MealPlanEntry = {
    id: number;
    planned_on: string;
    slot: MealSlot;
    recipe_id: number | null;
    title: string;
    notes: string | null;
};

export type Recipe = {
    id: number;
    title: string;
    ingredients: string | null;
    instructions: string | null;
    servings: number | null;
    prep_minutes: number | null;
    source_url: string | null;
    notes: string | null;
};

export type ShoppingListSummary = { id: number; name: string };

export type ShoppingListItem = {
    id: number;
    name: string;
    quantity: string | null;
    recipe_id: number | null;
    recipe: { id: number; title: string } | null;
    checked_at: string | null;
};
