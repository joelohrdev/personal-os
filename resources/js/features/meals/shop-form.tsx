import { Form } from '@inertiajs/react';
import type { RouteFormDefinition } from '@/wayfinder';
import { Button } from '@/components/ui/button';
import type { ShoppingListSummary } from '@/types';

/**
 * Sends ingredients to a shopping list, letting the user pick which list when there are several.
 */
export function ShopForm({
    action,
    lists,
    label,
    extra,
}: {
    action: RouteFormDefinition<'post'>;
    lists: ShoppingListSummary[];
    label: string;
    extra?: Record<string, string>;
}) {
    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            className="flex flex-wrap items-center gap-2"
        >
            {({ processing }) => (
                <>
                    {Object.entries(extra ?? {}).map(([name, value]) => (
                        <input
                            key={name}
                            type="hidden"
                            name={name}
                            value={value}
                        />
                    ))}
                    {lists.length > 1 ? (
                        <select
                            name="shopping_list_id"
                            aria-label="Shopping list"
                            className="h-9 rounded-md border bg-transparent px-2 text-sm"
                        >
                            {lists.map((list) => (
                                <option key={list.id} value={list.id}>
                                    {list.name}
                                </option>
                            ))}
                        </select>
                    ) : null}
                    <Button variant="outline" size="sm" disabled={processing}>
                        {label}
                    </Button>
                </>
            )}
        </Form>
    );
}
