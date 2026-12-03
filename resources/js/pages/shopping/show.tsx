import { Form, Head, router } from '@inertiajs/react';
import ShoppingListController from '@/actions/App/Domains/Meals/Http/Controllers/ShoppingListController';
import { DeleteButton } from '@/components/delete-button';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { clear, destroy, index } from '@/routes/shopping';
import {
    destroy as destroyItem,
    update as updateItem,
} from '@/routes/shopping/items';
import type { ShoppingListItem } from '@/types';

type Props = {
    list: { id: number; name: string; archived_at: string | null };
    items: ShoppingListItem[];
    canDelete: boolean;
};

export default function ShoppingShow({ list, items, canDelete }: Props) {
    const checkedCount = items.filter((item) => item.checked_at).length;

    return (
        <>
            <Head title={list.name} />
            <Page
                title={list.name}
                description={`${items.length - checkedCount} to get`}
                actions={
                    canDelete && (
                        <DeleteButton
                            href={destroy(list.id)}
                            title={`Delete ${list.name}?`}
                            description="The list and everything on it is removed."
                        />
                    )
                }
            >
                <Form
                    {...ShoppingListController.storeItem.form(list.id)}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    className="flex flex-wrap gap-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <Input
                                name="name"
                                required
                                maxLength={255}
                                placeholder="Add an item"
                                aria-label="Item"
                                aria-invalid={!!errors.name}
                                className="min-w-48 flex-1"
                                autoFocus
                            />
                            <Input
                                name="quantity"
                                maxLength={64}
                                placeholder="How much"
                                aria-label="Quantity"
                                className="w-32"
                            />
                            <Button disabled={processing}>Add</Button>
                        </>
                    )}
                </Form>

                {items.length === 0 ? (
                    <EmptyState>The list is empty.</EmptyState>
                ) : (
                    <ul className="divide-y rounded-lg border text-sm">
                        {items.map((item) => (
                            <li
                                key={item.id}
                                className="flex items-center gap-3 p-3"
                            >
                                <Checkbox
                                    id={`item-${item.id}`}
                                    checked={item.checked_at !== null}
                                    onCheckedChange={(on) =>
                                        router.patch(
                                            updateItem.url(item.id),
                                            { checked: on === true },
                                            { preserveScroll: true },
                                        )
                                    }
                                />
                                <Label
                                    htmlFor={`item-${item.id}`}
                                    className={cn(
                                        'flex-1 font-normal',
                                        item.checked_at &&
                                            'text-muted-foreground line-through',
                                    )}
                                >
                                    {item.name}
                                    {item.quantity && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            · {item.quantity}
                                        </span>
                                    )}
                                    {item.recipe && (
                                        <span className="text-xs text-muted-foreground">
                                            {' '}
                                            ({item.recipe.title})
                                        </span>
                                    )}
                                </Label>
                                <button
                                    type="button"
                                    className="text-xs text-muted-foreground hover:text-foreground"
                                    aria-label={`Remove ${item.name}`}
                                    onClick={() =>
                                        router.delete(
                                            destroyItem.url(item.id),
                                            {
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    Remove
                                </button>
                            </li>
                        ))}
                    </ul>
                )}

                {checkedCount > 0 && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.post(
                                clear.url(list.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Clear {checkedCount} ticked off
                    </Button>
                )}

                <Section title="List settings">
                    <Form
                        key={list.id}
                        {...ShoppingListController.update.form(list.id)}
                        options={{ preserveScroll: true }}
                        className="flex flex-wrap items-center gap-3"
                    >
                        {({ processing }) => (
                            <>
                                <Input
                                    name="name"
                                    required
                                    maxLength={255}
                                    defaultValue={list.name}
                                    aria-label="List name"
                                    className="w-64"
                                />
                                <input
                                    type="hidden"
                                    name="archived"
                                    value="0"
                                />
                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id="archived"
                                        name="archived"
                                        value="1"
                                        defaultChecked={
                                            list.archived_at !== null
                                        }
                                    />
                                    <Label htmlFor="archived">Archived</Label>
                                </div>
                                <Button variant="outline" disabled={processing}>
                                    Save
                                </Button>
                            </>
                        )}
                    </Form>
                </Section>
            </Page>
        </>
    );
}

ShoppingShow.layout = { breadcrumbs: [{ title: 'Shopping', href: index() }] };
