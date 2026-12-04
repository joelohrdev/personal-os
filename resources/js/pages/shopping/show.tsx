import { Form, Head, Link, router } from '@inertiajs/react';
import { Check, ChevronsUpDown, Settings } from 'lucide-react';
import { useState } from 'react';
import ShoppingListController from '@/actions/App/Domains/Shopping/Http/Controllers/ShoppingListController';
import { DeleteButton } from '@/components/delete-button';
import InputError from '@/components/input-error';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { clear, destroy, index, show } from '@/routes/shopping';
import {
    category as moveItem,
    destroy as destroyItem,
    update as updateItem,
} from '@/routes/shopping/items';
import type { ShoppingListItem } from '@/types';

type Props = {
    list: { id: number; name: string; archived_at: string | null };
    lists: { id: number; name: string; open_count: number }[];
    items: ShoppingListItem[];
    categories: { value: string; label: string }[];
    canDelete: boolean;
};

function ItemRow({
    item,
    categories,
}: {
    item: ShoppingListItem;
    categories: Props['categories'];
}) {
    return (
        <li className="flex items-center gap-3 p-3">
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
                    item.checked_at && 'text-muted-foreground line-through',
                )}
            >
                {item.name}
                {item.quantity && (
                    <span className="text-muted-foreground">
                        {' '}
                        · {item.quantity}
                    </span>
                )}
            </Label>
            {!item.checked_at && (
                <DropdownMenu>
                    <DropdownMenuTrigger
                        className="text-xs text-muted-foreground hover:text-foreground"
                        aria-label={`Move ${item.name} to another section`}
                    >
                        Move
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuLabel>Section</DropdownMenuLabel>
                        <DropdownMenuRadioGroup
                            value={item.category}
                            onValueChange={(category) =>
                                router.patch(
                                    moveItem.url(item.id),
                                    { category },
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {categories.map((category) => (
                                <DropdownMenuRadioItem
                                    key={category.value}
                                    value={category.value}
                                >
                                    {category.label}
                                </DropdownMenuRadioItem>
                            ))}
                        </DropdownMenuRadioGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
            )}
            <button
                type="button"
                className="text-xs text-muted-foreground hover:text-foreground"
                aria-label={`Remove ${item.name}`}
                onClick={() =>
                    router.delete(destroyItem.url(item.id), {
                        preserveScroll: true,
                    })
                }
            >
                Remove
            </button>
        </li>
    );
}

export default function ShoppingShow({
    list,
    lists,
    items,
    categories,
    canDelete,
}: Props) {
    const checked = items.filter((item) => item.checked_at);
    const checkedCount = checked.length;
    const sections = categories
        .map((category) => ({
            ...category,
            items: items.filter(
                (item) => !item.checked_at && item.category === category.value,
            ),
        }))
        .filter((section) => section.items.length > 0);

    return (
        <>
            <Head title={list.name} />
            <Page
                title={list.name}
                description={`${items.length - checkedCount} to get${list.archived_at ? ' · archived' : ''}`}
                actions={
                    <div className="flex gap-2">
                        <ListSwitcher current={list.id} lists={lists} />
                        <ListSettingsDialog list={list} canDelete={canDelete} />
                    </div>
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
                    <div className="space-y-5">
                        {sections.map((section) => (
                            <section
                                key={section.value}
                                aria-label={section.label}
                                className="space-y-1.5"
                            >
                                <h2 className="eyebrow text-muted-foreground">
                                    {section.label}
                                </h2>
                                <ul className="divide-y surface text-sm">
                                    {section.items.map((item) => (
                                        <ItemRow
                                            key={item.id}
                                            item={item}
                                            categories={categories}
                                        />
                                    ))}
                                </ul>
                            </section>
                        ))}
                        {checkedCount > 0 && (
                            <section
                                aria-label="In the cart"
                                className="space-y-1.5"
                            >
                                <h2 className="eyebrow text-muted-foreground">
                                    In the cart
                                </h2>
                                <ul className="divide-y surface text-sm">
                                    {checked.map((item) => (
                                        <ItemRow
                                            key={item.id}
                                            item={item}
                                            categories={categories}
                                        />
                                    ))}
                                </ul>
                            </section>
                        )}
                    </div>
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
            </Page>
        </>
    );
}

/** Jump straight to another shopping list. */
function ListSwitcher({
    current,
    lists,
}: {
    current: number;
    lists: Props['lists'];
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm">
                    Switch list
                    <ChevronsUpDown aria-hidden />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-56">
                <DropdownMenuLabel>Shopping lists</DropdownMenuLabel>
                {lists.map((other) => (
                    <DropdownMenuItem key={other.id} asChild>
                        <Link
                            href={show(other.id)}
                            aria-current={
                                other.id === current ? 'page' : undefined
                            }
                        >
                            <Check
                                aria-hidden
                                className={cn(
                                    other.id !== current && 'invisible',
                                )}
                            />
                            <span className="flex-1">{other.name}</span>
                            <span className="text-xs text-muted-foreground">
                                {other.open_count}
                            </span>
                        </Link>
                    </DropdownMenuItem>
                ))}
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={index()}>All lists</Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** Rename, archive or delete the list. */
function ListSettingsDialog({
    list,
    canDelete,
}: {
    list: Props['list'];
    canDelete: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm" aria-label="List settings">
                    <Settings aria-hidden />
                    <span className="hidden sm:inline">Settings</span>
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>List settings</DialogTitle>
                <DialogDescription>
                    Archived lists are hidden from the shopping page until you
                    show them.
                </DialogDescription>
                <Form
                    key={list.id}
                    {...ShoppingListController.update.form(list.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="list-name">Name</Label>
                                <Input
                                    id="list-name"
                                    name="name"
                                    required
                                    maxLength={255}
                                    defaultValue={list.name}
                                    aria-invalid={!!errors.name}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <input type="hidden" name="archived" value="0" />
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="archived"
                                    name="archived"
                                    value="1"
                                    defaultChecked={list.archived_at !== null}
                                />
                                <Label htmlFor="archived">Archived</Label>
                            </div>
                            <DialogFooter className="sm:justify-between">
                                {canDelete ? (
                                    <DeleteButton
                                        href={destroy(list.id)}
                                        title={`Delete ${list.name}?`}
                                        description="The list and everything on it is removed."
                                    />
                                ) : (
                                    <span />
                                )}
                                <div className="flex gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="secondary"
                                        >
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button disabled={processing}>Save</Button>
                                </div>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

ShoppingShow.layout = { breadcrumbs: [{ title: 'Shopping', href: index() }] };
