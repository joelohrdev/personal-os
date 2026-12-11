import { Form, Head, Link } from '@inertiajs/react';
import {
    Check,
    ChevronsUpDown,
    Ellipsis,
    GripVertical,
    Pencil,
    Plus,
    Settings,
    Trash2,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import ShoppingListController from '@/actions/App/Domains/Shopping/Http/Controllers/ShoppingListController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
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
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useItemDrag } from '@/features/shopping/use-item-drag';
import { cn } from '@/lib/utils';
import { clear, destroy, index, show } from '@/routes/shopping';
import {
    category as moveItem,
    destroy as destroyItem,
    store as storeItem,
    update as updateItem,
} from '@/routes/shopping/items';
import { destroy as destroySection } from '@/routes/shopping/sections';
import type { ShoppingListItem } from '@/types';
import { patchItem, saveInBackground } from '@/hooks/use-instant';

type Props = {
    list: { id: number; name: string; archived_at: string | null };
    lists: { id: number; name: string; open_count: number }[];
    items: ShoppingListItem[];
    categories: { value: string; label: string; id?: number }[];
    canDelete: boolean;
};

function ItemRow({
    item,
    categories,
    dragHandle,
    dragging = false,
}: {
    item: ShoppingListItem;
    categories: Props['categories'];
    dragHandle?: ReturnType<ReturnType<typeof useItemDrag>['handleProps']>;
    dragging?: boolean;
}) {
    /** Just added, and not saved yet. */
    const pending = item.id < 0;

    return (
        <li
            data-item-id={dragHandle ? item.id : undefined}
            className={cn(
                'flex items-center gap-3 p-3',
                dragHandle && 'pl-1',
                dragging &&
                    'relative z-10 rounded-md bg-accent shadow-lg ring-1 ring-border',
            )}
        >
            {dragHandle && (
                <button
                    disabled={pending}
                    type="button"
                    tabIndex={-1}
                    aria-label={`Drag ${item.name} to reorder or move it to another section`}
                    title="Drag to reorder"
                    className={cn(
                        'flex h-8 w-6 shrink-0 touch-none items-center justify-center rounded text-muted-foreground/60 hover:text-foreground',
                        dragging ? 'cursor-grabbing' : 'cursor-grab',
                    )}
                    {...dragHandle}
                >
                    <GripVertical aria-hidden className="size-4" />
                </button>
            )}
            <Checkbox
                id={`item-${item.id}`}
                checked={item.checked_at !== null}
                disabled={pending}
                onCheckedChange={(on) =>
                    saveInBackground(
                        'patch',
                        updateItem.url(item.id),
                        { checked: on === true },
                        {
                            optimistic: patchItem('items', item.id, {
                                checked_at:
                                    on === true
                                        ? new Date().toISOString()
                                        : null,
                            }),
                        },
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
            <ItemActions
                item={item}
                categories={categories}
                disabled={pending}
            />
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
    const { order, draggingId, handleProps } = useItemDrag(
        list.id,
        items,
        categories,
    );
    const byId = new Map(items.map((item) => [item.id, item]));
    const sections = categories.map((category) => ({
        ...category,
        items: (order[category.value] ?? []).flatMap((id) => {
            const item = byId.get(id);

            return item ? [item] : [];
        }),
    }));
    const filled = sections.filter(
        (section) => section.items.length > 0 || section.id !== undefined,
    );
    const empty = sections.filter(
        (section) => section.items.length === 0 && section.id === undefined,
    );

    return (
        <>
            <Head title={list.name} />
            <Page
                title={list.name}
                description={`${items.length - checkedCount} to get${list.archived_at ? ' · archived' : ''}`}
                actions={
                    <div className="flex gap-2">
                        <SectionDialog list={list} />
                        <ListSwitcher current={list.id} lists={lists} />
                        <ListSettingsDialog list={list} canDelete={canDelete} />
                    </div>
                }
            >
                <AddItemForm listId={list.id} />

                {items.length === 0 ? (
                    <EmptyState>The list is empty.</EmptyState>
                ) : (
                    <div
                        className={cn(
                            'space-y-5',
                            draggingId !== null && 'select-none',
                        )}
                    >
                        {filled.map((section) => (
                            <section
                                key={section.value}
                                aria-label={section.label}
                                data-category={section.value}
                                className="space-y-1.5"
                            >
                                <div className="flex items-center gap-2">
                                    <h2 className="eyebrow text-muted-foreground">
                                        {section.label}
                                    </h2>
                                    {section.id !== undefined && (
                                        <SectionDialog
                                            list={list}
                                            section={{
                                                id: section.id,
                                                name: section.label,
                                            }}
                                        />
                                    )}
                                </div>
                                {section.items.length === 0 ? (
                                    <p className="rounded-md border border-dashed p-3 text-center text-xs text-muted-foreground">
                                        Drag items here, or move one from its
                                        menu.
                                    </p>
                                ) : (
                                    <ul className="divide-y surface text-sm">
                                        {section.items.map((item) => (
                                            <ItemRow
                                                key={item.id}
                                                item={item}
                                                categories={categories}
                                                dragHandle={handleProps(item)}
                                                dragging={
                                                    draggingId === item.id
                                                }
                                            />
                                        ))}
                                    </ul>
                                )}
                            </section>
                        ))}
                        {draggingId !== null && empty.length > 0 && (
                            <section
                                aria-label="Other sections"
                                className="space-y-1.5"
                            >
                                <h2 className="eyebrow text-muted-foreground">
                                    Or drop into
                                </h2>
                                <div className="flex flex-wrap gap-2">
                                    {empty.map((section) => (
                                        <div
                                            key={section.value}
                                            data-category={section.value}
                                            className="rounded-md border border-dashed px-3 py-2 text-xs text-muted-foreground"
                                        >
                                            {section.label}
                                        </div>
                                    ))}
                                </div>
                            </section>
                        )}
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
                            saveInBackground(
                                'post',
                                clear.url(list.id),
                                {},
                                {
                                    optimistic: (props) => ({
                                        items: (
                                            props.items as ShoppingListItem[]
                                        ).filter((item) => !item.checked_at),
                                    }),
                                },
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

/**
 * Add an item. The field clears at once so the next one can be typed, and the item shows on
 * the list straight away, in the section it went to before (or Other) until the server sorts it.
 */
function AddItemForm({ listId }: { listId: number }) {
    const [name, setName] = useState('');
    const [quantity, setQuantity] = useState('');

    const add = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const trimmed = name.trim();

        if (trimmed === '') {
            return;
        }

        setName('');
        setQuantity('');
        void saveInBackground(
            'post',
            storeItem.url(listId),
            { name: trimmed, quantity },
            {
                optimistic: (props) => {
                    const items = props.items as ShoppingListItem[];
                    const key = trimmed.toLowerCase();
                    const before = items.find(
                        (item) => item.name.toLowerCase() === key,
                    );

                    if (before && !before.checked_at) {
                        return {};
                    }

                    return {
                        items: [
                            ...items,
                            {
                                id: -Date.now(),
                                name: trimmed,
                                quantity: quantity.trim() || null,
                                category: before?.category ?? 'other',
                                checked_at: null,
                            },
                        ],
                    };
                },
            },
        );
    };

    return (
        <form onSubmit={add} className="flex flex-wrap gap-2">
            <Input
                value={name}
                onChange={(event) => setName(event.target.value)}
                required
                maxLength={255}
                placeholder="Add an item"
                aria-label="Item"
                className="min-w-48 flex-1"
            />
            <Input
                value={quantity}
                onChange={(event) => setQuantity(event.target.value)}
                maxLength={64}
                placeholder="How much"
                aria-label="Quantity"
                className="w-32"
            />
            <Button>Add</Button>
        </form>
    );
}

/**
 * An item's Edit, Move and Remove, behind one button. It opens on a tap rather than the
 * moment a finger lands on it, and removing takes a second tap, so a thumb scrolling the
 * list can't move or remove anything.
 */
function ItemActions({
    item,
    categories,
    disabled,
}: {
    item: ShoppingListItem;
    categories: Props['categories'];
    disabled: boolean;
}) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(false);
    const pointerType = useRef('mouse');
    const goingToEdit = useRef(false);

    return (
        <>
            <DropdownMenu open={open} onOpenChange={setOpen}>
                <DropdownMenuTrigger
                    disabled={disabled}
                    className="-my-1 flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:text-foreground disabled:invisible"
                    aria-label={`Edit, move or remove ${item.name}`}
                    onPointerDown={(event) => {
                        pointerType.current = event.pointerType;

                        // Radix opens on pointer down; for touch, wait for a finished tap.
                        if (event.pointerType !== 'mouse') {
                            event.preventDefault();
                        }
                    }}
                    onClick={() => {
                        if (pointerType.current !== 'mouse') {
                            setOpen((wasOpen) => !wasOpen);
                        }
                    }}
                >
                    <Ellipsis aria-hidden className="size-4" />
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    onCloseAutoFocus={(event) => {
                        if (goingToEdit.current) {
                            goingToEdit.current = false;
                            event.preventDefault();
                        }
                    }}
                >
                    {!item.checked_at && (
                        <>
                            <DropdownMenuItem
                                onSelect={() => {
                                    goingToEdit.current = true;
                                    setEditing(true);
                                }}
                            >
                                <Pencil aria-hidden />
                                Edit
                            </DropdownMenuItem>
                            <DropdownMenuSub>
                                <DropdownMenuSubTrigger>
                                    Move to
                                </DropdownMenuSubTrigger>
                                <DropdownMenuSubContent className="max-h-[60dvh] overflow-y-auto">
                                    <DropdownMenuRadioGroup
                                        value={item.category}
                                        onValueChange={(category) =>
                                            saveInBackground(
                                                'patch',
                                                moveItem.url(item.id),
                                                { category },
                                                {
                                                    optimistic: patchItem(
                                                        'items',
                                                        item.id,
                                                        { category },
                                                    ),
                                                },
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
                                </DropdownMenuSubContent>
                            </DropdownMenuSub>
                            <DropdownMenuSeparator />
                        </>
                    )}
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={() =>
                            saveInBackground(
                                'delete',
                                destroyItem.url(item.id),
                                {},
                                {
                                    optimistic: (props) => ({
                                        items: (
                                            props.items as ShoppingListItem[]
                                        ).filter(
                                            (other) => other.id !== item.id,
                                        ),
                                    }),
                                },
                            )
                        }
                    >
                        <Trash2 aria-hidden />
                        Remove
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {!item.checked_at && (
                <EditItemDialog
                    item={item}
                    open={editing}
                    onOpenChange={setEditing}
                />
            )}
        </>
    );
}

/** Change an item's name or quantity. */
function EditItemDialog({
    item,
    open,
    onOpenChange,
}: {
    item: ShoppingListItem;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <FormDialog
            title={`Edit ${item.name}`}
            open={open}
            onOpenChange={onOpenChange}
        >
            {(close) => (
                <Form
                    {...ShoppingListController.editItem.form(item.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor={`item-name-${item.id}`}>
                                    Item
                                </Label>
                                <Input
                                    id={`item-name-${item.id}`}
                                    name="name"
                                    required
                                    maxLength={255}
                                    defaultValue={item.name}
                                    aria-invalid={!!errors.name}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor={`item-quantity-${item.id}`}>
                                    How much
                                </Label>
                                <Input
                                    id={`item-quantity-${item.id}`}
                                    name="quantity"
                                    maxLength={64}
                                    defaultValue={item.quantity ?? ''}
                                    aria-invalid={!!errors.quantity}
                                />
                                <InputError message={errors.quantity} />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

/** Add a section of the list's own, or rename or delete one. */
function SectionDialog({
    list,
    section,
}: {
    list: Props['list'];
    section?: { id: number; name: string };
}) {
    return (
        <FormDialog
            title={section ? `Edit ${section.name}` : 'Add a section'}
            description={
                section
                    ? undefined
                    : `A section just for ${list.name}, like a store or an occasion. Drag items into it.`
            }
            trigger={
                section ? (
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-6"
                        aria-label={`Edit the ${section.name} section`}
                    >
                        <Pencil aria-hidden className="size-3" />
                    </Button>
                ) : (
                    <Button variant="outline" size="sm">
                        <Plus aria-hidden />
                        <span className="hidden sm:inline">Section</span>
                    </Button>
                )
            }
        >
            {(close) => (
                <Form
                    {...(section
                        ? ShoppingListController.updateSection.form(section.id)
                        : ShoppingListController.storeSection.form(list.id))}
                    resetOnSuccess={!section}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label
                                    htmlFor={`section-name-${section?.id ?? 'new'}`}
                                >
                                    Name
                                </Label>
                                <Input
                                    id={`section-name-${section?.id ?? 'new'}`}
                                    name="name"
                                    required
                                    maxLength={64}
                                    defaultValue={section?.name}
                                    placeholder="Costco, Party, Pharmacy"
                                    aria-invalid={!!errors.name}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <DialogFooter
                                className={cn(section && 'sm:justify-between')}
                            >
                                {section && (
                                    <DeleteButton
                                        href={destroySection(section.id)}
                                        title={`Delete the ${section.name} section?`}
                                        description="Its items go back to their usual sections."
                                    />
                                )}
                                <Button disabled={processing}>
                                    {section ? 'Save' : 'Add section'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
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
